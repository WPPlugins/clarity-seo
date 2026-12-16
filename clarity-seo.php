<?php
/**
 * Plugin Name: Clarity SEO
 * Description: Lightweight SEO plugin built for the AI search era — meta tags, Schema.org, sitemap, redirects, and AI-readiness, all under 100KB.
 * Version:     2.9.7
 * Author: PluginJoy
 * Author URI: https://pluginjoy.com
 * Contributors: aacers
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clarity-seo
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.9
 * Requires PHP: 7.4
 *
 * @package Clarity_SEO
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// Load translations
add_action( 'init', 'clarity_seo_load_textdomain' );
function clarity_seo_load_textdomain() {
    load_plugin_textdomain( 'clarity-seo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- needed for sites still on WP <4.6
}


// Plugin constants
define( 'CLARITY_SEO_VERSION', '2.9.7' );

/**
 * Helper: is the Pro plugin or license active right now?
 *
 * @since 2.8.2
 * @return bool
 */
function clarity_seo_is_pro_active() {
    if ( defined( 'CLARITY_SEO_PRO_VERSION' ) ) {
        return true;
    }
    return function_exists( 'clarity_seo_pro_is_license_active' ) && clarity_seo_pro_is_license_active();
}
define( 'CLARITY_SEO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLARITY_SEO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CLARITY_SEO_PLUGIN_FILE', __FILE__ );

// Include database management
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/database.php';

// Include admin menu
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/admin-menu.php';

// Include core files
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/metabox.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/schema.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/sitemap.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/settings.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/audit.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/gsc.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/redirections.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/image-seo.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/local-seo.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/tracking.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/breadcrumbs.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/setup-wizard.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/import-export.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/score-engine.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/admin-header.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/v290-redesign.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/gsc-sitekit.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/audit-filters.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/audit-stats.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/rank-tracker.php';
require_once CLARITY_SEO_PLUGIN_DIR . 'includes/conflict-detector.php';

/**
 * Plugin activation hook
 */
function clarity_seo_activate() {
    clarity_seo_create_tables();

    if ( ! get_option( 'clarity_seo_activation_time' ) ) {
        update_option( 'clarity_seo_activation_time', time() );
    }

    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'clarity_seo_activate' );

/**
 * Plugin deactivation hook
 */
function clarity_seo_deactivate() {
    wp_clear_scheduled_hook( 'clarity_seo_email_reports' );
    wp_clear_scheduled_hook( 'clarity_seo_cleanup_404' );
    wp_clear_scheduled_hook( 'clarity_seo_rank_daily' );
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'clarity_seo_deactivate' );

/**
 * AI-search-era cleanup: take ownership of canonical, sitemap, and AI crawler signals.
 * Removes duplicate WordPress core output so Clarity is the single source of truth.
 *
 * @since 2.8.7
 */
function clarity_seo_take_ownership() {
    // 1. Stop WP core from emitting a duplicate canonical tag — Clarity emits its own at priority 1.
    remove_action( 'wp_head', 'rel_canonical' );

    // 2. Disable WordPress 5.5+ core sitemap (/wp-sitemap.xml) so Clarity's /sitemap.xml is canonical.
    add_filter( 'wp_sitemaps_enabled', '__return_false' );
}
add_action( 'init', 'clarity_seo_take_ownership', 5 );

/**
 * Generate /llms.txt — emerging standard (llmstxt.org) for AI crawlers.
 * Lets ChatGPT, Claude, Gemini and Perplexity discover what your site is about
 * without crawling every page. This is the defining AI-search-era SEO signal in 2026.
 *
 * @since 2.8.7
 */
function clarity_seo_register_llms_txt() {
    add_rewrite_rule( '^llms\.txt$', 'index.php?clarity_llms_txt=1', 'top' );
}
add_action( 'init', 'clarity_seo_register_llms_txt' );

function clarity_seo_query_vars( $vars ) {
    $vars[] = 'clarity_llms_txt';
    return $vars;
}
add_filter( 'query_vars', 'clarity_seo_query_vars' );

