<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
// Import from Rank Math/Yoast, export settings
add_action('admin_init', function() {
    if (isset($_POST['clarity_seo_import']) && current_user_can('manage_options')) {
        check_admin_referer('clarity_seo_settings_nonce');
        // Example: Import from Yoast
        $posts = get_posts(['numberposts' => -1]);
        foreach ($posts as $p) {
            $yoast_title = get_post_meta($p->ID, '_yoast_wpseo_title', true);
            if ($yoast_title) {
                update_post_meta($p->ID, '_clarity_seo_meta_title', $yoast_title);
            }
            // ... other metas
        }
    }
});
// Add import button to settings (in settings.php form)
?>