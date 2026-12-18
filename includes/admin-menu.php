<?php
/**
 * Admin Menu & Dashboard
 * Admin interface with Upgrade to Pro page and dashboard
 *
 * @package Clarity_SEO
 * @since 2.3.0
 * @updated 2.8.0 - Replaced SiteBirds upgrade-path with Clarity SEO Pro upgrade-path on PluginJoy
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CLARITY_SEO_SITE_URL', 'https://pluginjoy.com' );
define( 'CLARITY_SEO_PRO_URL', 'https://pluginjoy.com/plugins/clarity-seo/' );
define( 'CLARITY_SEO_SITEBIRDS_URL', 'https://sitebirds.com' );


/**
 * Add main admin menu
 */
function clarity_seo_add_admin_menu() {
    add_menu_page(
        __( 'Clarity SEO', 'clarity-seo' ),
        __( 'Clarity SEO', 'clarity-seo' ),
        'manage_options',
        'clarity-seo',
        'clarity_seo_dashboard_page',
        // 3 sails matching the Clarity logo composition — SVG data URI so WP
        // applies the standard menu color filter (grey by default, white when
        // active/hovered). Same visual style as dashicons.
        // Wings PNG extracted exactly from the Clarity logo (purple background
        // removed, 3 layered wings preserved with their original opacities).
        // CSS filter below tints it grey by default, white when active —
        // matching WP dashicon behaviour while keeping the EXACT logo shape.
        plugins_url( 'assets/menu-icon.png', dirname( __FILE__ ) ),
        30
    );

    // v2.9.2 — slimmed top-level menu: Dashboard + SEO Audit + Settings only.
    // 404 Monitor, Setup Wizard, Redirects, AI Search and Tools moved INTO Settings tabs.
    add_submenu_page( 'clarity-seo', __( 'Dashboard', 'clarity-seo' ), __( 'Dashboard', 'clarity-seo' ), 'manage_options', 'clarity-seo', 'clarity_seo_dashboard_page' );
    add_submenu_page( 'clarity-seo', __( 'SEO Audit', 'clarity-seo' ), __( 'SEO Audit', 'clarity-seo' ), 'manage_options', 'clarity-seo-audit', 'clarity_seo_audit_page' );
    add_submenu_page( 'clarity-seo', __( 'Settings', 'clarity-seo' ), __( 'Settings', 'clarity-seo' ), 'manage_options', 'clarity-seo-settings', 'clarity_seo_settings_page' );

    // Hidden pages — registered for routing but not shown in sidebar (null parent).
    add_submenu_page( null, __( '404 Monitor', 'clarity-seo' ), __( '404 Monitor', 'clarity-seo' ), 'manage_options', 'clarity-seo-404', 'clarity_seo_404_callback' );
    add_submenu_page( null, __( 'Setup Wizard', 'clarity-seo' ), __( 'Setup Wizard', 'clarity-seo' ), 'manage_options', 'clarity-seo-wizard', 'clarity_seo_wizard_callback' );

    // When Pro license is active: hide "Upgrade to Pro" entirely.
    // (Pro plugin registers its own License + Pro Settings + AI Visibility menus instead.)
    if ( ! clarity_seo_is_pro_active() ) {
        add_submenu_page(
            'clarity-seo',
            __( 'Upgrade to Pro', 'clarity-seo' ),
            '<span class="dashicons dashicons-star-filled" style="font-size:16px;width:16px;height:16px;margin-right:5px;color:#F59E0B;"></span><span style="color:#6366F1;font-weight:600;">' . __( 'Upgrade to Pro', 'clarity-seo' ) . '</span>',
            'manage_options',
            'clarity-seo-pro',
            'clarity_seo_pro_page'
        );
    }
}
add_action( 'admin_menu', 'clarity_seo_add_admin_menu', 9 );

/**
 * Globally size + center the Clarity SEO menu icon. WP renders SVG data-URI
 * icons as the background-image of .wp-menu-image — we override the size
 * (default 20px → 24px) and tighten vertical padding so the wings sit
 * centered. Loads on every admin page so the icon looks right everywhere.
 */