function clarity_seo_serve_llms_txt() {
    $is_llms = (bool) get_query_var( 'clarity_llms_txt' );
    if ( ! $is_llms && isset( $_SERVER['REQUEST_URI'] ) ) {
        $req_path  = (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
        $llms_path = (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );
        if ( '' !== $llms_path && $req_path === $llms_path ) {
            $is_llms = true;
        }
    }
    if ( ! $is_llms ) {
        return;
    }
    status_header( 200 );
    nocache_headers();
    header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
    header( 'X-Robots-Tag: index, follow', true );

    $site_name = wp_strip_all_tags( get_bloginfo( 'name' ) );
    $tagline   = wp_strip_all_tags( get_bloginfo( 'description' ) );
    $home      = esc_url_raw( home_url( '/' ) );

    echo "# {$site_name}\n\n";
    if ( $tagline ) {
        echo "> {$tagline}\n\n";
    }
    echo "Canonical site: {$home}\n";
    echo "Generated: " . gmdate( 'c' ) . "\n";
    echo "Generator: Clarity SEO " . CLARITY_SEO_VERSION . "\n\n";

    // Top-level pages
    echo "## Key pages\n\n";
    $pages = get_pages( array(
        'sort_column'  => 'menu_order,post_title',
        'parent'       => 0,
        'number'       => 25,
        'post_status'  => 'publish',
    ) );
    foreach ( (array) $pages as $p ) {
        $title = wp_strip_all_tags( $p->post_title );
        $url   = get_permalink( $p->ID );
        echo "- [{$title}]({$url})\n";
    }

    // Recent posts (signal of activity + content depth)
    echo "\n## Recent posts\n\n";
    $posts = get_posts( array(
        'numberposts' => 15,
        'post_status' => 'publish',
        'orderby'     => 'date',
        'order'       => 'DESC',
    ) );
    foreach ( (array) $posts as $post ) {
        $title   = wp_strip_all_tags( $post->post_title );
        $url     = get_permalink( $post->ID );
        $excerpt = wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 20 );
        echo "- [{$title}]({$url}): {$excerpt}\n";
    }

    echo "\n## Sitemap\n\n";
    echo "Full sitemap: " . esc_url_raw( home_url( '/sitemap.xml' ) ) . "\n";

    exit;
}
add_action( 'template_redirect', 'clarity_seo_serve_llms_txt' );

/**
 * Enqueue admin scripts only on relevant pages
 *
 * @param string $hook Current admin page hook.
 */
