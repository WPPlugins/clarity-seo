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

define( 'CLARITY_SEO_PRO_URL', 'https://sitebirds.com' );
define( 'CLARITY_SEO_SITE_URL', 'https://pluginjoy.com' );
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

/**
 * Beyond WordPress page — SiteBirds comparison & funnel
 */
function clarity_seo_pro_page() {
    $sitebirds_url = CLARITY_SEO_SITEBIRDS_URL;
    $site_url      = CLARITY_SEO_SITE_URL;

    // Pull live audit data
    $total_404s  = clarity_seo_get_404_count();
    $total_posts = wp_count_posts( 'post' )->publish + wp_count_posts( 'page' )->publish;

    $recent = get_posts( array( 'numberposts' => 20, 'post_status' => 'publish' ) );
    $missing_meta = 0;
    $missing_alt  = 0;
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
    $seo_issues = $missing_meta + $missing_alt + ( $total_404s > 0 ? 1 : 0 );
    ?>
    <style>
        .sb-page { margin:20px 0 0 -20px; background:linear-gradient(180deg,#F8FAFC 0%,#EEF2FF 100%); min-height:100vh; font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; }
        .sb-wrap { max-width:960px; margin:0 auto; padding:40px; }
        .sb-hero { text-align:center; padding:48px 40px; background:white; border-radius:20px; box-shadow:0 1px 3px rgba(0,0,0,0.08); margin-bottom:28px; position:relative; overflow:hidden; }
        .sb-hero::before { content:''; position:absolute; top:0; left:0; right:0; height:4px; background:linear-gradient(90deg,#7C3AED,#3B82F6,#06B6D4); }
        .sb-logo { display:inline-block; margin-bottom:20px; }
        .sb-hero h2 { font-size:28px; font-weight:700; color:#111827; margin:0 0 16px; line-height:1.3; }
        .sb-hero h2 span { color:#7C3AED; }
        .sb-hero .sb-subtitle { font-size:16px; color:#6B7280; max-width:600px; margin:0 auto 32px; line-height:1.7; }
        .sb-cta { display:inline-flex; align-items:center; gap:10px; background:linear-gradient(135deg,#7C3AED 0%,#6D28D9 100%); color:white; font-weight:600; padding:16px 36px; border-radius:12px; font-size:16px; text-decoration:none; transition:all 0.2s; border:none; cursor:pointer; }
        .sb-cta:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(124,58,237,0.35); color:white; }
        .sb-cta-secondary { background:linear-gradient(135deg,#F59E0B 0%,#D97706 100%); }
        .sb-cta-secondary:hover { box-shadow:0 8px 24px rgba(245,158,11,0.35); }
        .sb-stats { display:flex; gap:16px; justify-content:center; margin:28px 0 0; flex-wrap:wrap; }
        .sb-stat { background:#F9FAFB; border:1px solid #E5E7EB; border-radius:10px; padding:14px 22px; text-align:center; min-width:120px; }
        .sb-stat-val { font-size:22px; font-weight:700; color:#111827; }
        .sb-stat-lbl { font-size:12px; color:#6B7280; margin-top:2px; }
        .sb-stat-warn .sb-stat-val { color:#D97706; }
        .sb-card { background:white; border-radius:16px; padding:40px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06); border:1px solid #E5E7EB; }
        .sb-card h3 { font-size:20px; font-weight:700; color:#111827; margin:0 0 24px; text-align:center; }
        .sb-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
        .sb-col { padding:28px; border-radius:14px; }
        .sb-col-wp { background:#FEF3C7; border:2px solid #FDE68A; }
        .sb-col-sb { background:#EDE9FE; border:2px solid #C4B5FD; }
        .sb-col h4 { font-size:15px; font-weight:700; margin:0 0 16px; display:flex; align-items:center; gap:8px; }
        .sb-col-wp h4 { color:#92400E; }
        .sb-col-sb h4 { color:#5B21B6; }
        .sb-col ul { list-style:none; padding:0; margin:0; }
        .sb-col li { padding:6px 0; font-size:14px; color:#374151; display:flex; align-items:flex-start; gap:8px; line-height:1.5; }
        .sb-col-wp li::before { content:'⚙️'; flex-shrink:0; }
        .sb-col-sb li::before { content:'✨'; flex-shrink:0; }
        .sb-migrate { text-align:center; padding:48px; background:linear-gradient(135deg,#EDE9FE 0%,#E0E7FF 100%); border:2px solid #C4B5FD; }
        .sb-migrate h3 { color:#5B21B6; }
        .sb-footer { text-align:center; padding:20px; color:#9CA3AF; font-size:13px; }
        .sb-footer a { color:#7C3AED; text-decoration:none; }
        .sb-keepwp { text-align:center; background:#F9FAFB; border:2px dashed #D1D5DB; padding:24px; }
        .sb-keepwp p { margin:0; color:#6B7280; font-size:14px; line-height:1.6; }
        @media (max-width:768px) { .sb-grid{grid-template-columns:1fr;} .sb-wrap{padding:20px;} .sb-hero{padding:32px 24px;} }
    </style>

    <div class="sb-page">
        <div class="sb-wrap">

            <!-- Hero with SiteBirds wings logo -->
            <div class="sb-hero">
                <div class="sb-logo">
                    <svg width="64" height="48" viewBox="0 0 64 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M32 8C28 8 20 12 14 20C10 25.5 6 28 2 30C6 30.5 12 29 18 26C14 32 12 38 12 42C16 38 22 33 28 30C28 34 29 38 30 42C31 38 32 34 32 30C32 34 33 38 34 42C35 38 36 34 36 30C42 33 48 38 52 42C52 38 50 32 46 26C52 29 58 30.5 62 30C58 28 54 25.5 50 20C44 12 36 8 32 8Z" fill="#7C3AED" opacity="0.15"/>
                        <path d="M32 12C29 12 22 15.5 17 22C14 26 10.5 28.5 7 30C10.5 30 15 28.5 20 26C17 31 15.5 36 15.5 39.5C19 36 24 32 29 29.5C29 33 29.5 36 30.5 39.5C31.5 36 32 33 32 29.5C32 33 32.5 36 33.5 39.5C34.5 36 35 33 35 29.5C40 32 45 36 48.5 39.5C48.5 36 47 31 44 26C49 28.5 53.5 30 57 30C53.5 28.5 50 26 47 22C42 15.5 35 12 32 12Z" fill="#7C3AED" opacity="0.4"/>
                        <path d="M32 16C30 16 25 18.5 21 23.5C19 26 16.5 28 13 29C16 28.8 19.5 27.5 23 25.5C21 29 19.5 33 19.5 36C22.5 33.5 26.5 30.5 30 29C30 32 30.5 34.5 31 37C31.5 34.5 32 32 32 29C32 32 32.5 34.5 33 37C33.5 34.5 34 32 34 29C37.5 30.5 41.5 33.5 44.5 36C44.5 33 43 29 41 25.5C44.5 27.5 48 28.8 51 29C47.5 28 45 26 43 23.5C39 18.5 34 16 32 16Z" fill="#7C3AED"/>
                    </svg>
                </div>
                <h2><?php esc_html_e( 'What if your SEO was', 'clarity-seo' ); ?> <span><?php esc_html_e( 'fully automatic', 'clarity-seo' ); ?></span>?</h2>
                <p class="sb-subtitle">
                    <?php esc_html_e( 'SiteBirds is an AI-powered platform where meta tags, schema, sitemaps, accessibility, and even an AI chatbot are built in from day one. No plugins, no conflicts, no maintenance.', 'clarity-seo' ); ?>
                </p>
                <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" class="sb-cta">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M10 4L8.59 5.41L12.17 9H2V11H12.17L8.59 14.59L10 16L16 10L10 4Z" fill="white"/></svg>
                    <?php esc_html_e( 'Try SiteBirds Free', 'clarity-seo' ); ?>
                </a>
                <p style="margin-top:12px;font-size:13px;color:#9CA3AF;"><?php esc_html_e( 'No credit card required', 'clarity-seo' ); ?></p>

                <?php if ( $seo_issues > 0 ) : ?>
                <div class="sb-stats">
                    <div class="sb-stat"><div class="sb-stat-val"><?php echo esc_html( $total_posts ); ?></div><div class="sb-stat-lbl"><?php esc_html_e( 'pages managed', 'clarity-seo' ); ?></div></div>
                    <?php if ( $missing_meta > 0 ) : ?>
                    <div class="sb-stat sb-stat-warn"><div class="sb-stat-val"><?php echo esc_html( $missing_meta ); ?></div><div class="sb-stat-lbl"><?php esc_html_e( 'missing meta titles', 'clarity-seo' ); ?></div></div>
                    <?php endif; ?>
                    <?php if ( $total_404s > 0 ) : ?>
                    <div class="sb-stat sb-stat-warn"><div class="sb-stat-val"><?php echo esc_html( $total_404s ); ?></div><div class="sb-stat-lbl"><?php esc_html_e( '404 errors', 'clarity-seo' ); ?></div></div>
                    <?php endif; ?>
                    <?php if ( $missing_alt > 0 ) : ?>
                    <div class="sb-stat sb-stat-warn"><div class="sb-stat-val"><?php echo esc_html( $missing_alt ); ?></div><div class="sb-stat-lbl"><?php esc_html_e( 'missing alt tags', 'clarity-seo' ); ?></div></div>
                    <?php endif; ?>
                </div>
                <p style="margin-top:14px;font-size:13px;color:#7C3AED;font-weight:500;"><em><?php esc_html_e( 'On SiteBirds, new sites score 95+ on all SEO checks — automatically.', 'clarity-seo' ); ?></em></p>
                <?php endif; ?>
            </div>

            <!-- Side by Side -->
            <div class="sb-card">
                <h3><?php esc_html_e( 'WordPress + Plugins vs. SiteBirds', 'clarity-seo' ); ?></h3>
                <div class="sb-grid">
                    <div class="sb-col sb-col-wp">
                        <h4>🔧 WordPress</h4>
                        <ul>
                            <li><?php esc_html_e( 'Install & configure SEO plugin', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Write meta titles per page', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Set up schema manually', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Manage hosting & SSL', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Update WP, theme & plugins', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Fix plugin conflicts', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'No AI chatbot', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( '€15–50+/mo for hosting + tools', 'clarity-seo' ); ?></li>
                        </ul>
                    </div>
                    <div class="sb-col sb-col-sb">
                        <h4><svg width="18" height="14" viewBox="0 0 64 48" fill="none"><path d="M32 16C30 16 25 18.5 21 23.5C19 26 16.5 28 13 29C16 28.8 19.5 27.5 23 25.5C21 29 19.5 33 19.5 36C22.5 33.5 26.5 30.5 30 29C30 32 30.5 34.5 31 37C31.5 34.5 32 32 32 29C32 32 32.5 34.5 33 37C33.5 34.5 34 32 34 29C37.5 30.5 41.5 33.5 44.5 36C44.5 33 43 29 41 25.5C44.5 27.5 48 28.8 51 29C47.5 28 45 26 43 23.5C39 18.5 34 16 32 16Z" fill="#5B21B6"/></svg> SiteBirds</h4>
                        <ul>
                            <li><?php esc_html_e( 'SEO built in — zero config', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'AI generates meta tags', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Schema automatic per page type', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Hosting & SSL included', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'Fully managed — zero updates', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'No plugins — no conflicts', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'AI chatbot trained on your business', 'clarity-seo' ); ?></li>
                            <li><?php esc_html_e( 'From €9.95/mo — everything included', 'clarity-seo' ); ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Migration CTA -->
            <div class="sb-card sb-migrate">
                <h3><?php esc_html_e( 'Already have a website? Migrate in 5 minutes.', 'clarity-seo' ); ?></h3>
                <p style="color:#5B21B6;max-width:550px;margin:0 auto 24px;line-height:1.6;">
                    <?php esc_html_e( 'SiteBirds clones your existing site — design, content, branding — and rebuilds it on our AI platform. Just enter your URL.', 'clarity-seo' ); ?>
                </p>
                <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank" class="sb-cta sb-cta-secondary">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M10 4L8.59 5.41L12.17 9H2V11H12.17L8.59 14.59L10 16L16 10L10 4Z" fill="white"/></svg>
                    <?php esc_html_e( 'Try SiteBirds Free', 'clarity-seo' ); ?>
                </a>
            </div>

            <!-- Keep WP note -->
            <div class="sb-card sb-keepwp">
                <p>
                    <?php esc_html_e( '💡 Not ready to switch? No worries — Clarity SEO is free forever.', 'clarity-seo' ); ?>
                    <br>
                    <a href="https://wordpress.org/plugins/clarity-seo/#reviews" target="_blank"><?php esc_html_e( 'Leave us a ⭐ review on WordPress.org', 'clarity-seo' ); ?></a>
                </p>
            </div>

            <div class="sb-footer">
                <?php printf( esc_html__( 'Clarity SEO by %s', 'clarity-seo' ), '<a href="' . esc_url( $site_url ) . '" target="_blank"><strong>PluginJoy</strong></a>' ); ?>
                &nbsp;•&nbsp;
                <a href="<?php echo esc_url( $sitebirds_url ); ?>" target="_blank">sitebirds.com</a>
                &nbsp;•&nbsp;
                <a href="https://wordpress.org/support/plugin/clarity-seo/" target="_blank"><?php esc_html_e( 'Support', 'clarity-seo' ); ?></a>
            </div>
        </div>
    </div>
    <?php
}