function clarity_seo_menu_icon_global_css() {
    echo '<style>
        /* Clarity SEO menu icon — exact logo wings PNG, tinted via CSS filter.
           Uses ONLY img-level rules so the container keeps WP\'s default 34px
           height — otherwise the next menu item (Downloads) gets pushed right. */
        #toplevel_page_clarity-seo .wp-menu-image img {
            width: 24px !important;
            height: 24px !important;
            padding: 5px 0 !important;
            margin: 0 !important;
            opacity: 0.65;
            filter: brightness(0) invert(80%);
            transition: opacity .15s, filter .15s;
            box-sizing: content-box !important;
        }
        #toplevel_page_clarity-seo:hover .wp-menu-image img,
        #toplevel_page_clarity-seo.current .wp-menu-image img,
        #toplevel_page_clarity-seo.wp-has-current-submenu .wp-menu-image img {
            opacity: 1;
            filter: brightness(0) invert(100%);
        }
    </style>';
}
add_action( 'admin_head', 'clarity_seo_menu_icon_global_css' );

/**
 * v2.9.0 — Consolidate the Pro plugin's separate submenu pages (Pro License,
 * Pro Settings, AI Visibility) into a single "Pro" item under Clarity SEO.
 *
 * We KEEP the original Pro submenu entries (so WP's capability check still
 * resolves their slugs) but tag them with a `clarity-pro-hidden` class so CSS
 * removes them from the sidebar. A new "Pro" entry pointing at the first Pro
 * page is appended after the free items.
 */
function clarity_seo_consolidate_pro_submenu() {
    if ( ! clarity_seo_is_pro_active() ) return;
    global $submenu;
    if ( empty( $submenu['clarity-seo'] ) ) return;

    $free_slugs = array( 'clarity-seo', 'clarity-seo-audit', 'clarity-seo-settings', 'clarity-seo-404', 'clarity-seo-wizard', 'clarity-seo-pro' );

    $first_pro_slug = '';
    foreach ( $submenu['clarity-seo'] as $key => $item ) {
        $slug = isset( $item[2] ) ? $item[2] : '';
        if ( in_array( $slug, $free_slugs, true ) ) continue;

        if ( ! $first_pro_slug ) $first_pro_slug = $slug;
        // Tag the Pro entry so CSS can hide it (route still works).
        if ( ! isset( $submenu['clarity-seo'][ $key ][4] ) ) $submenu['clarity-seo'][ $key ][4] = '';
        $submenu['clarity-seo'][ $key ][4] = trim( $submenu['clarity-seo'][ $key ][4] . ' clarity-pro-hidden' );
    }
    if ( ! $first_pro_slug ) return;

    // Append the consolidated "Pro" entry — first Pro page is its target.
    $submenu['clarity-seo'][] = array(
        __( 'Pro', 'clarity-seo' ),
        'manage_options',
        $first_pro_slug,
        __( 'Pro', 'clarity-seo' ),
        'clarity-pro-consolidated',
    );
}
add_action( 'admin_menu', 'clarity_seo_consolidate_pro_submenu', 999 );

/**
 * Hide the original individual Pro submenu items (License, Pro Settings, AI
 * Visibility) — they're replaced by the consolidated "Pro" item with tabs.
 */
function clarity_seo_pro_consolidated_css() {
    echo '<style>#adminmenu li.clarity-pro-hidden { display: none !important; }</style>';
}
add_action( 'admin_head', 'clarity_seo_pro_consolidated_css' );