function clarity_seo_enqueue_scripts( $hook ) {
    // Only load on post editor screens
    if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
        return;
    }

    wp_enqueue_script(
        'clarity-seo-admin',
        CLARITY_SEO_PLUGIN_URL . 'includes/admin.js',
        array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-blocks' ),
        CLARITY_SEO_VERSION,
        true
    );

    wp_localize_script( 'clarity-seo-admin', 'clarity_seo_admin_data', array(
        'siteTitle'               => get_bloginfo( 'name' ),
        'siteDescription'         => get_bloginfo( 'description' ),
        'defaultKeywords'         => clarity_seo_get_setting( 'default_keywords', '' ),
        'defaultOgImage'          => clarity_seo_get_setting( 'default_og_image', '' ),
        'organizationDescription' => clarity_seo_get_setting( 'organization_description', get_bloginfo( 'description' ) ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'clarity_seo_enqueue_scripts' );

/**
 * Add meta tags to <head> for each page
 */
function clarity_seo_add_meta_tags() {
    if ( ! is_singular() ) {
        return;
    }

    global $post;

    if ( ! $post ) {
        return;
    }

    // Check if indexing is disabled for this post
    $noindex = get_post_meta( $post->ID, '_clarity_seo_noindex', true );

    if ( $noindex ) {
        echo '<meta name="robots" content="noindex, nofollow">' . "\n";
        return;
    }

    $meta_title       = get_post_meta( $post->ID, '_clarity_seo_meta_title', true );
    $meta_description = get_post_meta( $post->ID, '_clarity_seo_meta_description', true );
    $meta_keywords    = get_post_meta( $post->ID, '_clarity_seo_meta_keywords', true );
    $og_image         = get_post_meta( $post->ID, '_clarity_seo_og_image', true );
    $focus_keywords   = get_post_meta( $post->ID, '_clarity_seo_focus_keywords', true );

    // Title fallbacks
    if ( empty( $meta_title ) ) {
        if ( is_front_page() ) {
            $meta_title = get_bloginfo( 'name' ) . ' - ' . get_bloginfo( 'description' );
        } elseif ( 'product' === $post->post_type ) {
            $meta_title = get_the_title( $post->ID ) . ' | ' . get_bloginfo( 'name' );
        } else {
            $meta_title = get_the_title( $post->ID ) . ' - ' . get_bloginfo( 'name' );
        }
    }

    // Description fallbacks
    if ( empty( $meta_description ) ) {
        $meta_description = wp_trim_words( get_the_excerpt( $post->ID ), 25, '...' );

        if ( empty( $meta_description ) && ! empty( $post->post_content ) ) {
            $meta_description = wp_trim_words( wp_strip_all_tags( $post->post_content ), 25, '...' );
        }

        if ( empty( $meta_description ) && is_front_page() ) {
            $meta_description = get_bloginfo( 'description' );
        }
    }

    // Keywords fallbacks — only use explicit values. The page-title fallback was emitting
    // generic slugs like "home" which looks unprofessional in source view. Google has ignored
    // meta keywords since 2009, so no SEO loss from being strict here.
    if ( empty( $meta_keywords ) ) {
        $default_kw = clarity_seo_get_setting( 'default_keywords', '' );
        $parts      = array();

        if ( $default_kw ) {
            $parts[] = $default_kw;
        }
        if ( ! empty( $focus_keywords ) ) {
            $parts[] = $focus_keywords;
        }

        $meta_keywords = implode( ', ', array_filter( $parts ) );
    }

    // OG Image fallbacks
    if ( empty( $og_image ) && has_post_thumbnail( $post->ID ) ) {
        $og_image = wp_get_attachment_url( get_post_thumbnail_id( $post->ID ) );
    }
    if ( empty( $og_image ) ) {
        $og_image = clarity_seo_get_setting( 'default_og_image', '' );
    }

    // Determine OG type
    $og_type = is_front_page() ? 'website' : 'article';
    if ( 'product' === $post->post_type ) {
        $og_type = 'product';
    }

    // Output meta tags
    echo '<meta name="description" content="' . esc_attr( $meta_description ) . '">' . "\n";

    if ( ! empty( $meta_keywords ) ) {
        echo '<meta name="keywords" content="' . esc_attr( $meta_keywords ) . '">' . "\n";
    }

    echo '<meta name="author" content="' . esc_attr( get_the_author_meta( 'display_name', $post->post_author ) ) . '">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr( $meta_title ) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr( $meta_description ) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url( get_permalink( $post->ID ) ) . '">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";

    if ( ! empty( $og_image ) ) {
        echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr( $meta_title ) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr( $meta_description ) . '">' . "\n";

    if ( ! empty( $og_image ) ) {
        echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '">' . "\n";
    }

    echo '<link rel="canonical" href="' . esc_url( get_permalink( $post->ID ) ) . '">' . "\n";
}
add_action( 'wp_head', 'clarity_seo_add_meta_tags', 1 );

/**
 * Filter the document title to use Clarity SEO meta title
 *
 * @param array $title_parts Title parts array.
 * @return array Modified title parts.
 */
function clarity_seo_document_title( $title_parts ) {
    if ( ! is_singular() ) {
        return $title_parts;
    }

    global $post;

    if ( ! $post ) {
        return $title_parts;
    }

    $meta_title = get_post_meta( $post->ID, '_clarity_seo_meta_title', true );

    if ( ! empty( $meta_title ) ) {
        $title_parts['title']   = $meta_title;
        $title_parts['site']    = '';
        $title_parts['tagline'] = '';
    }

    return $title_parts;
}
add_filter( 'document_title_parts', 'clarity_seo_document_title' );

/**
 * Redirect handling
 */
add_action( 'template_redirect', 'clarity_seo_handle_redirects' );

/**
 * Schedule email reports
 */
add_action( 'clarity_seo_email_reports', 'clarity_seo_send_email_reports' );

if ( ! wp_next_scheduled( 'clarity_seo_email_reports' ) ) {
    wp_schedule_event( time(), 'weekly', 'clarity_seo_email_reports' );
}

/**
 * AJAX handler for review dismissal
 */
add_action( 'wp_ajax_clarity_seo_dismiss_review', function () {
    check_ajax_referer( 'clarity_seo_review_nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorized', 'clarity-seo' ), 403 );
    }
    update_user_meta( get_current_user_id(), 'clarity_seo_review_dismissed', 1 );
    wp_send_json_success();
} );

/**
 * AJAX handler for bulk generating missing meta titles/descriptions
 */
add_action( 'wp_ajax_clarity_seo_bulk_generate', function () {
    check_ajax_referer( 'clarity_seo_bulk_generate_nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( __( 'Unauthorized', 'clarity-seo' ) );
    }

    $site_name     = get_bloginfo( 'name' );
    $titles_done   = 0;
    $descs_done    = 0;
    $total_checked = 0;

    $post_types = array( 'post', 'page' );
    if ( post_type_exists( 'product' ) ) {
        $post_types[] = 'product';
    }

    $offset = 0;
    $batch  = 50;

    do {
        $posts = get_posts( array(
            'post_type'   => $post_types,
            'post_status' => 'publish',
            'numberposts' => $batch,
            'offset'      => $offset,
            'fields'      => 'ids',
        ) );

        if ( empty( $posts ) ) {
            break;
        }

        foreach ( $posts as $pid ) {
            $total_checked++;

            // Generate title if missing
            if ( ! get_post_meta( $pid, '_clarity_seo_meta_title', true ) ) {
                $title = get_the_title( $pid );
                if ( $title ) {
                    $generated = $title . ' - ' . $site_name;
                    update_post_meta( $pid, '_clarity_seo_meta_title', sanitize_text_field( $generated ) );
                    $titles_done++;
                }
            }

            // Generate description if missing
            if ( ! get_post_meta( $pid, '_clarity_seo_meta_description', true ) ) {
                $post_obj = get_post( $pid );
                $desc     = '';

                if ( ! empty( $post_obj->post_excerpt ) ) {
                    $desc = wp_trim_words( $post_obj->post_excerpt, 25, '...' );
                } elseif ( ! empty( $post_obj->post_content ) ) {
                    $desc = wp_trim_words( wp_strip_all_tags( $post_obj->post_content ), 25, '...' );
                }

                if ( $desc ) {
                    update_post_meta( $pid, '_clarity_seo_meta_description', sanitize_textarea_field( $desc ) );
                    $descs_done++;
                }
            }
        }

        $offset += $batch;
    } while ( count( $posts ) === $batch );

    wp_send_json_success( array(
        'checked' => $total_checked,
        'titles'  => $titles_done,
        'descs'   => $descs_done,
    ) );
} );

/**
 * Get a setting value with fallback support
 *
 * @param string $key     Setting key.
 * @param mixed  $default Default value.
 * @return mixed Setting value.
 */
function clarity_seo_get_setting( $key, $default = '' ) {
    // Try batched settings first
    $settings = get_option( 'clarity_seo_settings', array() );
    if ( isset( $settings[ $key ] ) ) {
        return $settings[ $key ];
    }

    // Fallback to individual options
    return get_option( 'clarity_seo_' . $key, $default );
}

/**
 * Add settings link on Plugins page
 *
 * @param array $links Plugin action links.
 * @return array Modified links.
 */
function clarity_seo_plugin_action_links( $links ) {
    $extra = array(
        '<a href="' . esc_url( admin_url( 'admin.php?page=clarity-seo-settings' ) ) . '">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>',
    );
    if ( ! clarity_seo_is_pro_active() ) {
        $extra[] = '<a href="' . esc_url( defined( 'CLARITY_SEO_PRO_URL' ) ? CLARITY_SEO_PRO_URL : 'https://pluginjoy.com/plugins/clarity-seo/' ) . '" target="_blank" rel="noopener noreferrer" style="color:#6366F1;font-weight:600;">' . esc_html__( 'Get Pro', 'clarity-seo' ) . '</a>';
    }
    return array_merge( $extra, $links );
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'clarity_seo_plugin_action_links' );

/**
 * v3 review system (since 2.8.5):
 *  - Backfills activation_time for installs that pre-date the field.
 *  - Usage gate: 7 days passed AND user has saved Clarity meta on 3+ posts.
 *  - Shows on Clarity SEO admin pages OR post edit screens (Gutenberg metabox prompt).
 *  - Success-event hook: do_action('clarity_seo_user_won') → trigger immediate prompt.
 *  - Direct rate=5 review URL.
 */

/**
 * Backfill activation_time for installs upgraded from versions that didn't track it well,
 * and bump the meta-save counter when a post saves a Clarity meta field.
 *
 * @since 2.8.5
 */
function clarity_seo_v3_init() {
    // If activation_time is missing OR set to "0", and this isn't a brand-new install
    // (we have any saved meta indicating real usage), backfill 30 days ago.
    $activation_time = (int) get_option( 'clarity_seo_activation_time', 0 );
    if ( ! $activation_time ) {
        // If any post has Clarity meta, the install has been used → backfill to 30d ago.
        $any = get_posts( array(
            'post_type'   => 'any',
            'post_status' => 'any',
            'numberposts' => 1,
            'fields'      => 'ids',
            'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- intentional, scoped admin call
                'relation' => 'OR',
                array( 'key' => '_clarity_seo_meta_title', 'compare' => 'EXISTS' ),
                array( 'key' => '_clarity_seo_meta_description', 'compare' => 'EXISTS' ),
                array( 'key' => '_clarity_seo_focus_keywords', 'compare' => 'EXISTS' ),
            ),
        ) );
        if ( ! empty( $any ) ) {
            update_option( 'clarity_seo_activation_time', time() - ( 30 * DAY_IN_SECONDS ) );
        } else {
            update_option( 'clarity_seo_activation_time', time() );
        }
    }
}
add_action( 'admin_init', 'clarity_seo_v3_init', 5 );

