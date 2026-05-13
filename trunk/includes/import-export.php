<?php
/**
 * Import from Yoast SEO / Rank Math
 *
 * @package Clarity_SEO
 * @since 2.0.0
 * @updated 2.5.0 - Full Yoast + Rank Math import with descriptions and focus keywords
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_init', function () {
    if ( ! isset( $_POST['clarity_seo_import'] ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    check_admin_referer( 'clarity_seo_settings_nonce' );

    $source   = isset( $_POST['import_source'] ) ? sanitize_text_field( wp_unslash( $_POST['import_source'] ) ) : 'yoast';
    $imported = 0;
    $skipped  = 0;

    // Process in batches of 100 to avoid memory issues
    $offset = 0;
    $batch  = 100;

    do {
        $posts = get_posts( array(
            'numberposts' => $batch,
            'offset'      => $offset,
            'post_type'   => array( 'post', 'page', 'product' ),
            'post_status' => 'any',
            'fields'      => 'ids',
        ) );

        if ( empty( $posts ) ) {
            break;
        }

        foreach ( $posts as $post_id ) {
            $did_import = false;

            if ( 'yoast' === $source ) {
                $title = get_post_meta( $post_id, '_yoast_wpseo_title', true );
                $desc  = get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
                $focus = get_post_meta( $post_id, '_yoast_wpseo_focuskw', true );
            } else {
                $title = get_post_meta( $post_id, 'rank_math_title', true );
                $desc  = get_post_meta( $post_id, 'rank_math_description', true );
                $focus = get_post_meta( $post_id, 'rank_math_focus_keyword', true );
            }

            // Only import if Clarity SEO field is empty (don't overwrite)
            if ( $title && ! get_post_meta( $post_id, '_clarity_seo_meta_title', true ) ) {
                update_post_meta( $post_id, '_clarity_seo_meta_title', sanitize_text_field( $title ) );
                $did_import = true;
            }

            if ( $desc && ! get_post_meta( $post_id, '_clarity_seo_meta_description', true ) ) {
                update_post_meta( $post_id, '_clarity_seo_meta_description', sanitize_textarea_field( $desc ) );
                $did_import = true;
            }

            if ( $focus && ! get_post_meta( $post_id, '_clarity_seo_focus_keywords', true ) ) {
                update_post_meta( $post_id, '_clarity_seo_focus_keywords', sanitize_text_field( $focus ) );
                $did_import = true;
            }

            if ( $did_import ) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        $offset += $batch;
    } while ( count( $posts ) === $batch );

    $source_name = ( 'yoast' === $source ) ? 'Yoast SEO' : 'Rank Math';

    add_settings_error(
        'clarity_seo',
        'import_done',
        sprintf(
            /* translators: %1$s: source plugin, %2$d: imported count, %3$d: skipped count */
            __( 'Import from %1$s complete: %2$d posts imported, %3$d skipped (already had data).', 'clarity-seo' ),
            $source_name,
            $imported,
            $skipped
        ),
        'success'
    );
} );
