<?php
/**
 * Site-wide audit statistics — scans every published post/page once per hour
 * and caches the aggregated numbers. The audit page reads from this cache
 * instead of looping 10 recent posts.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Return cached site-wide audit stats. First call builds them.
 *
 * @param bool $force Skip cache.
 * @return array {
 *   total, posts_total, pages_total,
 *   with_meta_title, with_meta_desc, with_focus_kw, with_og_image,
 *   short_count (<300 words), low_density_count, no_internal_count,
 *   long_para_count (readability), duplicate_title_count, missing_alt_count
 * }
 */
function clarity_seo_get_site_audit_stats( $force = false ) {
    $key = 'clarity_seo_audit_stats_v1';
    if ( ! $force ) {
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) return $cached;
    }

    $stats = array(
        'total'                 => 0,
        'posts_total'           => 0,
        'pages_total'           => 0,
        'with_meta_title'       => 0,
        'with_meta_desc'        => 0,
        'with_focus_kw'         => 0,
        'with_og_image'         => 0,
        'short_count'           => 0,
        'low_density_count'     => 0,
        'no_internal_count'     => 0,
        'long_para_count'       => 0,
        'duplicate_title_count' => 0,
        'missing_alt_count'     => 0,
        'computed_at'           => time(),
    );

    $home_host  = wp_parse_url( home_url(), PHP_URL_HOST );
    $titles_seen = array();
    $paged      = 1;
    $per_page   = 100;

    while ( true ) {
        $q = new WP_Query( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'no_found_rows'  => false,
        ) );
        if ( ! $q->have_posts() ) break;

        foreach ( $q->posts as $p ) {
            $stats['total']++;
            if ( $p->post_type === 'post' ) $stats['posts_total']++; else $stats['pages_total']++;

            // Meta fields
            $mt  = get_post_meta( $p->ID, '_clarity_seo_meta_title', true );
            $md  = get_post_meta( $p->ID, '_clarity_seo_meta_description', true );
            $fkw = get_post_meta( $p->ID, '_clarity_seo_focus_keyword', true );
            if ( ! $fkw ) $fkw = get_post_meta( $p->ID, '_clarity_seo_focus_keywords', true );
            $og  = get_post_meta( $p->ID, '_clarity_seo_og_image', true );

            if ( $mt ) $stats['with_meta_title']++;
            if ( $md ) $stats['with_meta_desc']++;
            if ( $fkw ) $stats['with_focus_kw']++;
            if ( $og ) $stats['with_og_image']++;

            // Content checks
            $clean  = wp_strip_all_tags( $p->post_content );
            $words  = str_word_count( $clean );
            if ( $words < 300 ) $stats['short_count']++;

            if ( $fkw && $words > 0 ) {
                $count   = substr_count( strtolower( $clean ), strtolower( $fkw ) );
                $density = ( $count / $words ) * 100;
                if ( $density < 0.5 ) $stats['low_density_count']++;
            } elseif ( ! $fkw ) {
                $stats['low_density_count']++;
            }

            if ( ! preg_match( '#<a [^>]*href=[\'"]https?://' . preg_quote( $home_host, '#' ) . '#i', $p->post_content ) ) {
                $stats['no_internal_count']++;
            }

            if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', $p->post_content, $m ) ) {
                foreach ( $m[1] as $para ) {
                    if ( str_word_count( wp_strip_all_tags( $para ) ) > 150 ) {
                        $stats['long_para_count']++; break;
                    }
                }
            }

            // Image alt scan
            if ( preg_match_all( '/<img [^>]*>/i', $p->post_content, $imgs ) ) {
                foreach ( $imgs[0] as $img ) {
                    if ( strpos( $img, 'alt=' ) === false || preg_match( '/alt=[\'"]\s*[\'"]/', $img ) ) {
                        $stats['missing_alt_count']++; break;
                    }
                }
            }

            // Duplicate-title tally
            $t = strtolower( trim( $p->post_title ) );
            if ( $t ) {
                if ( isset( $titles_seen[ $t ] ) ) {
                    $stats['duplicate_title_count']++;
                } else {
                    $titles_seen[ $t ] = true;
                }
            }
        }

        if ( count( $q->posts ) < $per_page ) break;
        $paged++;
        if ( $paged > 50 ) break; // hard cap at 5000 posts; safety
    }

    set_transient( $key, $stats, HOUR_IN_SECONDS );
    return $stats;
}

/**
 * Bust audit cache on save_post and on Clarity settings save.
 */
function clarity_seo_bust_audit_stats( $post_id = 0 ) {
    if ( $post_id && ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) ) return;
    delete_transient( 'clarity_seo_audit_stats_v1' );
}
add_action( 'save_post',                        'clarity_seo_bust_audit_stats' );
add_action( 'updated_option',                   'clarity_seo_maybe_bust_on_option', 10, 3 );

function clarity_seo_maybe_bust_on_option( $option, $old, $new ) {
    if ( strpos( $option, 'clarity_seo_' ) === 0 ) {
        delete_transient( 'clarity_seo_audit_stats_v1' );
    }
}