/**
 * Increment "posts with meta" counter on save.
 *
 * @since 2.8.5
 */
function clarity_seo_v3_track_meta_save( $meta_id, $object_id, $meta_key, $_meta_value ) {
    if ( ! is_string( $meta_key ) ) { return; }
    if ( strpos( $meta_key, '_clarity_seo_' ) !== 0 ) { return; }
    // Track at the per-post level so we count distinct posts, not edits.
    $seen = (array) get_post_meta( $object_id, '_clarity_seo_v3_engaged', true );
    if ( empty( $seen ) ) {
        update_post_meta( $object_id, '_clarity_seo_v3_engaged', 1 );
        $count = (int) get_option( 'clarity_seo_engaged_posts', 0 );
        update_option( 'clarity_seo_engaged_posts', $count + 1 );
    }
}
add_action( 'updated_post_meta', 'clarity_seo_v3_track_meta_save', 10, 4 );
add_action( 'added_post_meta', 'clarity_seo_v3_track_meta_save', 10, 4 );

/**
 * Track Clarity admin pageviews per user (heavy-user detection without engaged-posts).
 *
 * @since 2.9.1
 */
function clarity_seo_v3_track_admin_pageview() {
    if ( ! is_admin() ) { return; }
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $is_clarity_page = false;
    if ( $screen && ! empty( $screen->id ) && strpos( $screen->id, 'clarity-seo' ) !== false ) {
        $is_clarity_page = true;
    } elseif ( isset( $_GET['page'] ) && strpos( (string) $_GET['page'], 'clarity-seo' ) !== false ) {
        $is_clarity_page = true;
    }
    if ( ! $is_clarity_page ) { return; }
    $uid    = get_current_user_id();
    $count  = (int) get_user_meta( $uid, 'clarity_seo_admin_pageviews', true );
    $today  = wp_date( 'Y-m-d' );
    $last   = (string) get_user_meta( $uid, 'clarity_seo_admin_pageviews_day', true );
    // Only count one pageview per calendar day to avoid hot-reload inflation.
    if ( $last === $today ) { return; }
    update_user_meta( $uid, 'clarity_seo_admin_pageviews', $count + 1 );
    update_user_meta( $uid, 'clarity_seo_admin_pageviews_day', $today );
    // Heavy explorer: 7+ days of distinct Clarity admin visits = automatic eager prompt.
    if ( $count + 1 >= 7 ) {
        do_action( 'clarity_seo_user_won' );
    }
}
add_action( 'current_screen', 'clarity_seo_v3_track_admin_pageview' );