function clarity_seo_remove_duplicate_menus() {
    // Remove any duplicates from Tools menu
    remove_submenu_page( 'tools.php', 'clarity-seo-404' );
    
    // Remove any duplicates from Settings menu
    remove_submenu_page( 'options-general.php', 'clarity-seo-wizard' );
    remove_submenu_page( 'options-general.php', 'clarity-seo' );
    remove_submenu_page( 'options-general.php', 'clarity-seo-settings' );
    
    // Direct manipulation of global menu arrays for stubborn items
    global $submenu;
    
    // Remove from Settings menu (options-general.php)
    if (isset($submenu['options-general.php'])) {
        foreach ($submenu['options-general.php'] as $key => $item) {
            // Check if menu item contains clarity-seo in the slug
            if (isset($item[2]) && (
                strpos($item[2], 'clarity-seo') !== false ||
                strpos($item[2], 'clarity_seo') !== false ||
                (isset($item[0]) && (
                    strpos($item[0], 'SEO Optimizer') !== false ||
                    strpos($item[0], 'SEO Wizard') !== false ||
                    strpos($item[0], 'Clarity') !== false
                ))
            )) {
                unset($submenu['options-general.php'][$key]);
            }
        }
    }
    
    // Remove from Tools menu (tools.php)
    if (isset($submenu['tools.php'])) {
        foreach ($submenu['tools.php'] as $key => $item) {
            if (isset($item[2]) && (
                strpos($item[2], 'clarity-seo') !== false ||
                strpos($item[2], 'clarity_seo') !== false
            )) {
                unset($submenu['tools.php'][$key]);
            }
        }
    }
}
add_action( 'admin_menu', 'clarity_seo_remove_duplicate_menus', 999 );

// Final cleanup - remove any lingering items
function clarity_seo_final_menu_cleanup() {
    global $submenu;
    
    // Settings menu cleanup
    if (isset($submenu['options-general.php'])) {
        foreach ($submenu['options-general.php'] as $key => $item) {
            if (!isset($item[2]) && !isset($item[0])) continue;
            
            $should_remove = false;
            
            // Check by slug
            if (isset($item[2])) {
                $slug = strtolower($item[2]);
                if (strpos($slug, 'clarity') !== false || 
                    strpos($slug, 'seo-wizard') !== false ||
                    strpos($slug, 'seo-optimizer') !== false ||
                    strpos($slug, '404') !== false) {
                    $should_remove = true;
                }
            }
            
            // Check by title
            if (isset($item[0])) {
                $title = strtolower(wp_strip_all_tags($item[0]));
                if (strpos($title, 'seo optimizer') !== false ||
                    strpos($title, 'seo wizard') !== false ||
                    strpos($title, '404 monitor') !== false ||
                    strpos($title, 'clarity') !== false ||
                    strpos($title, 'setup wizard') !== false) {
                    $should_remove = true;
                }
            }
            
            if ($should_remove) {
                unset($submenu['options-general.php'][$key]);
            }
        }
    }
    
    // Tools menu cleanup
    if (isset($submenu['tools.php'])) {
        foreach ($submenu['tools.php'] as $key => $item) {
            if (!isset($item[2]) && !isset($item[0])) continue;
            
            $should_remove = false;
            
            // Check by slug
            if (isset($item[2])) {
                $slug = strtolower($item[2]);
                if (strpos($slug, 'clarity') !== false || 
                    strpos($slug, '404') !== false) {
                    $should_remove = true;
                }
            }
            
            // Check by title  
            if (isset($item[0])) {
                $title = strtolower(wp_strip_all_tags($item[0]));
                if (strpos($title, '404 monitor') !== false ||
                    strpos($title, 'clarity') !== false) {
                    $should_remove = true;
                }
            }
            
            if ($should_remove) {
                unset($submenu['tools.php'][$key]);
            }
        }
    }
}
add_action( 'admin_head', 'clarity_seo_final_menu_cleanup', 9999 );



function clarity_seo_enqueue_admin_styles( $hook ) {
    if ( strpos( $hook, 'clarity-seo' ) === false ) {
        return;
    }
    wp_enqueue_style( 'clarity-seo-admin', CLARITY_SEO_PLUGIN_URL . 'includes/admin-style.css', array(), CLARITY_SEO_VERSION );
}
add_action( 'admin_enqueue_scripts', 'clarity_seo_enqueue_admin_styles', 20 );

/**
 * Dashboard page
 */
