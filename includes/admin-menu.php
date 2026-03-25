<?php
/**
 * Admin Menu & Dashboard
 * Admin interface with Clarity + SiteBirds companion page
 *
 * @package Clarity_SEO
 * @since 2.3.0
 * @updated 2.7.0 - Added SiteBirds scan companion page and refreshed dashboard messaging
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CLARITY_SEO_PRO_URL', 'https://sitebirds.com' );
define( 'CLARITY_SEO_SITE_URL', 'https://pluginjoy.com' );
define( 'CLARITY_SEO_SITEBIRDS_URL', 'https://sitebirds.com' );


function clarity_seo_sitebirds_logo_svg() {
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" fill="none" aria-hidden="true"><rect width="100" height="100" rx="18" fill="#6366F1"></rect><path d="M15 65 C15 65, 25 25, 65 15 C55 30, 52 45, 55 55 C45 52, 35 55, 15 65Z" fill="#fff" opacity="0.4"></path><path d="M25 70 C25 70, 35 35, 70 25 C62 38, 58 50, 60 60 C50 57, 42 58, 25 70Z" fill="#fff" opacity="0.65"></path><path d="M35 75 C35 75, 45 42, 78 32 C70 44, 65 55, 66 64 C58 61, 50 62, 35 75Z" fill="#fff" opacity="0.95"></path></svg>';
}

function clarity_seo_sitebirds_prefill() {
    $theme = wp_get_theme();
    $active_plugins = (array) get_option( 'active_plugins', array() );

    return array(
        'source'               => 'clarity_seo_plugin',
        'platform'             => 'wordpress',
        'site_url'             => home_url( '/' ),
        'url'                  => home_url( '/' ),
        'website_url'          => home_url( '/' ),
        'site_name'            => get_bloginfo( 'name' ),
        'name'                 => get_bloginfo( 'name' ),
        'email'                => get_bloginfo( 'admin_email' ),
        'admin_email'          => get_bloginfo( 'admin_email' ),
        'locale'               => determine_locale(),
        'timezone'             => wp_timezone_string() ?: 'UTC',
        'theme_name'           => $theme ? $theme->get( 'Name' ) : '',
        'theme_slug'           => $theme ? $theme->get_stylesheet() : '',
        'active_plugins_count' => count( $active_plugins ),
        'plugin_count'         => count( $active_plugins ),
    );
}

function clarity_seo_sitebirds_wizard_url() {
    return add_query_arg( clarity_seo_sitebirds_prefill(), CLARITY_SEO_SITEBIRDS_URL . '/wizard' );
}

function clarity_seo_sitebirds_scan_summary() {
    $active_plugins = (array) get_option( 'active_plugins', array() );
    $groups = array(
        'forms' => array( 'label' => 'Forms', 'plugins' => array( 'contact-form-7', 'gravityforms', 'wpforms-lite', 'formidable', 'fluentform', 'ninja-forms' ), 'saving' => 15 ),
        'chat' => array( 'label' => 'Live chat', 'plugins' => array( 'tawkto-live-chat', 'tidio-live-chat', 'crisp', 'hubspot', 'drift' ), 'saving' => 19 ),
        'seo' => array( 'label' => 'Extra SEO layers', 'plugins' => array( 'wordpress-seo', 'seo-by-rank-math', 'all-in-one-seo-pack', 'seo-press' ), 'saving' => 19 ),
        'schema' => array( 'label' => 'Schema helpers', 'plugins' => array( 'schema-and-structured-data-for-wp', 'wp-schema-pro' ), 'saving' => 12 ),
        'bookings' => array( 'label' => 'Bookings', 'plugins' => array( 'amelia', 'simply-schedule-appointments', 'booking-calendar', 'easy-appointments' ), 'saving' => 25 ),
        'analytics' => array( 'label' => 'Analytics dashboards', 'plugins' => array( 'google-site-kit', 'monsterinsights', 'ga-google-analytics' ), 'saving' => 12 ),
        'accessibility' => array( 'label' => 'Accessibility add-ons', 'plugins' => array( 'one-click-accessibility', 'pojo-accessibility', 'wp-accessibility', 'a11y-enhancer' ), 'saving' => 9 ),
    );

    $matches = array();
    $estimated = 0;
    foreach ( $active_plugins as $plugin_file ) {
        $slug = dirname( $plugin_file );
        foreach ( $groups as $group_key => $group ) {
            if ( in_array( $slug, $group['plugins'], true ) ) {
                if ( ! isset( $matches[ $group_key ] ) ) {
                    $matches[ $group_key ] = array(
                        'label' => $group['label'],
                        'slug' => $slug,
                        'saving' => $group['saving'],
                    );
                    $estimated += (int) $group['saving'];
                }
            }
        }
    }

    $posts = (int) wp_count_posts( 'post' )->publish;
    $pages = (int) wp_count_posts( 'page' )->publish;
    $content = $posts + $pages;
    $score = 72;
    $score += min( 12, $content > 0 ? 6 : 0 );
    $score += min( 8, count( $matches ) * 2 );
    $score = min( 96, $score );

    return array(
        'score' => $score,
        'matches' => array_values( $matches ),
        'replaceable_count' => count( $matches ),
        'estimated_saving' => $estimated,
        'content_count' => $content,
        'plugin_count' => count( $active_plugins ),
    );
}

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
        'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHZpZXdCb3g9IjAgMCAyMCAyMCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMCIgY3k9IjEwIiByPSI4IiBmaWxsPSIjN0MzQUVEIi8+PGNpcmNsZSBjeD0iMTAiIGN5PSIxMCIgcj0iNSIgZmlsbD0id2hpdGUiLz48L3N2Zz4=',
        30
    );

    add_submenu_page( 'clarity-seo', __( 'Dashboard', 'clarity-seo' ), '<span class="dashicons dashicons-dashboard" style="font-size:16px;width:16px;height:16px;margin-right:5px;"></span>' . __( 'Dashboard', 'clarity-seo' ), 'manage_options', 'clarity-seo', 'clarity_seo_dashboard_page' );
    add_submenu_page( 'clarity-seo', __( 'Settings', 'clarity-seo' ), '<span class="dashicons dashicons-admin-settings" style="font-size:16px;width:16px;height:16px;margin-right:5px;"></span>' . __( 'Settings', 'clarity-seo' ), 'manage_options', 'clarity-seo-settings', 'clarity_seo_settings_page' );
    add_submenu_page( 'clarity-seo', __( 'SEO Audit', 'clarity-seo' ), '<span class="dashicons dashicons-analytics" style="font-size:16px;width:16px;height:16px;margin-right:5px;"></span>' . __( 'SEO Audit', 'clarity-seo' ), 'manage_options', 'clarity-seo-audit', 'clarity_seo_audit_page' );
    add_submenu_page( 'clarity-seo', __( '404 Monitor', 'clarity-seo' ), '<span class="dashicons dashicons-warning" style="font-size:16px;width:16px;height:16px;margin-right:5px;"></span>' . __( '404 Monitor', 'clarity-seo' ), 'manage_options', 'clarity-seo-404', 'clarity_seo_404_callback' );
    add_submenu_page( 'clarity-seo', __( 'Setup Wizard', 'clarity-seo' ), '<span class="dashicons dashicons-lightbulb" style="font-size:16px;width:16px;height:16px;margin-right:5px;"></span>' . __( 'Setup Wizard', 'clarity-seo' ), 'manage_options', 'clarity-seo-wizard', 'clarity_seo_wizard_callback' );

    // Beyond WordPress - highlighted
    add_submenu_page(
        'clarity-seo',
        __( 'Clarity + SiteBirds', 'clarity-seo' ),
        '<span class="dashicons dashicons-migrate" style="font-size:16px;width:16px;height:16px;margin-right:5px;color:#6366F1;"></span><span style="color:#6366F1;font-weight:600;">' . __( 'Clarity + SiteBirds', 'clarity-seo' ) . '</span>',
        'manage_options',
        'clarity-seo-pro',
        'clarity_seo_pro_page'
    );
}
add_action( 'admin_menu', 'clarity_seo_add_admin_menu', 9 );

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
                $title = strtolower(strip_tags($item[0]));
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
                $title = strtolower(strip_tags($item[0]));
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
    $total_posts = wp_count_posts( 'post' )->publish;
    $total_pages = wp_count_posts( 'page' )->publish;

    global $wpdb;
    $table_404   = $wpdb->prefix . 'clarity_seo_404_logs';
    $table_check = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_404 ) );
    $recent_404s = 0;
    if ( $table_check === $table_404 ) {
        $recent_404s = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_404} WHERE last_seen > DATE_SUB(NOW(), INTERVAL 7 DAY)" );
    }

    $pro_url  = CLARITY_SEO_PRO_URL;
    $site_url = CLARITY_SEO_SITE_URL;
    ?>
    <div class="clarity-seo-wrap">
        <div class="clarity-header">
            <div class="clarity-header-content">
                <div class="clarity-logo">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" fill="#7C3AED" opacity="0.1"/><circle cx="20" cy="20" r="12" fill="#7C3AED" opacity="0.3"/><circle cx="20" cy="20" r="7" fill="#7C3AED"/></svg>
                    <h1>Clarity SEO</h1>
                </div>
                <div class="clarity-version">
                    <span class="version-badge">v<?php echo esc_html( CLARITY_SEO_VERSION ); ?> Free</span>
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" class="pluginjoy-link">by <strong>PluginJoy</strong></a>
                </div>
            </div>
        </div>
        <div class="clarity-container">
            <div class="clarity-card clarity-welcome">
                <h2><?php esc_html_e( 'Welcome to Clarity SEO', 'clarity-seo' ); ?></h2>
                <p><?php esc_html_e( 'Lightweight SEO optimization for WordPress. Everything you need, nothing you don\'t.', 'clarity-seo' ); ?></p>
                <div class="clarity-quick-actions">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-settings' ) ); ?>" class="clarity-btn clarity-btn-primary"><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Settings', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-wizard' ) ); ?>" class="clarity-btn clarity-btn-secondary"><span class="dashicons dashicons-lightbulb"></span> <?php esc_html_e( 'Setup Wizard', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-audit' ) ); ?>" class="clarity-btn clarity-btn-secondary"><span class="dashicons dashicons-analytics"></span> <?php esc_html_e( 'SEO Audit', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="clarity-btn clarity-btn-pro"><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Clarity + SiteBirds', 'clarity-seo' ); ?></a>
                </div>
            </div>

            <div class="clarity-stats-grid">
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-posts"><span class="dashicons dashicons-edit"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_posts ); ?></div><div class="stat-label"><?php esc_html_e( 'Posts', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-pages"><span class="dashicons dashicons-admin-page"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_pages ); ?></div><div class="stat-label"><?php esc_html_e( 'Pages', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-404"><span class="dashicons dashicons-warning"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_404s ); ?></div><div class="stat-label"><?php esc_html_e( '404 Errors', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-recent"><span class="dashicons dashicons-clock"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $recent_404s ); ?></div><div class="stat-label"><?php esc_html_e( 'Last 7 Days', 'clarity-seo' ); ?></div></div></div>
            </div>

            <!-- Bulk Generate Tool -->
            <div class="clarity-card" style="margin-bottom:24px;">
                <h3 style="margin:0 0 8px;display:flex;align-items:center;gap:8px;"><span class="dashicons dashicons-admin-tools" style="color:#7C3AED;"></span> <?php esc_html_e( 'Quick Optimize', 'clarity-seo' ); ?></h3>
                <p style="color:#6B7280;margin:0 0 16px;"><?php esc_html_e( 'Auto-generate missing meta titles and descriptions for all published posts and pages.', 'clarity-seo' ); ?></p>
                <button type="button" id="clarity-bulk-generate" class="button button-primary" style="background:#7C3AED;border-color:#7C3AED;">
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
                            result.innerHTML = '✅ ' +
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

            <!-- SiteBirds Teaser -->
            <div class="clarity-card clarity-pro-teaser">
                <div class="pro-teaser-content">
                    <div class="pro-teaser-text">
                        <span class="pro-badge">AI</span>
                        <h3><?php esc_html_e( 'What If SEO Was Handled Automatically?', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'You\'re doing great with Clarity SEO — but imagine a platform where meta tags, schema, sitemaps, accessibility, and AI chatbots are all built in from day one. No plugins, no conflicts, no maintenance.', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="pro-teaser-action">
                        <a href="<?php echo esc_url( CLARITY_SEO_SITEBIRDS_URL ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Discover SiteBirds', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="pro-learn-more"><?php esc_html_e( 'See the comparison →', 'clarity-seo' ); ?></a>
                    </div>
                </div>
            </div>

            <div class="clarity-card clarity-footer">
                <p>
                    <?php printf( esc_html__( 'Made with ❤️ by %s', 'clarity-seo' ), '<a href="' . esc_url( $site_url ) . '" target="_blank"><strong>PluginJoy</strong></a>' ); ?>
                    <span class="separator">•</span>
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank"><?php esc_html_e( 'pluginjoy.com', 'clarity-seo' ); ?></a>
                    <span class="separator">•</span>
                    <a href="https://wordpress.org/support/plugin/clarity-seo/" target="_blank"><?php esc_html_e( 'Support', 'clarity-seo' ); ?></a>
                    <span class="separator">•</span>
                    <a href="https://wordpress.org/plugins/clarity-seo/#reviews" target="_blank"><?php esc_html_e( 'Leave a Review', 'clarity-seo' ); ?></a>
                </p>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Clarity + SiteBirds page — companion scan and activation flow.
 */