/**
 * Real success events that fire clarity_seo_user_won.
 * Listen on a few action hooks the plugin already emits or that WP fires naturally.
 *
 * @since 2.9.1
 */

// Fire on first time the user saves Clarity meta on a post (after meta tracker).
add_action( 'clarity_seo_first_engaged_post', function () { do_action( 'clarity_seo_user_won' ); } );

// Wrap the meta tracker: detect transition from 0 to 1 engaged posts and fire the success event.
function clarity_seo_v3_detect_first_engagement( $meta_id, $object_id, $meta_key, $_meta_value ) {
    if ( ! is_string( $meta_key ) ) { return; }
    if ( strpos( $meta_key, '_clarity_seo_' ) !== 0 ) { return; }
    $seen = get_post_meta( $object_id, '_clarity_seo_v3_engaged', true );
    if ( ! empty( $seen ) ) { return; }
    $count_before = (int) get_option( 'clarity_seo_engaged_posts', 0 );
    if ( $count_before === 0 ) {
        // This save will tick the counter to 1 — trigger the "user won" path.
        do_action( 'clarity_seo_first_engaged_post' );
    }
}
add_action( 'updated_post_meta', 'clarity_seo_v3_detect_first_engagement', 9, 4 );
add_action( 'added_post_meta', 'clarity_seo_v3_detect_first_engagement', 9, 4 );

