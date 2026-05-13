<?php
/**
 * Plugin Name: Clarity SEO
 * Description: Lightweight SEO plugin built for the AI search era — meta tags, Schema.org, sitemap, redirects, and AI-readiness, all under 100KB.
* Version:     2.9.0
 * Author: PluginJoy
 * Author URI: https://pluginjoy.com
 * Contributors: pluginjoy, aacers
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clarity-seo
 * Requires at least: 5.8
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
    load_plugin_textdomain( 'clarity-seo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}


// Plugin constants
define( 'CLARITY_SEO_VERSION', '2.9.0' );

/**
 * Helper: is the Pro license active right now?
 *
 * @since 2.8.2
 * @return bool
 */
function clarity_seo_is_pro_active() {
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
    if ( ! get_query_var( 'clarity_llms_txt' ) ) {
        return;
    }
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
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=clarity-seo-settings' ) ) . '">' . __( 'Settings', 'clarity-seo' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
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
            'meta_query'  => array(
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
    // Usage gate: time + meaningful posts.
    $activation_time = (int) get_option( 'clarity_seo_activation_time', 0 );
    if ( ! $activation_time || ( time() - $activation_time ) < ( 7 * DAY_IN_SECONDS ) ) { return false; }
    $engaged = (int) get_option( 'clarity_seo_engaged_posts', 0 );
    return $engaged >= 3;
}

function clarity_seo_review_notice() {
    if ( ! clarity_seo_v3_should_show_review() ) { return; }

    // Show on Clarity SEO admin pages OR on post edit screens (so Gutenberg users see it).
    $screen = get_current_screen();
    if ( ! $screen ) { return; }
    $on_clarity   = strpos( $screen->id, 'clarity-seo' ) !== false;
    $on_post_edit = in_array( $screen->base, array( 'post', 'edit' ), true );
    if ( ! $on_clarity && ! $on_post_edit ) { return; }

    $review_url = 'https://wordpress.org/support/plugin/clarity-seo/reviews/?rate=5#new-post';
    $nonce      = wp_create_nonce( 'clarity_seo_review_nonce' );
    ?>
    <div class="notice notice-info is-dismissible clarity-seo-review-notice" style="padding:14px 18px;border-left-color:#6366F1;border-left-width:4px;background:linear-gradient(135deg,#eef2ff 0%,#fff 100%);">
        <p style="font-size:15px;margin:0 0 6px;">
            <strong><?php esc_html_e( '🎉 You\'ve been using Clarity SEO for a week!', 'clarity-seo' ); ?></strong>
        </p>
        <p style="margin:0 0 12px;color:#4B5563;line-height:1.55;">
            <?php esc_html_e( 'If Clarity SEO is helping your site rank, a quick 5-star review on WordPress.org would mean the world to us — it\'s the single biggest thing that helps other people discover the plugin.', 'clarity-seo' ); ?>
        </p>
        <p style="margin:0;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener" class="button button-primary clarity-seo-review-cta" style="background:#6366F1;border-color:#6366F1;">
                ⭐ <?php esc_html_e( 'Leave a 5-star review', 'clarity-seo' ); ?>
            </a>
            <button type="button" class="button button-secondary clarity-seo-already-reviewed">
                <?php esc_html_e( 'I already reviewed', 'clarity-seo' ); ?>
            </button>
            <button type="button" class="button button-link clarity-seo-dismiss-review" style="color:#6B7280;">
                <?php esc_html_e( 'Maybe later', 'clarity-seo' ); ?>
            </button>
        </p>
    </div>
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
    $url = 'https://wordpress.org/support/plugin/clarity-seo/reviews/?rate=5#new-post';
    ?>
    <div id="clarity-seo-metabox-review" style="margin-top:14px;padding:10px 12px;background:linear-gradient(135deg,#eef2ff,#fff);border:1px solid #e9d5ff;border-radius:8px;font-size:12px;color:#4B5563;line-height:1.5;">
        <span style="display:inline-block;margin-right:6px;">⭐</span>
        <?php esc_html_e( 'Helpful? A 5-star review on WordPress.org would mean the world.', 'clarity-seo' ); ?>
        <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" style="color:#6366F1;font-weight:600;text-decoration:none;margin-left:4px;">
            <?php esc_html_e( 'Leave a review →', 'clarity-seo' ); ?>
        </a>
    </div>
    <?php
}
add_action( 'clarity_seo_after_metabox', 'clarity_seo_v3_metabox_review_prompt' );
add_action( 'edit_form_after_editor', 'clarity_seo_v3_metabox_review_prompt' );