function clarity_seo_dashboard_page() {
    $total_404s  = clarity_seo_get_404_count();
    $total_posts = (int) ( wp_count_posts('post')->publish ?? 0 );
    $total_pages = (int) ( wp_count_posts('page')->publish ?? 0 );

    global $wpdb;
    $table_404   = $wpdb->prefix . 'clarity_seo_404_logs';
    $table_check = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_404 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only feature, manual cache flushed via plugin
    $recent_404s = 0;
    if ( $table_check === $table_404 ) {
        $recent_404s = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_404} WHERE last_seen > DATE_SUB(NOW(), INTERVAL 7 DAY)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
    }

    $pro_url  = CLARITY_SEO_PRO_URL;
    $site_url = CLARITY_SEO_SITE_URL;
    ?>
    <div class="wrap clarity-seo-wrap">
        <?php
        // v2.9.0 — WP.org banner-style hero
        clarity_seo_render_admin_header(
            __( 'Dashboard', 'clarity-seo' ),
            __( 'Lightweight SEO + AI search visibility — built for the AI search era.', 'clarity-seo' )
        );
        ?>
        <div class="clarity-container">
            <?php
            // v2.9.0 — Smart site SEO health status (replaces old welcome card).
            if ( function_exists( 'clarity_seo_v290_render_smart_status' ) ) {
                clarity_seo_v290_render_smart_status();
            }
            // v2.9.0 — Shortcuts row (GSC, Analytics, llms.txt, Audit).
            if ( function_exists( 'clarity_seo_v290_render_shortcuts' ) ) {
                clarity_seo_v290_render_shortcuts();
            }

            // v2.9.0 — Compact GSC summary card (linked to full table in Settings GSC tab).
            if ( function_exists( 'clarity_seo_render_gsc_mini_card' ) ) {
                clarity_seo_render_gsc_mini_card();
            }

            // Setup Wizard reminder if not yet done.
            if ( ! get_option( 'clarity_seo_wizard_complete', false ) ) : ?>
                <div class="clarity-card" style="background:linear-gradient(135deg,#FFFBEB,#FFFFFF);border-color:#FCD34D;">
                    <h3 style="margin:0 0 6px;display:flex;align-items:center;gap:8px;"><span class="dashicons dashicons-lightbulb" style="color:#F59E0B;"></span> <?php esc_html_e( 'Finish your Setup Wizard', 'clarity-seo' ); ?></h3>
                    <p style="margin:0 0 12px;color:#6B7280;"><?php esc_html_e( 'Get the best out of Clarity SEO — 3-minute setup walks you through the essentials.', 'clarity-seo' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-wizard' ) ); ?>" class="clarity-btn clarity-btn-primary"><span class="dashicons dashicons-arrow-right-alt"></span> <?php esc_html_e( 'Start Setup', 'clarity-seo' ); ?></a>
                </div>
            <?php else : ?>
                <div class="clarity-wizard-done">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <div>
                        <strong style="color:#0F0820;"><?php esc_html_e( 'Setup complete', 'clarity-seo' ); ?></strong>
                        <div style="font-size:12px;color:#6B7280;"><?php esc_html_e( 'Clarity is configured and running on your site.', 'clarity-seo' ); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="clarity-stats-grid">
                <a class="clarity-stat-card" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" title="<?php esc_attr_e( 'Open Posts list', 'clarity-seo' ); ?>"><div class="stat-icon stat-icon-posts"><span class="dashicons dashicons-edit"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_posts ); ?></div><div class="stat-label"><?php esc_html_e( 'Posts', 'clarity-seo' ); ?></div></div></a>
                <a class="clarity-stat-card" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>" title="<?php esc_attr_e( 'Open Pages list', 'clarity-seo' ); ?>"><div class="stat-icon stat-icon-pages"><span class="dashicons dashicons-admin-page"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_pages ); ?></div><div class="stat-label"><?php esc_html_e( 'Pages', 'clarity-seo' ); ?></div></div></a>
                <a class="clarity-stat-card" href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-404' ) ); ?>" title="<?php esc_attr_e( 'Open 404 Monitor', 'clarity-seo' ); ?>"><div class="stat-icon stat-icon-404"><span class="dashicons dashicons-warning"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_404s ); ?></div><div class="stat-label"><?php esc_html_e( '404 Errors', 'clarity-seo' ); ?></div></div></a>
                <a class="clarity-stat-card" href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-404' ) ); ?>" title="<?php esc_attr_e( 'Open 404 Monitor — last 7 days', 'clarity-seo' ); ?>"><div class="stat-icon stat-icon-recent"><span class="dashicons dashicons-clock"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $recent_404s ); ?></div><div class="stat-label"><?php esc_html_e( 'Last 7 Days', 'clarity-seo' ); ?></div></div></a>
            </div>

            <!-- Bulk Generate Tool -->
            <div class="clarity-card" style="margin-bottom:24px;">
                <h3 style="margin:0 0 8px;display:flex;align-items:center;gap:8px;"><span class="dashicons dashicons-admin-tools" style="color:#6366F1;"></span> <?php esc_html_e( 'Quick Optimize', 'clarity-seo' ); ?></h3>
                <p style="color:#6B7280;margin:0 0 16px;"><?php esc_html_e( 'Auto-generate missing meta titles and descriptions for all published posts and pages.', 'clarity-seo' ); ?></p>
                <button type="button" id="clarity-bulk-generate" class="button button-primary" style="background:#6366F1;border-color:#6366F1;">
                    <span class="dashicons dashicons-update" style="margin-top:4px;"></span> <?php esc_html_e( 'Generate Missing Meta Data', 'clarity-seo' ); ?>
                </button>
                <span id="clarity-bulk-result" style="margin-left:12px;color:#6B7280;"></span>
            </div>
            <script>
            document.getElementById('clarity-bulk-generate')?.addEventListener('click', function() {
                var btn = this;
                var result = document.getElementById('clarity-bulk-result');
                btn.disabled = true;
                btn.querySelector('.dashicons').classList.add('spin');
                result.textContent = '<?php echo esc_js( __( 'Working...', 'clarity-seo' ) ); ?>';

                var data = new FormData();
                data.append('action', 'clarity_seo_bulk_generate');
                data.append('_ajax_nonce', '<?php echo esc_js( wp_create_nonce( 'clarity_seo_bulk_generate_nonce' ) ); ?>');

                fetch(ajaxurl, {method:'POST', body: data})
                    .then(function(r){ return r.json(); })
                    .then(function(resp) {
                        btn.disabled = false;
                        btn.querySelector('.dashicons').classList.remove('spin');
                        if (resp.success) {
                            result.textContent = '\u2713 ' +
                                '<?php echo esc_js( __( 'Done!', 'clarity-seo' ) ); ?> ' +
                                resp.data.titles + ' <?php echo esc_js( __( 'titles', 'clarity-seo' ) ); ?>, ' +
                                resp.data.descs + ' <?php echo esc_js( __( 'descriptions generated', 'clarity-seo' ) ); ?> (' +
                                resp.data.checked + ' <?php echo esc_js( __( 'posts checked', 'clarity-seo' ) ); ?>)';
                            result.style.color = '#00a32a';
                        } else {
                            result.textContent = '❌ ' + (resp.data || 'Error');
                            result.style.color = '#d63638';
                        }
                    })
                    .catch(function() {
                        btn.disabled = false;
                        btn.querySelector('.dashicons').classList.remove('spin');
                        result.textContent = '❌ <?php echo esc_js( __( 'Network error', 'clarity-seo' ) ); ?>';
                        result.style.color = '#d63638';
                    });
            });
            </script>
            <style>.spin{animation:clarity-spin 1s linear infinite}@keyframes clarity-spin{from{transform:rotate(0)}to{transform:rotate(360deg)}}</style>

            <div class="clarity-two-col">
                <div class="clarity-card">
                    <h3><?php esc_html_e( 'Free Features', 'clarity-seo' ); ?></h3>
                    <ul class="clarity-feature-list">
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Meta Tags & Open Graph', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Schema.org Markup', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'XML Sitemap', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Readability Analysis', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Focus Keywords', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( '301 Redirects', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( '404 Monitor', 'clarity-seo' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'GSC Integration', 'clarity-seo' ); ?></li>
                    </ul>
                </div>
                <div class="clarity-card">
                    <h3><?php esc_html_e( 'Quick Links', 'clarity-seo' ); ?></h3>
                    <div class="clarity-links">
                        <a href="<?php echo esc_url( home_url( '/sitemap.xml' ) ); ?>" target="_blank" class="clarity-link"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'View Sitemap', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" class="clarity-link"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'View Robots.txt', 'clarity-seo' ); ?></a>
                        <a href="https://search.google.com/search-console" target="_blank" class="clarity-link"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Google Search Console', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" class="clarity-link"><span class="dashicons dashicons-external"></span> <?php esc_html_e( 'PluginJoy.com', 'clarity-seo' ); ?></a>
                    </div>
                </div>
            </div>

            <?php if ( clarity_seo_is_pro_active() ) : ?>
            <!-- Pro Active Badge -->
            <div class="clarity-card clarity-pro-active">
                <div class="pro-teaser-content">
                    <div class="pro-teaser-text">
                        <span class="pro-badge clarity-pro-badge-active">✓ PRO ACTIVE</span>
                        <h3><?php esc_html_e( 'Clarity SEO Pro is unlocked on this site', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'AI Meta Suggestions, AI Visibility Tracker, Advanced Schema and priority support are now active. Open any post to see the AI metabox in the sidebar, or visit AI Visibility to set up tracking.', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="pro-teaser-action">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro-aivis' ) ); ?>" class="clarity-btn clarity-btn-primary"><span class="dashicons dashicons-chart-line"></span> <?php esc_html_e( 'Open AI Visibility', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro-license' ) ); ?>" class="pro-learn-more"><?php esc_html_e( 'License details →', 'clarity-seo' ); ?></a>
                    </div>
                </div>
            </div>
            <?php else : ?>
            <!-- Upgrade to Pro Teaser -->
            <div class="clarity-card clarity-pro-teaser">
                <div class="pro-teaser-content">
                    <div class="pro-teaser-text">
                        <span class="pro-badge">PRO · AI INCLUDED</span>
                        <h3><?php esc_html_e( 'Premium AI included. Click and it works.', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'No OpenAI or Claude account needed. Pro includes monthly AI credits powered by Claude Sonnet 4.6 (top-tier quality). AI Meta Suggestions, AI Visibility Tracker, advanced schema, and priority support — for non-technical users too.', 'clarity-seo' ); ?></p>
                        <p style="margin-top:8px;font-size:13px;color:#6366F1;font-weight:600;"><?php esc_html_e( 'From €4.95/mo · 50 AI credits/mo included · top up any time', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="pro-teaser-action">
                        <a href="<?php echo esc_url( clarity_seo_pro_upgrade_url( 'dashboard_teaser' ) ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Get Clarity SEO Pro', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="pro-learn-more"><?php esc_html_e( 'See Free vs Pro →', 'clarity-seo' ); ?></a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="clarity-card clarity-footer">
                <p>
                    <?php /* translators: %s = dynamic value */ ?>
                    <?php printf( esc_html__( 'Made with ❤️ by %s', 'clarity-seo' ), '<a href="' . esc_url( $site_url ) . '" target="_blank"><strong>PluginJoy</strong></a>' ); ?>
                    <span class="separator">•</span>
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank"><?php esc_html_e( 'pluginjoy.com', 'clarity-seo' ); ?></a>
                    <span class="separator">•</span>
                    <a href="https://wordpress.org/support/plugin/clarity-seo/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'clarity-seo' ); ?></a>
                    <span class="separator">•</span>
                    <a href="https://wordpress.org/support/plugin/clarity-seo/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a Review', 'clarity-seo' ); ?></a>
                </p>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Build a tracked Pro upgrade URL with referrer context.
 *
 * @param string $source Where the click originated (button/page slug).
 * @return string The full URL to the PluginJoy Clarity SEO Pro product page.
 */
function clarity_seo_pro_upgrade_url( $source = 'plugin' ) {
    return add_query_arg( array(
        'ref'    => 'clarity_seo_plugin',
        'source' => sanitize_key( $source ),
        'v'      => CLARITY_SEO_VERSION,
    ), CLARITY_SEO_PRO_URL );
}

/**
 * Upgrade to Pro page — pitches Clarity SEO Pro on PluginJoy and links the user there.
 */
function clarity_seo_pro_page() {
    $pro_url       = clarity_seo_pro_upgrade_url( 'pro_page' );
    $sitebirds_url = CLARITY_SEO_SITEBIRDS_URL;
    $site_url      = CLARITY_SEO_SITE_URL;
    ?>
    <div class="clarity-pro-page">
        <div class="clarity-pro-shell">

            <!-- Hero -->
            <section class="clarity-pro-hero">
                <div class="clarity-pro-hero-copy">
                    <span class="clarity-pro-kicker"><?php esc_html_e( 'Clarity SEO Pro', 'clarity-seo' ); ?></span>
                    <h1><?php esc_html_e( 'The lightweight WordPress SEO plugin — built for the AI search era.', 'clarity-seo' ); ?></h1>
                    <p><?php esc_html_e( 'Get AI Meta Suggestions, AI Visibility tracking across ChatGPT, Claude, Gemini and Perplexity, advanced schema, multi-language SEO, and priority support. Same lightweight footprint, much sharper toolkit.', 'clarity-seo' ); ?></p>
                    <div class="clarity-pro-actions">
                        <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener" class="clarity-pro-btn clarity-pro-btn-primary"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Get Clarity SEO Pro', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-audit' ) ); ?>" class="clarity-pro-btn clarity-pro-btn-ghost"><?php esc_html_e( 'Run free SEO audit first', 'clarity-seo' ); ?></a>
                    </div>
                    <div class="clarity-pro-meta">
                        <span><?php esc_html_e( '✓ All free features included', 'clarity-seo' ); ?></span>
                        <span><?php esc_html_e( '✓ 30-day money-back guarantee', 'clarity-seo' ); ?></span>
                        <span><?php esc_html_e( '✓ Priority support', 'clarity-seo' ); ?></span>
                    </div>
                </div>
                <div class="clarity-pro-hero-art">
                    <svg width="160" height="160" viewBox="0 0 160 160" fill="none" aria-hidden="true">
                        <circle cx="80" cy="80" r="72" fill="#6366F1" opacity="0.08"/>
                        <circle cx="80" cy="80" r="52" fill="#6366F1" opacity="0.18"/>
                        <circle cx="80" cy="80" r="32" fill="#6366F1"/>
                        <path d="M80 60 L86 76 L102 78 L90 90 L94 106 L80 98 L66 106 L70 90 L58 78 L74 76 Z" fill="#FBBF24"/>
                    </svg>
                </div>
            </section>

            <!-- Free vs Pro -->
            <section class="clarity-pro-section">
                <h2><?php esc_html_e( 'What you already have. What Pro adds.', 'clarity-seo' ); ?></h2>
                <div class="clarity-pro-grid">
                    <article class="clarity-pro-card">
                        <header>
                            <span class="clarity-pro-pill clarity-pro-pill-free"><?php esc_html_e( 'Free', 'clarity-seo' ); ?></span>
                            <h3><?php esc_html_e( 'The lightweight foundation', 'clarity-seo' ); ?></h3>
                        </header>
                        <ul class="clarity-pro-list">
                            <li><?php esc_html_e( 'Meta tags, Open Graph & Twitter Cards', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Schema.org markup (16+ types)', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Dynamic XML sitemap', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( '301 redirect manager + 404 monitor', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Readability & focus keywords', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Google Search Console integration', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( '31-point SEO audit (including /llms.txt check)', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Yoast & Rank Math import', 'clarity-seo' ); ?></li>
                        </ul>
                    </article>
                    <article class="clarity-pro-card clarity-pro-card-accent">
                        <header>
                            <span class="clarity-pro-pill clarity-pro-pill-pro"><?php esc_html_e( 'Pro', 'clarity-seo' ); ?></span>
                            <h3><?php esc_html_e( 'AI-first SEO superpowers', 'clarity-seo' ); ?></h3>
                        </header>
                        <ul class="clarity-pro-list clarity-pro-list-pro">
                            <li><strong><?php esc_html_e( 'AI Meta Suggestions', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'titles & descriptions written for you', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'AI Visibility Tracker', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'see how you appear in ChatGPT, Claude, Gemini, Perplexity', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'Advanced Schema Pack', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'Recipe, HowTo, Event, Course, Job, Software', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'Multi-language SEO', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'hreflang automation + AI translation hints', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'WooCommerce SEO Pro', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'dynamic variables + variant-aware schema', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'Bulk operations', 'clarity-seo' ); ?></strong> — <?php esc_html_e( 'AI-bulk meta edit, bulk schema apply', 'clarity-seo' ); ?></li>
                            <li><strong><?php esc_html_e( 'Priority support', 'clarity-seo' ); ?></strong> — <?php esc_html_e( '24h response, direct dev access', 'clarity-seo' ); ?></li>
                        </ul>
                        <div class="clarity-pro-card-footer">
                            <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener" class="clarity-pro-btn clarity-pro-btn-primary"><?php esc_html_e( 'See Pro pricing', 'clarity-seo' ); ?></a>
                        </div>
                    </article>
                </div>
            </section>

            <!-- Why upgrade -->
            <section class="clarity-pro-section">
                <h2><?php esc_html_e( 'Why upgrade to Pro?', 'clarity-seo' ); ?></h2>
                <div class="clarity-pro-grid clarity-pro-grid-3">
                    <div class="clarity-pro-card">
                        <h3>🤖 <?php esc_html_e( 'AI is the new search', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'A growing share of search now happens inside ChatGPT, Claude, Gemini and Perplexity. Most SEO plugins are still optimising for Google only. Pro tracks and improves your visibility across all of them.', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="clarity-pro-card">
                        <h3>⚡ <?php esc_html_e( 'Same speed, more power', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'Clarity SEO adds zero frontend JavaScript or CSS to your site. Pro keeps that promise — all heavy lifting happens in admin or scheduled jobs, never on visitor requests.', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="clarity-pro-card">
                        <h3>🛟 <?php esc_html_e( 'Priority support', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'Direct line to the developer with 24-hour response on business days. Setup help, custom schema questions, edge cases — we have you covered.', 'clarity-seo' ); ?></p>
                    </div>
                </div>
            </section>

            <!-- CTA -->
            <section class="clarity-pro-cta">
                <div class="clarity-pro-cta-inner">
                    <h2><?php esc_html_e( 'Ready to rank in Google AND in ChatGPT?', 'clarity-seo' ); ?></h2>
                    <p><?php esc_html_e( 'Get Clarity SEO Pro from PluginJoy. Annual subscription with all updates, or lifetime license. 30-day money-back guarantee.', 'clarity-seo' ); ?></p>
                    <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener" class="clarity-pro-btn clarity-pro-btn-primary clarity-pro-btn-large"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Get Clarity SEO Pro on PluginJoy', 'clarity-seo' ); ?></a>
                </div>
            </section>

            <!-- Companion product (small) -->
            <section class="clarity-pro-companion">
                <div class="clarity-pro-companion-text">
                    <strong><?php esc_html_e( 'Looking for AI chatbot, lead capture and bookings on top of your site?', 'clarity-seo' ); ?></strong>
                    <span><?php esc_html_e( 'Try our companion product SiteBirds — a separate layer that complements Clarity SEO without replacing it.', 'clarity-seo' ); ?></span>
                </div>
                <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" rel="noopener" class="clarity-pro-btn clarity-pro-btn-ghost"><?php esc_html_e( 'Visit sitebirds.com', 'clarity-seo' ); ?></a>
            </section>

            <footer class="clarity-pro-footer">
                <?php /* translators: %s = dynamic value */ ?>
                <span><?php printf( esc_html__( 'Clarity SEO by %s', 'clarity-seo' ), 'PluginJoy' ); ?></span>
                <span>•</span>
                <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" rel="noopener">pluginjoy.com</a>
                <span>•</span>
                <a href="https://wordpress.org/support/plugin/clarity-seo/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'clarity-seo' ); ?></a>
                <span>•</span>
                <a href="https://wordpress.org/support/plugin/clarity-seo/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'clarity-seo' ); ?></a>
            </footer>
        </div>
    </div>
    <?php
}