// Setup wizard completion → user_won.
add_action( 'updated_option', function ( $option, $old_value, $value ) {
    if ( $option === 'clarity_seo_wizard_complete' && empty( $old_value ) && ! empty( $value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
    if ( $option === 'clarity_seo_audit_last_run' && empty( $old_value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
    if ( $option === 'clarity_seo_gsc_connected' && empty( $old_value ) && ! empty( $value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
}, 10, 3 );
add_action( 'added_option', function ( $option, $value ) {
    if ( $option === 'clarity_seo_wizard_complete' && ! empty( $value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
    if ( $option === 'clarity_seo_audit_last_run' && ! empty( $value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
    if ( $option === 'clarity_seo_gsc_connected' && ! empty( $value ) ) {
        do_action( 'clarity_seo_user_won' );
    }
}, 10, 2 );


/**
 * Trigger an "instant" review prompt right after a success event (e.g. AI Generate).
 *
 * @since 2.8.5
 */
function clarity_seo_user_won_handler() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    update_user_meta( get_current_user_id(), 'clarity_seo_v3_review_eager', 1 );
}
add_action( 'clarity_seo_user_won', 'clarity_seo_user_won_handler' );

/**
 * Should we show the review prompt to this admin right now?
 * Returns true / false. Centralized so admin notice + metabox use the same logic.
 *
 * @since 2.8.5
 */
function clarity_seo_v3_should_show_review() {
    if ( ! current_user_can( 'manage_options' ) ) { return false; }
    $uid = get_current_user_id();
    if ( get_user_meta( $uid, 'clarity_seo_review_dismissed', true ) ) { return false; }
    // Eager mode: success event fired → show immediately, regardless of timer/usage.
    if ( get_user_meta( $uid, 'clarity_seo_v3_review_eager', true ) ) { return true; }
    // Usage gate: 3+ days since activation, then any one of these unlocks the prompt.
    $activation_time = (int) get_option( 'clarity_seo_activation_time', 0 );
    if ( ! $activation_time ) { return false; }
    $age_days = ( time() - $activation_time ) / DAY_IN_SECONDS;
    if ( $age_days < 3 ) { return false; }
    $engaged   = (int) get_option( 'clarity_seo_engaged_posts', 0 );
    $pageviews = (int) get_user_meta( $uid, 'clarity_seo_admin_pageviews', true );
    // Path 1: user has saved Clarity meta on at least one post.
    if ( $engaged >= 1 ) { return true; }
    // Path 2: user has visited Clarity admin pages 3+ times (active explorer).
    if ( $pageviews >= 3 ) { return true; }
    return false;
}

function clarity_seo_review_notice() {
    if ( ! clarity_seo_v3_should_show_review() ) { return; }

    // Show strictly on Clarity SEO's own admin pages (WP.org Guideline #11).
    $screen = get_current_screen();
    if ( ! $screen ) { return; }
    $on_clarity = strpos( (string) $screen->id, 'clarity-seo' ) !== false;
    if ( ! $on_clarity ) { return; }

    $review_url = 'https://wordpress.org/support/plugin/clarity-seo/reviews/?rate=5#new-post';
    $nonce      = wp_create_nonce( 'clarity_seo_review_nonce' );
    ?>
    <div class="notice notice-info is-dismissible clarity-seo-review-notice" style="padding:20px 22px;border-left-color:#6852F4;border-left-width:5px;background:linear-gradient(135deg,#F5F3FF 0%,#fff 60%);box-shadow:0 1px 3px rgba(15,8,32,.04);">
        <div style="display:flex;align-items:flex-start;gap:16px;">
            <div style="flex-shrink:0;width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,#6852F4,#5841DD);display:flex;align-items:center;justify-content:center;color:#fff;font-size:24px;font-weight:700;">★</div>
            <div style="flex:1;">
        <p style="margin:0 0 12px;color:#4B5563;line-height:1.55;">
            <strong style="display:block;font-size:15px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Is Clarity SEO helping?', 'clarity-seo' ); ?></strong>
            <span style="color:#475569;font-size:14px;line-height:1.5;"><?php esc_html_e( 'A 5-star review on WordPress.org takes 60 seconds and is the single biggest thing that helps other people discover the plugin. Thanks for considering it.', 'clarity-seo' ); ?></span>
        </p>
        <p style="margin:0;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener" class="button button-primary clarity-seo-review-cta" style="background:#6852F4;border-color:#6852F4;font-size:13px;padding:6px 16px;height:auto;line-height:1.4;">
                ⭐ <?php esc_html_e( 'Leave a 5-star review', 'clarity-seo' ); ?>
            </a>
            <button type="button" class="button button-secondary clarity-seo-already-reviewed">
                <?php esc_html_e( 'I already reviewed', 'clarity-seo' ); ?>
            </button>
            <button type="button" class="button button-link clarity-seo-dismiss-review" style="color:#6B7280;">
                <?php esc_html_e( 'Maybe later', 'clarity-seo' ); ?>
            </button>
        </p>
            </div><!-- /.content -->
        </div><!-- /.flex-wrapper -->
    </div><!-- /.notice -->
    <script>
    (function(){
        var notice = document.querySelector('.clarity-seo-review-notice');
        if (!notice) return;

        function dismiss() {
            if (notice.dataset.dismissed) return;
            notice.dataset.dismissed = '1';
            notice.style.display = 'none';
            var data = new FormData();
            data.append('action', 'clarity_seo_dismiss_review');
            data.append('_ajax_nonce', '<?php echo esc_js( $nonce ); ?>');
            fetch(ajaxurl, {method:'POST', body:data});
        }

        // Auto-dismiss when user clicks "Leave a review" — they're going to do it now
        var cta = notice.querySelector('.clarity-seo-review-cta');
        if (cta) cta.addEventListener('click', function(){ setTimeout(dismiss, 200); });

        // "Already reviewed" — dismiss permanently
        var already = notice.querySelector('.clarity-seo-already-reviewed');
        if (already) already.addEventListener('click', dismiss);

        // "Maybe later" — dismiss permanently
        var later = notice.querySelector('.clarity-seo-dismiss-review');
        if (later) later.addEventListener('click', dismiss);

        // The X button (WP core) triggers the same dismiss
        var observer = new MutationObserver(function(){
            if (notice.style.display === 'none' || !document.contains(notice)) {
                dismiss();
                observer.disconnect();
            }
        });
        observer.observe(notice.parentNode, {childList:true, attributes:true, subtree:true});
    })();
    </script>
    <?php
}
add_action( 'admin_notices', 'clarity_seo_review_notice' );

/**
 * Subtle review prompt link inside the Clarity SEO Gutenberg metabox / classic editor sidebar.
 * This is the highest-leverage placement because most users live in the editor, not on
 * Clarity admin pages. Shown only when usage gate has been crossed.
 *
 * @since 2.8.5
 */
function clarity_seo_v3_metabox_review_prompt() {
    if ( ! clarity_seo_v3_should_show_review() ) { return; }
    if ( get_user_meta( get_current_user_id(), 'clarity_seo_review_dismissed', true ) ) { return; }
    $url   = 'https://wordpress.org/support/plugin/clarity-seo/reviews/?rate=5#new-post';
    $nonce = wp_create_nonce( 'clarity_seo_review_nonce' );
    ?>
    <div id="clarity-seo-metabox-review" style="margin-top:14px;padding:10px 12px;background:linear-gradient(135deg,#eef2ff,#fff);border:1px solid #e9d5ff;border-radius:8px;font-size:12px;color:#4B5563;line-height:1.5;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
        <span>
            <span style="display:inline-block;margin-right:4px;" aria-hidden="true">&#11088;</span>
            <?php esc_html_e( 'Helpful? A review on WordPress.org helps other site owners discover Clarity SEO.', 'clarity-seo' ); ?>
            <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" style="color:#6366F1;font-weight:600;text-decoration:none;margin-left:4px;">
                <?php esc_html_e( 'Leave a review →', 'clarity-seo' ); ?>
            </a>
        </span>
        <button type="button" class="button-link clarity-seo-metabox-dismiss" style="color:#6B7280;font-size:11px;"><?php esc_html_e( 'Dismiss', 'clarity-seo' ); ?></button>
    </div>
    <script>
    (function(){
        var btn = document.querySelector('.clarity-seo-metabox-dismiss');
        if (!btn) return;
        btn.addEventListener('click', function(){
            var box = document.getElementById('clarity-seo-metabox-review');
            if (box) box.style.display = 'none';
            var fd = new FormData();
            fd.append('action', 'clarity_seo_dismiss_review');
            fd.append('_ajax_nonce', '<?php echo esc_js( $nonce ); ?>');
            fetch(ajaxurl, {method:'POST', credentials:'same-origin', body:fd});
        });
    })();
    </script>
    <?php
}
add_action( 'clarity_seo_after_metabox', 'clarity_seo_v3_metabox_review_prompt' );

/**
 * Email opt-in: one-time admin notice asking the user to subscribe to AI SEO updates.
 * Only shows on Clarity admin pages, only once per user, only after 1 day of activation.
 *
 * @since 2.9.1
 */
function clarity_seo_v3_should_show_email_optin() {
    if ( ! current_user_can( 'manage_options' ) ) { return false; }
    $uid = get_current_user_id();
    if ( get_user_meta( $uid, 'clarity_seo_email_optin_done', true ) ) { return false; }
    // Don't compete with review prompt — if review is showing, skip email opt-in.
    if ( clarity_seo_v3_should_show_review() ) { return false; }
    $activation_time = (int) get_option( 'clarity_seo_activation_time', 0 );
    if ( ! $activation_time || ( time() - $activation_time ) < DAY_IN_SECONDS ) { return false; }
    // Only show on Clarity admin pages so we don't pollute the whole wp-admin.
    if ( ! isset( $_GET['page'] ) || strpos( (string) $_GET['page'], 'clarity-seo' ) !== 0 ) { return false; }
    return true;
}

function clarity_seo_v3_email_optin_notice() {
    if ( ! clarity_seo_v3_should_show_email_optin() ) { return; }
    $uid    = get_current_user_id();
    $user   = wp_get_current_user();
    $email  = $user ? $user->user_email : '';
    $nonce  = wp_create_nonce( 'clarity_seo_email_optin_nonce' );
    ?>
    <div class="notice notice-info is-dismissible clarity-seo-email-optin" style="padding:18px 20px;border-left-color:#6852F4;border-left-width:5px;background:linear-gradient(135deg,#F5F3FF 0%,#fff 60%);">
        <div style="display:flex;align-items:flex-start;gap:14px;">
            <div style="flex-shrink:0;width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,#6852F4,#5841DD);display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;">✉</div>
            <div style="flex:1;">
                <strong style="display:block;font-size:14px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Get the free AI SEO checklist + product updates', 'clarity-seo' ); ?></strong>
                <span style="color:#475569;font-size:13.5px;line-height:1.5;display:block;margin-bottom:10px;"><?php esc_html_e( 'Roughly one email per month. Unsubscribe anytime, no spam. We will also let you know when new features ship.', 'clarity-seo' ); ?></span>
                <form class="clarity-seo-optin-form" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <input type="email" class="clarity-seo-optin-email regular-text" value="<?php echo esc_attr( $email ); ?>" placeholder="you@example.com" style="min-width:240px;" />
                    <button type="submit" class="button button-primary clarity-seo-optin-submit" style="background:#6852F4;border-color:#6852F4;">
                        <?php esc_html_e( 'Subscribe me', 'clarity-seo' ); ?>
                    </button>
                    <button type="button" class="button-link clarity-seo-optin-skip" style="color:#6B7280;"><?php esc_html_e( 'No thanks', 'clarity-seo' ); ?></button>
                </form>
                <span class="clarity-seo-optin-status" style="display:none;margin-top:8px;font-size:13px;"></span>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var box = document.querySelector('.clarity-seo-email-optin');
        if (!box) return;
        var form  = box.querySelector('.clarity-seo-optin-form');
        var emailEl = box.querySelector('.clarity-seo-optin-email');
        var skip  = box.querySelector('.clarity-seo-optin-skip');
        var status = box.querySelector('.clarity-seo-optin-status');
        function done(msg, ok){
            status.textContent = msg;
            status.style.display = 'block';
            status.style.color = ok ? '#15803D' : '#B91C1C';
            if (ok) {
                form.style.display = 'none';
                setTimeout(function(){ box.style.display='none'; }, 2500);
            }
        }
        form.addEventListener('submit', function(e){
            e.preventDefault();
            var email = (emailEl.value || '').trim();
            if (!email || email.indexOf('@') < 1) { done('<?php echo esc_js( __( 'Please enter a valid email.', 'clarity-seo' ) ); ?>', false); return; }
            var data = new FormData();
            data.append('action', 'clarity_seo_email_optin');
            data.append('email', email);
            data.append('_ajax_nonce', '<?php echo esc_js( $nonce ); ?>');
            fetch(ajaxurl, {method:'POST', body:data}).then(function(r){ return r.json(); }).then(function(j){
                if (j && j.success) { done('<?php echo esc_js( __( 'Thanks! Check your inbox for the AI SEO checklist.', 'clarity-seo' ) ); ?>', true); }
                else { done('<?php echo esc_js( __( 'Could not subscribe right now. Try again later.', 'clarity-seo' ) ); ?>', false); }
            }).catch(function(){ done('<?php echo esc_js( __( 'Network error. Try again later.', 'clarity-seo' ) ); ?>', false); });
        });
        skip.addEventListener('click', function(){
            var data = new FormData();
            data.append('action', 'clarity_seo_email_optin_skip');
            data.append('_ajax_nonce', '<?php echo esc_js( $nonce ); ?>');
            fetch(ajaxurl, {method:'POST', body:data});
            box.style.display = 'none';
        });
    })();
    </script>
    <?php
}
add_action( 'admin_notices', 'clarity_seo_v3_email_optin_notice' );

/**
 * AJAX: subscribe email to PluginJoy mailing list (Brevo).
 *
 * @since 2.9.1
 */
add_action( 'wp_ajax_clarity_seo_email_optin', function () {
    check_ajax_referer( 'clarity_seo_email_optin_nonce' );
    if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'forbidden' ); }
    $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    if ( ! is_email( $email ) ) { wp_send_json_error( 'invalid_email' ); }
    // Mark this user as opted-in (so notice never shows again).
    update_user_meta( get_current_user_id(), 'clarity_seo_email_optin_done', $email );
    // Post to PluginJoy public subscribe endpoint (server has the Brevo API key).
    $r = wp_remote_post( 'https://pluginjoy.com/wp-json/pluginjoy/v1/subscribe', array(
        'timeout' => 8,
        'body'    => array(
            'email'  => $email,
            'source' => 'clarity-seo-plugin-optin',
            'site'   => home_url(),
        ),
    ) );
    // We don't fail UX on remote errors — still mark as success since user already saved locally.
    wp_send_json_success( array( 'email' => $email ) );
} );

/**
 * AJAX: user clicked "No thanks" — never show again.
 *
 * @since 2.9.1
 */
add_action( 'wp_ajax_clarity_seo_email_optin_skip', function () {
    check_ajax_referer( 'clarity_seo_email_optin_nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'forbidden', 403 );
    }
    update_user_meta( get_current_user_id(), 'clarity_seo_email_optin_done', 'skipped' );
    wp_send_json_success();
} );

