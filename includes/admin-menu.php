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

define( 'CLARITY_SEO_PRO_URL', 'https://pluginjoy.com/product/clarity-seo/' );
define( 'CLARITY_SEO_SITE_URL', 'https://pluginjoy.com' );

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

    // Go Pro - highlighted
    add_submenu_page(
        'clarity-seo',
        __( 'Go Pro', 'clarity-seo' ),
        '<span class="dashicons dashicons-star-filled" style="font-size:16px;width:16px;height:16px;margin-right:5px;color:#F59E0B;"></span><span style="color:#F59E0B;font-weight:600;">' . __( 'Go Pro', 'clarity-seo' ) . '</span>',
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
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="clarity-btn clarity-btn-pro"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Go Pro', 'clarity-seo' ); ?></a>
                </div>
            </div>

            <div class="clarity-stats-grid">
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-posts"><span class="dashicons dashicons-edit"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_posts ); ?></div><div class="stat-label"><?php esc_html_e( 'Posts', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-pages"><span class="dashicons dashicons-admin-page"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_pages ); ?></div><div class="stat-label"><?php esc_html_e( 'Pages', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-404"><span class="dashicons dashicons-warning"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $total_404s ); ?></div><div class="stat-label"><?php esc_html_e( '404 Errors', 'clarity-seo' ); ?></div></div></div>
                <div class="clarity-stat-card"><div class="stat-icon stat-icon-recent"><span class="dashicons dashicons-clock"></span></div><div class="stat-content"><div class="stat-value"><?php echo esc_html( $recent_404s ); ?></div><div class="stat-label"><?php esc_html_e( 'Last 7 Days', 'clarity-seo' ); ?></div></div></div>
            </div>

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

            <!-- Pro Teaser -->
            <div class="clarity-card clarity-pro-teaser">
                <div class="pro-teaser-content">
                    <div class="pro-teaser-text">
                        <span class="pro-badge">PRO</span>
                        <h3><?php esc_html_e( 'Unlock the Full Power of Clarity SEO', 'clarity-seo' ); ?></h3>
                        <p><?php esc_html_e( 'Get AI-powered meta descriptions, advanced schema types, automatic internal linking, competitor analysis, and priority support.', 'clarity-seo' ); ?></p>
                    </div>
                    <div class="pro-teaser-action">
                        <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Upgrade to Pro', 'clarity-seo' ); ?></a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-pro' ) ); ?>" class="pro-learn-more"><?php esc_html_e( 'See all Pro features →', 'clarity-seo' ); ?></a>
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
 * Pro Features page with comparison table and pricing
 */