function clarity_seo_pro_page() {
    $sitebirds_url = CLARITY_SEO_SITEBIRDS_URL;
    $site_url      = CLARITY_SEO_SITE_URL;
    $wizard_url    = clarity_seo_sitebirds_wizard_url();
    $prefill       = clarity_seo_sitebirds_prefill();
    $scan          = clarity_seo_sitebirds_scan_summary();
    $audit_items   = array();

    if ( function_exists( 'clarity_seo_get_audit_results' ) ) {
        $audit_items = (array) clarity_seo_get_audit_results();
    }

    $quick_wins = array();
    foreach ( $audit_items as $item ) {
        if ( ! empty( $item['status'] ) && 'fail' === $item['status'] ) {
            $quick_wins[] = $item;
        }
    }
    $quick_wins = array_slice( $quick_wins, 0, 4 );
    ?>
    <div class="clarity-sitebirds-page">
        <div class="clarity-sitebirds-shell">
            <section class="clarity-sitebirds-hero">
                <div class="clarity-sitebirds-hero-copy">
                    <span class="clarity-sitebirds-kicker"><?php esc_html_e( 'Clarity keeps your WordPress SEO sharp. SiteBirds adds the next layer.', 'clarity-seo' ); ?></span>
                    <h1><?php esc_html_e( 'Use Clarity for on-page SEO. Use SiteBirds to turn your website into a better lead machine.', 'clarity-seo' ); ?></h1>
                    <p><?php esc_html_e( 'Clarity SEO handles the WordPress essentials you control today. SiteBirds scans your site, captures missed questions, improves actions, and helps more visitors become customers without replacing your current website.', 'clarity-seo' ); ?></p>
                    <div class="clarity-sitebirds-actions">
                        <a href="<?php echo esc_url( $wizard_url ); ?>" target="_blank" rel="noopener" class="clarity-sitebirds-btn clarity-sitebirds-btn-primary"><?php esc_html_e( 'Start SiteBirds scan', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" rel="noopener" class="clarity-sitebirds-btn clarity-sitebirds-btn-secondary"><?php esc_html_e( 'Visit sitebirds.com', 'clarity-seo' ); ?></a>
                    </div>
                    <div class="clarity-sitebirds-meta">
                        <span><?php esc_html_e( 'Current website', 'clarity-seo' ); ?>: <strong><?php echo esc_html( $prefill['site_url'] ); ?></strong></span>
                        <span><?php esc_html_e( 'Theme', 'clarity-seo' ); ?>: <strong><?php echo esc_html( $prefill['theme_name'] ?: 'WordPress' ); ?></strong></span>
                        <span><?php esc_html_e( 'Active plugins', 'clarity-seo' ); ?>: <strong><?php echo esc_html( (string) $scan['plugin_count'] ); ?></strong></span>
                    </div>
                </div>
                <div class="clarity-sitebirds-hero-logo"><?php echo clarity_seo_sitebirds_logo_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            </section>

            <section class="clarity-sitebirds-grid">
                <article class="clarity-sitebirds-card">
                    <div class="clarity-sitebirds-card-head">
                        <h2><?php esc_html_e( 'What Clarity already covers well', 'clarity-seo' ); ?></h2>
                        <span class="clarity-sitebirds-pill"><?php esc_html_e( 'Keep this on', 'clarity-seo' ); ?></span>
                    </div>
                    <ul class="clarity-sitebirds-list">
                        <li><?php esc_html_e( 'Meta titles, descriptions, schema and sitemap for WordPress content', 'clarity-seo' ); ?></li>
                        <li><?php esc_html_e( '404 monitoring, redirects and image SEO improvements', 'clarity-seo' ); ?></li>
                        <li><?php esc_html_e( 'A lightweight SEO workflow inside wp-admin', 'clarity-seo' ); ?></li>
                    </ul>
                </article>

                <article class="clarity-sitebirds-card clarity-sitebirds-card-dark">
                    <div class="clarity-sitebirds-card-head">
                        <h2><?php esc_html_e( 'What SiteBirds adds on top', 'clarity-seo' ); ?></h2>
                        <span class="clarity-sitebirds-pill clarity-sitebirds-pill-dark"><?php esc_html_e( 'Site-wide layer', 'clarity-seo' ); ?></span>
                    </div>
                    <ul class="clarity-sitebirds-list clarity-sitebirds-list-dark">
                        <li><?php esc_html_e( 'Website scan with your current URL already filled in', 'clarity-seo' ); ?></li>
                        <li><?php esc_html_e( 'Visitor question handling, lead capture, quote requests and bookings', 'clarity-seo' ); ?></li>
                        <li><?php esc_html_e( 'A broader website growth layer that complements Clarity instead of replacing it', 'clarity-seo' ); ?></li>
                    </ul>
                </article>
            </section>

            <section class="clarity-sitebirds-grid clarity-sitebirds-grid-tight">
                <article class="clarity-sitebirds-card clarity-sitebirds-card-accent">
                    <div class="clarity-sitebirds-card-head">
                        <h2><?php esc_html_e( 'SiteBirds scan for this website', 'clarity-seo' ); ?></h2>
                        <span class="clarity-sitebirds-score"><?php echo esc_html( (string) $scan['score'] ); ?>/100</span>
                    </div>
                    <div class="clarity-sitebirds-stats">
                        <div><strong><?php echo esc_html( (string) $scan['replaceable_count'] ); ?></strong><span><?php esc_html_e( 'replaceable plugin groups', 'clarity-seo' ); ?></span></div>
                        <div><strong>€<?php echo esc_html( (string) $scan['estimated_saving'] ); ?></strong><span><?php esc_html_e( 'possible monthly tool saving', 'clarity-seo' ); ?></span></div>
                        <div><strong><?php echo esc_html( (string) $scan['content_count'] ); ?></strong><span><?php esc_html_e( 'published pages and posts', 'clarity-seo' ); ?></span></div>
                    </div>
                    <?php if ( ! empty( $scan['matches'] ) ) : ?>
                        <table class="clarity-sitebirds-table">
                            <thead><tr><th><?php esc_html_e( 'Detected area', 'clarity-seo' ); ?></th><th><?php esc_html_e( 'Plugin slug', 'clarity-seo' ); ?></th><th><?php esc_html_e( 'Typical cost', 'clarity-seo' ); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ( $scan['matches'] as $match ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $match['label'] ); ?></td>
                                    <td><code><?php echo esc_html( $match['slug'] ); ?></code></td>
                                    <td>€<?php echo esc_html( (string) $match['saving'] ); ?>/mo</td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p class="clarity-sitebirds-note"><?php esc_html_e( 'No overlapping plugin groups detected on this site yet. That usually means SiteBirds would act as a net-new growth layer rather than replacing existing tools.', 'clarity-seo' ); ?></p>
                    <?php endif; ?>
                    <div class="clarity-sitebirds-card-footer">
                        <a href="<?php echo esc_url( $wizard_url ); ?>" target="_blank" rel="noopener" class="clarity-sitebirds-btn clarity-sitebirds-btn-primary"><?php esc_html_e( 'Open SiteBirds wizard', 'clarity-seo' ); ?></a>
                    </div>
                </article>

                <article class="clarity-sitebirds-card">
                    <div class="clarity-sitebirds-card-head">
                        <h2><?php esc_html_e( 'Quick wins from Clarity right now', 'clarity-seo' ); ?></h2>
                        <span class="clarity-sitebirds-pill"><?php esc_html_e( 'Actionable today', 'clarity-seo' ); ?></span>
                    </div>
                    <?php if ( ! empty( $quick_wins ) ) : ?>
                        <ul class="clarity-sitebirds-list">
                            <?php foreach ( $quick_wins as $item ) : ?>
                                <li><?php echo esc_html( wp_strip_all_tags( $item['label'] ?? '' ) ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p class="clarity-sitebirds-note"><?php esc_html_e( 'Your Clarity setup looks healthy. Use SiteBirds to add the next layer of lead capture and website assistance.', 'clarity-seo' ); ?></p>
                    <?php endif; ?>
                    <div class="clarity-sitebirds-card-footer">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-audit' ) ); ?>" class="clarity-sitebirds-btn clarity-sitebirds-btn-ghost"><?php esc_html_e( 'Open SEO audit', 'clarity-seo' ); ?></a>
                    </div>
                </article>
            </section>

            <section class="clarity-sitebirds-card">
                <div class="clarity-sitebirds-card-head">
                    <h2><?php esc_html_e( 'How the handoff works', 'clarity-seo' ); ?></h2>
                    <span class="clarity-sitebirds-pill"><?php esc_html_e( 'Simple flow', 'clarity-seo' ); ?></span>
                </div>
                <div class="clarity-sitebirds-steps">
                    <div><strong>1.</strong><span><?php esc_html_e( 'Clarity keeps your WordPress SEO foundation in shape.', 'clarity-seo' ); ?></span></div>
                    <div><strong>2.</strong><span><?php esc_html_e( 'SiteBirds opens with your current site URL already prepared.', 'clarity-seo' ); ?></span></div>
                    <div><strong>3.</strong><span><?php esc_html_e( 'You scan what your website is missing and decide if you want the extra growth layer.', 'clarity-seo' ); ?></span></div>
                </div>
                <div class="clarity-sitebirds-card-footer">
                    <a href="<?php echo esc_url( $wizard_url ); ?>" target="_blank" rel="noopener" class="clarity-sitebirds-btn clarity-sitebirds-btn-primary"><?php esc_html_e( 'Start with the scan', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" rel="noopener" class="clarity-sitebirds-btn clarity-sitebirds-btn-secondary"><?php esc_html_e( 'Learn more at sitebirds.com', 'clarity-seo' ); ?></a>
                </div>
            </section>

            <footer class="clarity-sitebirds-footer">
                <span><?php printf( esc_html__( 'Clarity SEO by %s', 'clarity-seo' ), 'PluginJoy' ); ?></span>
                <span>•</span>
                <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" rel="noopener">pluginjoy.com</a>
                <span>•</span>
                <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" rel="noopener">sitebirds.com</a>
            </footer>
        </div>
    </div>
    <?php
}
