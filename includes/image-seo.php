<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

add_filter('wp_generate_attachment_metadata', 'clarity_seo_auto_image_alt', 10, 2);
function clarity_seo_auto_image_alt($metadata, $attachment_id) {
    if (get_option('clarity_seo_auto_image_alt', 'off') !== 'on') {
        return $metadata;
    }

    $attachment = get_post($attachment_id);
    if (!$attachment) {
        return $metadata;
    }

    // Only auto-generate if alt text is not already set
    $existing_alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
    if (!empty($existing_alt)) {
        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    $title = pathinfo($file, PATHINFO_FILENAME);
    $title = str_replace(['-', '_'], ' ', $title);
    $nice = ucwords($title);

    wp_update_post([
        'ID'           => $attachment_id,
        'post_title'   => $nice,
        'post_excerpt' => $nice,
        'post_content' => $nice,
    ]);

    update_post_meta($attachment_id, '_wp_attachment_image_alt', $nice);

    return $metadata;
}

// Bulk replace – limited batch + feedback
add_action('admin_init', function() {
    if (!isset($_POST['clarity_seo_bulk_image_replace']) || !current_user_can('manage_options')) {
        return;
    }

    check_admin_referer('clarity_seo_settings_nonce');

    $find    = sanitize_text_field(wp_unslash($_POST['find'] ?? ''));
    $replace = sanitize_text_field(wp_unslash($_POST['replace'] ?? ''));

    if (empty($find)) {
        add_settings_error('clarity_seo', 'bulk_error', __('Find text is required.', 'clarity-seo'), 'error');
        return;
    }

    // Safety: max 500 images + only images
    $attachments = get_posts([
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'numberposts'    => 500,
        'fields'         => 'ids',
    ]);

    $updated = 0;
    foreach ($attachments as $id) {
        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
        if (is_string($alt) && strpos($alt, $find) !== false) {
            $new_alt = str_replace($find, $replace, $alt);
            update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($new_alt));
            $updated++;
        }
    }

    add_settings_error(
        'clarity_seo',
        'bulk_success',
        /* translators: %1$d, %2$d = dynamic value */
        sprintf(__('Bulk alt updated: %d of %d images processed.', 'clarity-seo'), $updated, count($attachments)),
        'success'
    );
});