function clarity_seo_pro_page() {
    $pro_url  = CLARITY_SEO_PRO_URL;
    $site_url = CLARITY_SEO_SITE_URL;
    ?>
    <div class="clarity-seo-wrap">
        <div class="clarity-header">
            <div class="clarity-header-content">
                <div class="clarity-logo">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" fill="#7C3AED" opacity="0.1"/><circle cx="20" cy="20" r="12" fill="#7C3AED" opacity="0.3"/><circle cx="20" cy="20" r="7" fill="#7C3AED"/></svg>
                    <h1>Clarity SEO <span class="pro-badge-header">PRO</span></h1>
                </div>
                <div class="clarity-version">
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank" class="pluginjoy-link">by <strong>PluginJoy</strong></a>
                </div>
            </div>
        </div>
        <div class="clarity-container">
            <!-- Hero -->
            <div class="clarity-card clarity-pro-hero">
                <h2><?php esc_html_e( 'Take Your SEO to the Next Level', 'clarity-seo' ); ?></h2>
                <p><?php esc_html_e( 'Clarity SEO Pro adds powerful advanced features on top of the free plugin you love. AI-powered optimization, advanced schema, automatic linking, and much more — all built with the same lightweight philosophy.', 'clarity-seo' ); ?></p>
                <div class="pro-hero-actions">
                    <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade clarity-btn-lg"><span class="dashicons dashicons-star-filled"></span> <?php esc_html_e( 'Get Clarity SEO Pro', 'clarity-seo' ); ?></a>
                    <span class="pro-hero-price"><?php esc_html_e( 'Starting at $49/year', 'clarity-seo' ); ?></span>
                </div>
            </div>

            <!-- Feature Comparison Table -->
            <div class="clarity-card">
                <h3 style="text-align:center;font-size:22px;margin-bottom:24px;"><?php esc_html_e( 'Free vs Pro — Feature Comparison', 'clarity-seo' ); ?></h3>
                <table class="clarity-pro-table">
                    <thead>
                        <tr>
                            <th class="feature-col"><?php esc_html_e( 'Feature', 'clarity-seo' ); ?></th>
                            <th class="plan-col plan-free"><?php esc_html_e( 'Free', 'clarity-seo' ); ?></th>
                            <th class="plan-col plan-pro"><?php esc_html_e( 'Pro', 'clarity-seo' ); ?> ⭐</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🎯 SEO Basics', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Meta Title & Description', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Open Graph & Twitter Cards', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Canonical URLs', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Noindex / Nofollow per Post', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Focus Keywords & Density', 'clarity-seo' ); ?></td><td class="check">1 keyword</td><td class="check">Unlimited</td></tr>
                        <tr><td><?php esc_html_e( 'Readability Analysis', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🤖 AI-Powered Features', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'AI Meta Description Generator', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'AI Content Optimization Tips', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'AI Image Alt Text Generation', 'clarity-seo' ); ?></td><td class="check">Filename-based</td><td class="check">AI-powered</td></tr>
                        <tr><td><?php esc_html_e( 'AI Keyword Suggestions', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '📋 Schema Markup', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Basic Schema Types', 'clarity-seo' ); ?></td><td class="check">✅ (8 types)</td><td class="check">✅ (8 types)</td></tr>
                        <tr><td><?php esc_html_e( 'Advanced Schema Types', 'clarity-seo' ); ?><br><small>Recipe, Event, Course, HowTo, JobPosting, SoftwareApp</small></td><td class="check">—</td><td class="check">✅ (20+ types)</td></tr>
                        <tr><td><?php esc_html_e( 'WooCommerce Product Schema', 'clarity-seo' ); ?><br><small>Price, availability, reviews, offers</small></td><td class="check">Basic</td><td class="check">Advanced</td></tr>
                        <tr><td><?php esc_html_e( 'Schema Validation & Testing', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '⚙️ Technical SEO', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'XML Sitemap', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( '301 Redirect Manager', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Redirect Import / Export (CSV)', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( '404 Monitor', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Auto 404 → Redirect Suggestions', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Robots.txt Editor', 'clarity-seo' ); ?></td><td class="check">Auto</td><td class="check">Full editor</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '✍️ Content Optimization', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Internal Linking Suggestions', 'clarity-seo' ); ?></td><td class="check">Basic</td><td class="check">AI-powered</td></tr>
                        <tr><td><?php esc_html_e( 'Automatic Internal Link Insertion', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Content Decay Detection', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Orphan Content Finder', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Cornerstone Content Manager', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '📊 Analytics & Tracking', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Google Search Console', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Keyword Position Tracking', 'clarity-seo' ); ?></td><td class="check">Basic</td><td class="check">Advanced + Charts</td></tr>
                        <tr><td><?php esc_html_e( 'Competitor Keyword Analysis', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'SEO Performance Dashboard', 'clarity-seo' ); ?><br><small>Traffic, impressions, CTR charts</small></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Google Analytics Integration', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Email Reports', 'clarity-seo' ); ?></td><td class="check">Weekly only</td><td class="check">Custom schedule</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🏪 Local SEO & WooCommerce', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Local Business Schema', 'clarity-seo' ); ?></td><td class="check">Single location</td><td class="check">Multi-location</td></tr>
                        <tr><td><?php esc_html_e( 'Google Business Profile Sync', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'WooCommerce SEO Suite', 'clarity-seo' ); ?></td><td class="check">Basic</td><td class="check">Full suite</td></tr>

                        <tr class="section-header"><td colspan="3"><?php esc_html_e( '🛡️ Support & Extras', 'clarity-seo' ); ?></td></tr>
                        <tr><td><?php esc_html_e( 'Support', 'clarity-seo' ); ?></td><td class="check">Community</td><td class="check">Priority email</td></tr>
                        <tr><td><?php esc_html_e( 'Updates', 'clarity-seo' ); ?></td><td class="check">✅</td><td class="check">Early access</td></tr>
                        <tr><td><?php esc_html_e( 'White-Label Mode', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                        <tr><td><?php esc_html_e( 'Multisite Support', 'clarity-seo' ); ?></td><td class="check">—</td><td class="check">✅</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pricing Cards -->
            <div class="clarity-card clarity-pro-cta">
                <h3 style="text-align:center;font-size:22px;margin-bottom:8px;"><?php esc_html_e( 'Ready to Go Pro?', 'clarity-seo' ); ?></h3>
                <p style="text-align:center;color:#6B7280;margin-bottom:32px;"><?php esc_html_e( 'Join thousands of WordPress sites powered by Clarity SEO Pro. 30-day money-back guarantee.', 'clarity-seo' ); ?></p>

                <div class="pro-pricing-cards">
                    <div class="pro-pricing-card">
                        <div class="pricing-header"><?php esc_html_e( 'Single Site', 'clarity-seo' ); ?></div>
                        <div class="pricing-price">€39<span>/year</span></div>
                        <ul class="pricing-features">
                            <li>✅ <?php esc_html_e( 'All Pro features', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( '1 site license', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( '1 year of updates', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( 'Priority email support', 'clarity-seo' ); ?></li>
                        </ul>
                        <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><?php esc_html_e( 'Get Single Site', 'clarity-seo' ); ?></a>
                    </div>
                    <div class="pro-pricing-card pro-pricing-featured">
                        <div class="pricing-popular"><?php esc_html_e( 'Most Popular', 'clarity-seo' ); ?></div>
                        <div class="pricing-header"><?php esc_html_e( '5 Sites', 'clarity-seo' ); ?></div>
                        <div class="pricing-price">$99<span>/year</span></div>
                        <ul class="pricing-features">
                            <li>✅ <?php esc_html_e( 'All Pro features', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( '5 site licenses', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( '1 year of updates', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( 'Priority email support', 'clarity-seo' ); ?></li>
                            <li>⭐ <strong><?php esc_html_e( 'White-label mode', 'clarity-seo' ); ?></strong></li>
                        </ul>
                        <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><?php esc_html_e( 'Get 5 Sites', 'clarity-seo' ); ?></a>
                    </div>
                    <div class="pro-pricing-card">
                        <div class="pricing-header"><?php esc_html_e( 'Agency', 'clarity-seo' ); ?></div>
                        <div class="pricing-price">$199<span>/year</span></div>
                        <ul class="pricing-features">
                            <li>✅ <?php esc_html_e( 'All Pro features', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( 'Unlimited sites', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( '1 year of updates', 'clarity-seo' ); ?></li>
                            <li>✅ <?php esc_html_e( 'Priority email support', 'clarity-seo' ); ?></li>
                            <li>⭐ <strong><?php esc_html_e( 'White-label + Multisite', 'clarity-seo' ); ?></strong></li>
                        </ul>
                        <a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" class="clarity-btn clarity-btn-upgrade"><?php esc_html_e( 'Get Agency', 'clarity-seo' ); ?></a>
                    </div>
                </div>
            </div>

            <div class="clarity-card clarity-footer">
                <p>
                    <?php printf( esc_html__( 'Made with ❤️ by %s', 'clarity-seo' ), '<a href="' . esc_url( $site_url ) . '" target="_blank"><strong>PluginJoy</strong></a>' ); ?>
                    <span class="separator">•</span>
                    <a href="<?php echo esc_url( $site_url ); ?>" target="_blank"><?php esc_html_e( 'pluginjoy.com', 'clarity-seo' ); ?></a>
                </p>
            </div>
        </div>
    </div>
    <?php
}
