<?php
/**
 * Admin Menu & Dashboard
 * Premium admin interface with Pro features page
 *
 * @package Clarity_SEO
 * @since 2.3.0
 * @updated 2.4.0 - Added Pro page, Pro teasers, pluginjoy.com references
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CLARITY_SEO_PRO_URL', 'https://sitebirds.com/from-wordpress/' );
define( 'CLARITY_SEO_SITE_URL', 'https://pluginjoy.com' );
define( 'CLARITY_SEO_SITEBIRDS_URL', 'https://sitebirds.com/from-wordpress/' );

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
        __( 'Beyond WordPress', 'clarity-seo' ),
        '<span class="dashicons dashicons-migrate" style="font-size:16px;width:16px;height:16px;margin-right:5px;color:#F59E0B;"></span><span style="color:#F59E0B;font-weight:600;">' . __( 'Beyond WordPress', 'clarity-seo' ) . '</span>',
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
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="clarity-btn clarity-btn-pro"><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Beyond WordPress', 'clarity-seo' ); ?></a>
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
 * Beyond WordPress page — SiteBirds comparison & funnel
 */
function clarity_seo_pro_page() {
    $sitebirds_url = CLARITY_SEO_SITEBIRDS_URL;
    $site_url      = CLARITY_SEO_SITE_URL;

    // Pull live audit data for personalized comparison
    $total_404s  = clarity_seo_get_404_count();
    $total_posts = wp_count_posts( 'post' )->publish + wp_count_posts( 'page' )->publish;

    // Count posts missing meta data
    $recent = get_posts( array( 'numberposts' => 20, 'post_status' => 'publish' ) );
    $missing_meta  = 0;
    $missing_alt   = 0;
    $low_readability = 0;
    foreach ( $recent as $p ) {
        if ( ! get_post_meta( $p->ID, '_clarity_seo_meta_title', true ) ) {
            $missing_meta++;
        }
        if ( preg_match_all( '/<img [^>]*>/i', $p->post_content, $imgs ) ) {
            foreach ( $imgs[0] as $img ) {
                if ( strpos( $img, 'alt=' ) === false || preg_match( '/alt=[\'"]\s*[\'"]/', $img ) ) {
                    $missing_alt++;
                    break;
                }
            }
        }
    }
    $seo_health = max( 0, 100 - ( $missing_meta * 3 ) - ( $total_404s > 0 ? 15 : 0 ) - ( $missing_alt * 5 ) );
    ?>
    <div class="clarity-seo-wrap">
        <div class="clarity-header">
            <div class="clarity-header-content">
                <div class="clarity-logo">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" fill="#7C3AED" opacity="0.1"/><circle cx="20" cy="20" r="12" fill="#7C3AED" opacity="0.3"/><circle cx="20" cy="20" r="7" fill="#7C3AED"/></svg>
                    <h1><?php esc_html_e( 'Beyond WordPress', 'clarity-seo' ); ?></h1>
                </div>
                <div class="clarity-version">
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" class="pluginjoy-link">by <strong>PluginJoy</strong></a>
                </div>
            </div>
        </div>
        <div class="clarity-container">

            <!-- Personalized Intro -->
            <div class="clarity-card clarity-pro-hero" style="text-align:center;">
                <h2><?php esc_html_e( 'You\'re doing a great job with SEO.', 'clarity-seo' ); ?><br><?php esc_html_e( 'But what if it was all automatic?', 'clarity-seo' ); ?></h2>
                <p style="max-width:700px;margin:16px auto 28px;">
                    <?php esc_html_e( 'You manage', 'clarity-seo' ); ?> <strong><?php echo esc_html( $total_posts ); ?></strong> <?php esc_html_e( 'pages, configure meta tags, maintain schema markup, handle redirects, and monitor 404 errors — all manually.', 'clarity-seo' ); ?>
                    <br><br>
                    <?php esc_html_e( 'SiteBirds is an AI platform where all of this is built in from the start. No plugins to install, no conflicts to debug, no maintenance. Just a site that\'s optimized by default.', 'clarity-seo' ); ?>
                </p>

                <?php if ( $seo_health < 80 ) : ?>
                <div style="background:#FEF3C7;border:2px solid #F59E0B;border-radius:12px;padding:20px;max-width:500px;margin:0 auto 28px;text-align:left;">
                    <strong style="color:#92400E;"><?php esc_html_e( '📊 Your current SEO health:', 'clarity-seo' ); ?> <?php echo esc_html( $seo_health ); ?>/100</strong>
                    <ul style="margin:12px 0 0;padding-left:20px;color:#78350F;">
                        <?php if ( $missing_meta > 0 ) : ?>
                            <li><?php printf( esc_html__( '%d pages missing custom meta titles', 'clarity-seo' ), $missing_meta ); ?></li>
                        <?php endif; ?>
                        <?php if ( $total_404s > 0 ) : ?>
                            <li><?php printf( esc_html__( '%d unresolved 404 errors', 'clarity-seo' ), $total_404s ); ?></li>
                        <?php endif; ?>
                        <?php if ( $missing_alt > 0 ) : ?>
                            <li><?php printf( esc_html__( '%d pages with missing alt tags', 'clarity-seo' ), $missing_alt ); ?></li>
                        <?php endif; ?>
                    </ul>
                    <p style="margin:12px 0 0;font-size:13px;color:#92400E;"><em><?php esc_html_e( 'On SiteBirds, new sites score 95+ on all these checks automatically.', 'clarity-seo' ); ?></em></p>
                </div>
                <?php endif; ?>

                <div class="pro-hero-actions">
                    <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade clarity-btn-lg"><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Try SiteBirds Free', 'clarity-seo' ); ?></a>
                </div>
            </div>

            <!-- Side by Side Comparison -->
            <div class="clarity-card">
                <h3 style="text-align:center;font-size:22px;margin-bottom:24px;"><?php esc_html_e( 'WordPress + Plugins vs. SiteBirds AI Platform', 'clarity-seo' ); ?></h3>
                <table class="clarity-pro-table">
                    <thead>
                        <tr>
                            <th class="feature-col"><?php esc_html_e( 'Task', 'clarity-seo' ); ?></th>
                            <th class="plan-col plan-free"><?php esc_html_e( 'WordPress', 'clarity-seo' ); ?></th>
                            <th class="plan-col plan-pro"><?php esc_html_e( 'SiteBirds', 'clarity-seo' ); ?> ✨</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🎯 SEO & Meta Tags', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Meta titles & descriptions', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Manual per page', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'AI-generated automatically', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Open Graph & social tags', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Plugin required', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Built in', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Schema.org markup', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Plugin + config', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Automatic per page type', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'XML sitemap', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Plugin required', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Always up to date', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Canonical URLs', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Plugin required', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Built in', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Image alt text optimization', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Manual / filename-based', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'AI-generated per image', 'clarity-seo' ); ?></td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🤖 AI Features', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'AI chatbot for visitors', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check"><?php esc_html_e( 'Trained on your business', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'AI content suggestions', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'AI lead capture', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check"><?php esc_html_e( 'Smart lead forms in chat', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Multilingual AI support', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Translation plugin needed', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( '7 languages built in', 'clarity-seo' ); ?></td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '⚙️ Technical & Maintenance', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Hosting', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Separate hosting plan', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Included', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'SSL certificate', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Manual setup', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Automatic', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Updates & security', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'WP + plugin updates', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Fully managed', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Plugin conflicts', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Common problem', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'No plugins needed', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Page speed', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Depends on setup', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Optimized by default', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Accessibility (WCAG)', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Theme-dependent', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Built in', 'clarity-seo' ); ?></td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '💰 Cost & Time', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Setup time', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Hours to days', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( '~5 minutes', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Ongoing maintenance', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Weekly', 'clarity-seo' ); ?></td><td class="check"><?php esc_html_e( 'Zero', 'clarity-seo' ); ?></td></tr>
                        <tr>
                            <td><?php esc_html_e( 'Monthly cost', 'clarity-seo' ); ?><br><small><?php esc_html_e( 'Hosting + domain + SEO plugin', 'clarity-seo' ); ?></small></td>
                            <td class="check"><?php esc_html_e( '€15–50+/mo', 'clarity-seo' ); ?></td>
                            <td class="check"><strong><?php esc_html_e( 'From €9.95/mo', 'clarity-seo' ); ?></strong><br><small><?php esc_html_e( 'Everything included', 'clarity-seo' ); ?></small></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Migration CTA -->
            <div class="clarity-card" style="text-align:center;padding:48px;">
                <h3 style="font-size:24px;margin-bottom:12px;"><?php esc_html_e( 'Already have a website? Migrate in minutes.', 'clarity-seo' ); ?></h3>
                <p style="color:#6B7280;max-width:600px;margin:0 auto 28px;">
                    <?php esc_html_e( 'SiteBirds can clone your existing WordPress site — design, content, and branding — and rebuild it on our AI platform. Enter your URL, and see the result in under 5 minutes.', 'clarity-seo' ); ?>
                </p>
                <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
                    <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade clarity-btn-lg"><span class="dashicons dashicons-migrate"></span> <?php esc_html_e( 'Try SiteBirds Free', 'clarity-seo' ); ?></a>
                </div>
                <p style="margin-top:16px;font-size:13px;color:#9CA3AF;"><?php esc_html_e( 'No credit card required. Free plan available.', 'clarity-seo' ); ?></p>
            </div>

            <!-- Keep WordPress note -->
            <div class="clarity-card" style="background:#F9FAFB;border:2px dashed #D1D5DB;">
                <p style="text-align:center;margin:0;color:#6B7280;">
                    <?php esc_html_e( '💡 Not ready to switch? No worries — Clarity SEO is and will remain 100% free. We\'ll keep improving it for you.', 'clarity-seo' ); ?>
                    <br>
                    <a href="https://wordpress.org/plugins/clarity-seo/#reviews" target="_blank" style="color:#7C3AED;"><?php esc_html_e( 'Leave us a ⭐ review on WordPress.org', 'clarity-seo' ); ?></a>
                </p>
            </div>

            <div class="clarity-card clarity-footer">
                <p>
                    <?php printf( esc_html__( 'Clarity SEO by %s', 'clarity-seo' ), '<a href="' . esc_url( $site_url ) . '" target="_blank"><strong>PluginJoy</strong></a>' ); ?>
                    <span class="separator">•</span>
                    <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank"><?php esc_html_e( 'sitebirds.com', 'clarity-seo' ); ?></a>
                    <span class="separator">•</span>
                    <a href="https://wordpress.org/support/plugin/clarity-seo/" target="_blank"><?php esc_html_e( 'Support', 'clarity-seo' ); ?></a>
                </p>
            </div>
        </div>
    </div>
    <?php
}
