<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function clarity_seo_settings_page() {
    $redirects = get_option('clarity_seo_redirects', []);
    $gsc_token = get_option('clarity_seo_gsc_access_token', '');
    $gsc_site = get_option('clarity_seo_gsc_site_url', '');
    
    if ( ( isset( $_POST['submit'] ) || isset( $_POST['add_redirect'] ) || isset( $_POST['delete_redirect'] ) ) && current_user_can( 'manage_options' ) ) {
        check_admin_referer( 'clarity_seo_settings_nonce' );
        if ( isset( $_POST['default_keywords'] ) ) update_option( 'clarity_seo_default_keywords', sanitize_text_field( wp_unslash( $_POST['default_keywords'] ) ) );
        if ( isset( $_POST['default_og_image'] ) ) update_option( 'clarity_seo_default_og_image', esc_url_raw( wp_unslash( $_POST['default_og_image'] ) ) );
        if ( isset( $_POST['logo_url'] ) ) update_option( 'clarity_seo_logo_url', esc_url_raw( wp_unslash( $_POST['logo_url'] ) ) );
        if ( isset( $_POST['organization_description'] ) ) update_option( 'clarity_seo_organization_description', sanitize_textarea_field( wp_unslash( $_POST['organization_description'] ) ) );
        if ( isset( $_POST['contact_phone'] ) ) update_option( 'clarity_seo_contact_phone', sanitize_text_field( wp_unslash( $_POST['contact_phone'] ) ) );
        if ( isset( $_POST['contact_type'] ) ) update_option( 'clarity_seo_contact_type', sanitize_text_field( wp_unslash( $_POST['contact_type'] ) ) );
        if ( isset( $_POST['social_links'] ) ) update_option( 'clarity_seo_social_links', sanitize_text_field( wp_unslash( $_POST['social_links'] ) ) );
        if ( isset( $_POST['gsc_access_token'] ) ) update_option( 'clarity_seo_gsc_access_token', sanitize_text_field( wp_unslash( $_POST['gsc_access_token'] ) ) );
        if ( isset( $_POST['gsc_site_url'] ) ) update_option( 'clarity_seo_gsc_site_url', sanitize_text_field( wp_unslash( $_POST['gsc_site_url'] ) ) );
        if ( isset( $_POST['local_address'] ) ) update_option( 'clarity_seo_local_address', sanitize_textarea_field( wp_unslash( $_POST['local_address'] ) ) );
        if ( isset( $_POST['local_geo'] ) ) update_option( 'clarity_seo_local_geo', sanitize_text_field( wp_unslash( $_POST['local_geo'] ) ) );
        if ( isset( $_POST['auto_image_alt'] ) ) update_option( 'clarity_seo_auto_image_alt', sanitize_text_field( wp_unslash( $_POST['auto_image_alt'] ) ) );
        if ( isset( $_POST['enable_organization'] ) ) update_option( 'clarity_seo_enable_organization', sanitize_text_field( wp_unslash( $_POST['enable_organization'] ) ) );
        if ( isset( $_POST['enable_faq'] ) ) update_option( 'clarity_seo_enable_faq', sanitize_text_field( wp_unslash( $_POST['enable_faq'] ) ) );
        if ( isset( $_POST['enable_video'] ) ) update_option( 'clarity_seo_enable_video', sanitize_text_field( wp_unslash( $_POST['enable_video'] ) ) );
        if ( isset( $_POST['enable_multiple'] ) ) update_option( 'clarity_seo_enable_multiple', sanitize_text_field( wp_unslash( $_POST['enable_multiple'] ) ) );
        if ( isset( $_POST['tracked_keywords'] ) ) {
            $keywords = array_map('trim', explode(',', sanitize_text_field( wp_unslash( $_POST['tracked_keywords'] ) )));
            update_option( 'clarity_seo_tracked_keywords', $keywords );
        }
        if ( isset( $_POST['old_url'] ) && isset( $_POST['new_url'] ) && !empty( $_POST['old_url'] ) && !empty( $_POST['new_url'] ) ) {
            $old_url = sanitize_text_field( wp_unslash( $_POST['old_url'] ) );
            $new_url = esc_url_raw( wp_unslash( $_POST['new_url'] ) );
            $redirects[$old_url] = $new_url;
            update_option( 'clarity_seo_redirects', $redirects );
        }
        if ( isset( $_POST['delete_redirect'] ) && isset( $_POST['old_url_to_delete'] ) ) {
            $old_url = sanitize_text_field( wp_unslash( $_POST['old_url_to_delete'] ) );
            unset($redirects[$old_url]);
            update_option( 'clarity_seo_redirects', $redirects );
        }
    }
    ?>
    <style>
        .clarity-set-page { margin: 20px 0 0 -20px; background: #F9FAFB; min-height: 100vh; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .clarity-set-head { background: white; border-bottom: 1px solid #E5E7EB; padding: 24px 40px; margin-bottom: 40px; }
        .clarity-set-head-inner { display: flex; justify-content: space-between; align-items: center; max-width: 1000px; margin: 0 auto; }
        .clarity-set-logo { display: flex; align-items: center; gap: 16px; }
        .clarity-set-logo h1 { margin: 0; font-size: 28px; font-weight: 700; color: #111827; }
        .clarity-set-badge { background: #F5F3FF; color: #6366F1; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; }
        .clarity-set-wrap { max-width: 1000px; margin: 0 auto; padding: 0 40px 40px; }
        .clarity-set-sec { background: white; border-radius: 16px; padding: 40px; margin-bottom: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 2px solid #F3F4F6; }
        .clarity-set-sec h2 { display: flex; align-items: center; gap: 14px; margin: 0 0 32px 0; padding-bottom: 24px; border-bottom: 2px solid #F3F4F6; font-size: 22px; font-weight: 700; color: #111827; }
        .clarity-set-sec h2 .dashicons { font-size: 28px; width: 28px; height: 28px; color: #6366F1; }
        .clarity-set-fld { margin-bottom: 28px; }
        .clarity-set-fld:last-child { margin-bottom: 0; }
        .clarity-set-lbl { display: block; font-weight: 600; color: #111827; margin-bottom: 12px; font-size: 15px; }
        .clarity-set-inp, .clarity-set-txt, .clarity-set-sel { display: block; width: 100%; padding: 14px 18px; border: 2px solid #D1D5DB; border-radius: 10px; font-size: 15px; font-family: inherit; background: white; box-sizing: border-box; transition: all 0.2s; }
        .clarity-set-inp:focus, .clarity-set-txt:focus, .clarity-set-sel:focus { outline: none; border-color: #6366F1; box-shadow: 0 0 0 4px rgba(99,102,241,0.15); }
        .clarity-set-txt { resize: vertical; min-height: 100px; line-height: 1.6; }
        .clarity-set-help { display: block; color: #6B7280; font-size: 14px; margin-top: 10px; line-height: 1.5; }
        .clarity-set-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
        .clarity-set-row .clarity-set-fld { margin-bottom: 0; }
        .clarity-set-btn { background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; font-weight: 600; padding: 16px 32px; border-radius: 10px; font-size: 15px; border: none; cursor: pointer; transition: all 0.2s; }
        .clarity-set-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(245,158,11,0.3); }
        .clarity-set-save { text-align: center; margin-top: 40px; }
        @media (max-width: 782px) {
            .clarity-set-sec { padding: 28px 24px; }
            .clarity-set-row { grid-template-columns: 1fr; }
            .clarity-set-wrap { padding: 0 20px 20px; }
        }
    </style>
    <div class="wrap clarity-set-page">
        <?php clarity_seo_render_admin_header( __( 'Settings', 'clarity-seo' ), __( 'Configure default SEO, schema, Google Search Console and AI search behavior.', 'clarity-seo' ) ); ?>
        <div class="clarity-set-wrap">
            <form method="post">
                <?php wp_nonce_field('clarity_seo_settings_nonce'); ?>
                <?php
                clarity_seo_render_tabs_nav(array(
                    array('id'=>'general',  'label'=>__('General','clarity-seo'),     'icon'=>'admin-settings'),
                    array('id'=>'schema',   'label'=>__('Schema & Local','clarity-seo'),'icon'=>'screenoptions'),
                    array('id'=>'gsc',      'label'=>__('Search Console','clarity-seo'),'icon'=>'chart-line'),
                    array('id'=>'redirects','label'=>__('Redirects','clarity-seo'),   'icon'=>'randomize'),
                    // External tab — navigates straight to the 404 Monitor admin page.
                    array('id'=>'monitor',  'label'=>__('404 Monitor','clarity-seo'), 'icon'=>'warning', 'href'=>admin_url('admin.php?page=clarity-seo-404')),
                    array('id'=>'tools',    'label'=>__('Tools','clarity-seo'),       'icon'=>'admin-generic'),
                ));
                ?>
                <div class="clarity-tab-panel is-active" id="general">
                
                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-admin-settings"></span>Basic SEO Settings</h2>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Default Keywords</label>
                        <input type="text" name="default_keywords" value="<?php echo esc_attr(get_option('clarity_seo_default_keywords', 'seo, schema, optimization, wordpress')); ?>" class="clarity-set-inp">
                        <span class="clarity-set-help">Comma-separated keywords for your site</span>
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Default OG Image URL</label>
                        <input type="url" name="default_og_image" value="<?php echo esc_attr(get_option('clarity_seo_default_og_image', '')); ?>" class="clarity-set-inp">
                        <span class="clarity-set-help">Default image for social media shares</span>
                    </div>
                </div>

                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-building"></span>Organization Information</h2>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Organization Logo URL</label>
                        <input type="url" name="logo_url" value="<?php echo esc_attr(get_option('clarity_seo_logo_url', '')); ?>" class="clarity-set-inp">
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Organization Description</label>
                        <textarea name="organization_description" rows="3" class="clarity-set-txt"><?php echo esc_textarea(get_option('clarity_seo_organization_description', get_bloginfo('description'))); ?></textarea>
                    </div>
                </div>

                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-phone"></span>Contact Information</h2>
                    <div class="clarity-set-row">
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl">Contact Phone</label>
                            <input type="tel" name="contact_phone" value="<?php echo esc_attr(get_option('clarity_seo_contact_phone', '')); ?>" class="clarity-set-inp">
                        </div>
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl">Contact Type</label>
                            <input type="text" name="contact_type" value="<?php echo esc_attr(get_option('clarity_seo_contact_type', 'Customer Service')); ?>" class="clarity-set-inp">
                        </div>
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Social Links</label>
                        <input type="text" name="social_links" value="<?php echo esc_attr(get_option('clarity_seo_social_links', '')); ?>" class="clarity-set-inp">
                        <span class="clarity-set-help">Comma-separated URLs</span>
                    </div>
                </div>

                </div><div class="clarity-tab-panel" id="schema">
                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-location"></span>Local SEO</h2>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Business Address</label>
                        <textarea name="local_address" rows="3" class="clarity-set-txt"><?php echo esc_textarea(get_option('clarity_seo_local_address', '')); ?></textarea>
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Geo Coordinates</label>
                        <input type="text" name="local_geo" value="<?php echo esc_attr(get_option('clarity_seo_local_geo', '')); ?>" class="clarity-set-inp" placeholder="40.7128,-74.0060">
                        <span class="clarity-set-help">Latitude, Longitude format</span>
                    </div>
                </div>

                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-screenoptions"></span>Schema & Content</h2>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Auto Generate Image Alt/Titles</label>
                        <select name="auto_image_alt" class="clarity-set-sel">
                            <option value="on" <?php selected(get_option('clarity_seo_auto_image_alt', 'off'), 'on'); ?>>On</option>
                            <option value="off" <?php selected(get_option('clarity_seo_auto_image_alt', 'off'), 'off'); ?>>Off</option>
                        </select>
                    </div>
                    <div class="clarity-set-row">
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'Organization Schema', 'clarity-seo' ); ?></label>
                            <select name="enable_organization" class="clarity-set-sel">
                                <option value="on" <?php selected(get_option('clarity_seo_enable_organization', 'on'), 'on'); ?>><?php esc_html_e( 'Enabled', 'clarity-seo' ); ?></option>
                                <option value="off" <?php selected(get_option('clarity_seo_enable_organization', 'on'), 'off'); ?>><?php esc_html_e( 'Disabled', 'clarity-seo' ); ?></option>
                            </select>
                        </div>
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'FAQ Schema', 'clarity-seo' ); ?></label>
                            <select name="enable_faq" class="clarity-set-sel">
                                <option value="on" <?php selected(get_option('clarity_seo_enable_faq', 'on'), 'on'); ?>><?php esc_html_e( 'Enabled', 'clarity-seo' ); ?></option>
                                <option value="off" <?php selected(get_option('clarity_seo_enable_faq', 'on'), 'off'); ?>><?php esc_html_e( 'Disabled', 'clarity-seo' ); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="clarity-set-row">
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'Video Schema', 'clarity-seo' ); ?></label>
                            <select name="enable_video" class="clarity-set-sel">
                                <option value="on" <?php selected(get_option('clarity_seo_enable_video', 'on'), 'on'); ?>><?php esc_html_e( 'Enabled', 'clarity-seo' ); ?></option>
                                <option value="off" <?php selected(get_option('clarity_seo_enable_video', 'on'), 'off'); ?>><?php esc_html_e( 'Disabled', 'clarity-seo' ); ?></option>
                            </select>
                        </div>
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'Multiple Schema Types', 'clarity-seo' ); ?></label>
                            <select name="enable_multiple" class="clarity-set-sel">
                                <option value="on" <?php selected(get_option('clarity_seo_enable_multiple', 'on'), 'on'); ?>><?php esc_html_e( 'Enabled', 'clarity-seo' ); ?></option>
                                <option value="off" <?php selected(get_option('clarity_seo_enable_multiple', 'on'), 'off'); ?>><?php esc_html_e( 'Disabled', 'clarity-seo' ); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Tracked Keywords</label>
                        <input type="text" name="tracked_keywords" value="<?php echo esc_attr(implode(', ', get_option('clarity_seo_tracked_keywords', []))); ?>" class="clarity-set-inp">
                        <span class="clarity-set-help">Comma-separated keywords to track</span>
                    </div>
                </div>

                </div><div class="clarity-tab-panel" id="gsc">
                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-chart-line"></span><?php esc_html_e( 'Google Search Console', 'clarity-seo' ); ?></h2>

                    <p style="color:#475569;font-size:15px;line-height:1.55;margin:0 0 22px;max-width:680px;">
                        <?php esc_html_e( 'See your real keyword positions, impressions and clicks inside Clarity — without writing a single line of code.', 'clarity-seo' ); ?>
                    </p>

                    <?php
                    // Detect Google Site Kit (Google's own free plugin handles GSC OAuth out of the box).
                    // Note: Search Console is a CORE Site Kit module — not listed in active_modules.
                    // It's "connected" when its settings option has a non-empty propertyID.
                    if ( ! function_exists( 'is_plugin_active' ) ) {
                        require_once ABSPATH . 'wp-admin/includes/plugin.php';
                    }
                    $site_kit_active     = is_plugin_active( 'google-site-kit/google-site-kit.php' );
                    $site_kit_installed  = file_exists( WP_PLUGIN_DIR . '/google-site-kit/google-site-kit.php' );
                    $site_kit_gsc_module = false;
                    $site_kit_property   = '';
                    if ( $site_kit_active ) {
                        $sk_sc_settings    = get_option( 'googlesitekit_search-console_settings', array() );
                        $site_kit_property = is_array( $sk_sc_settings ) && ! empty( $sk_sc_settings['propertyID'] ) ? (string) $sk_sc_settings['propertyID'] : '';
                        $site_kit_gsc_module = (bool) $site_kit_property;
                    }
                    ?>

                    <?php if ( $site_kit_active && $site_kit_gsc_module ) : ?>
                        <!-- Path 1: Site Kit is active AND GSC module is connected — best case, nothing to do. -->
                        <div style="display:flex;align-items:center;gap:14px;padding:18px 22px;background:#ECFDF5;border:1px solid #A7F3D0;border-radius:12px;margin-bottom:16px;">
                            <span class="dashicons dashicons-yes-alt" style="color:#10B981;font-size:28px;width:28px;height:28px;flex-shrink:0;"></span>
                            <div style="flex:1;">
                                <strong style="color:#065F46;display:block;font-size:15px;"><?php esc_html_e( 'Search Console is connected to Google Site Kit', 'clarity-seo' ); ?></strong>
                                <?php /* translators: %s = dynamic value */ ?>
                                <span style="color:#065F46;opacity:.85;font-size:13px;"><?php printf( esc_html__( 'Property %s. View your keyword performance in the Site Kit dashboard.', 'clarity-seo' ), '<code style="background:rgba(255,255,255,0.6);padding:2px 6px;border-radius:4px;font-size:12px;">' . esc_html( $site_kit_property ) . '</code>' ); ?></span>
                            </div>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=googlesitekit-search-console' ) ); ?>" class="clarity-button" style="flex-shrink:0;"><?php esc_html_e( 'Open Site Kit dashboard', 'clarity-seo' ); ?></a>
                        </div>

                        <!-- Full GSC mini-dashboard with sub-tabs: Overview / Keywords / Pages / Countries / Rank tracker -->
                        <?php if ( function_exists( 'clarity_seo_render_gsc_subdashboard' ) ) clarity_seo_render_gsc_subdashboard(); ?>

                    <?php elseif ( $site_kit_active && ! $site_kit_gsc_module ) : ?>
                        <!-- Path 2: Site Kit active but GSC module not yet enabled. -->
                        <div style="background:#EEF2FF;border:1px solid #C7D2FE;border-radius:12px;padding:22px 24px;margin-bottom:24px;">
                            <h3 style="margin:0 0 8px;font-size:16px;font-weight:700;color:#0F0820;"><?php esc_html_e( '1 step away from keyword tracking', 'clarity-seo' ); ?></h3>
                            <p style="margin:0 0 14px;color:#475569;font-size:14px;line-height:1.55;"><?php esc_html_e( 'You have Google Site Kit installed. Connect its Search Console module — Clarity reads from it automatically.', 'clarity-seo' ); ?></p>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=googlesitekit-settings' ) ); ?>" class="clarity-button"><?php esc_html_e( 'Open Site Kit settings →', 'clarity-seo' ); ?></a>
                        </div>

                    <?php elseif ( $site_kit_installed ) : ?>
                        <!-- Path 3: Site Kit installed but not active. -->
                        <div style="background:#EEF2FF;border:1px solid #C7D2FE;border-radius:12px;padding:22px 24px;margin-bottom:24px;">
                            <h3 style="margin:0 0 8px;font-size:16px;font-weight:700;color:#0F0820;"><?php esc_html_e( '1 step away from keyword tracking', 'clarity-seo' ); ?></h3>
                            <p style="margin:0 0 14px;color:#475569;font-size:14px;line-height:1.55;"><?php esc_html_e( 'Google Site Kit is installed but not activated. Activate it and Clarity pulls Search Console data for you automatically.', 'clarity-seo' ); ?></p>
                            <a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="clarity-button"><?php esc_html_e( 'Activate Site Kit →', 'clarity-seo' ); ?></a>
                        </div>

                    <?php else : ?>
                        <!-- Path 4: No Site Kit. Recommend installing it. -->
                        <div style="background:linear-gradient(135deg,#EEF2FF,#FAFBFF);border:1px solid #C7D2FE;border-radius:14px;padding:24px 26px;margin-bottom:20px;">
                            <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
                                <span style="display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:#FFFFFF;border:1px solid #C7D2FE;flex-shrink:0;">
                                    <svg width="24" height="24" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                                </span>
                                <div style="flex:1;">
                                    <h3 style="margin:0;font-size:16px;font-weight:700;color:#0F0820;letter-spacing:-0.2px;"><?php esc_html_e( 'Use Google Site Kit (recommended)', 'clarity-seo' ); ?></h3>
                                    <p style="margin:2px 0 0;font-size:13px;color:#475569;line-height:1.5;"><?php esc_html_e( 'Google\'s own free plugin. Sign in with your Google account once — no copying keys, no expiring tokens.', 'clarity-seo' ); ?></p>
                                </div>
                            </div>
                            <p style="margin:0 0 16px;color:#475569;font-size:13px;line-height:1.55;padding-left:58px;">
                                <strong style="color:#0F0820;"><?php esc_html_e( 'How it works:', 'clarity-seo' ); ?></strong>
                                <?php esc_html_e( 'Install Site Kit, click "Sign in with Google", give it Search Console access. Clarity reads the connection from Site Kit — no setup on this page.', 'clarity-seo' ); ?>
                            </p>
                            <div style="padding-left:58px;">
                                <a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=Google+Site+Kit&tab=search&type=term' ) ); ?>" class="clarity-button"><?php esc_html_e( 'Install Site Kit (free)', 'clarity-seo' ); ?></a>
                                <a href="https://wordpress.org/plugins/google-site-kit/" target="_blank" rel="noopener" style="margin-left:12px;color:#4F46E5;font-weight:600;font-size:13px;text-decoration:none;"><?php esc_html_e( 'Learn more →', 'clarity-seo' ); ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! clarity_seo_is_pro_active() && ! $site_kit_gsc_module ) : ?>
                        <div style="margin-top:8px;padding:18px 22px;background:linear-gradient(135deg, #FFFBEB, #FFF7ED);border:1px solid #FDE68A;border-radius:14px;display:flex;align-items:center;gap:16px;">
                            <span class="dashicons dashicons-star-filled" style="color:#F59E0B;font-size:28px;width:28px;height:28px;flex-shrink:0;"></span>
                            <div style="flex:1;">
                                <strong style="display:block;color:#0F0820;margin-bottom:3px;font-size:15px;"><?php esc_html_e( 'Even simpler with Clarity Pro', 'clarity-seo' ); ?></strong>
                                <span style="color:#475569;font-size:13px;line-height:1.55;"><?php esc_html_e( 'One-click "Connect with Google" — no extra plugins. Keyword reports + AI search visibility inside Clarity.', 'clarity-seo' ); ?></span>
                            </div>
                            <a href="<?php echo esc_url( CLARITY_SEO_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="clarity-button" style="flex-shrink:0;"><?php esc_html_e( 'See Pro →', 'clarity-seo' ); ?></a>
                        </div>
                    <?php endif; ?>

                    <details style="margin-top:24px;border-top:1px solid #E5E7EB;padding-top:18px;">
                        <summary style="cursor:pointer;color:#6B7280;font-size:13px;font-weight:600;list-style:none;"><span class="dashicons dashicons-arrow-right" style="font-size:14px;width:14px;height:14px;vertical-align:-2px;"></span> <?php esc_html_e( 'Advanced: paste an access token manually (developers only)', 'clarity-seo' ); ?></summary>
                        <div style="margin-top:14px;padding:18px;background:#F8FAFC;border:1px solid #E5E7EB;border-radius:10px;">
                            <?php /* translators: %s, %s = dynamic value */ ?>
                            <p style="margin:0 0 14px;color:#475569;font-size:12px;line-height:1.55;"><?php printf( esc_html__( 'For developers comfortable with OAuth: get a token via the %s using the scope %s, then paste below. Tokens expire after ~1 hour.', 'clarity-seo' ), '<a href="https://developers.google.com/oauthplayground/" target="_blank" rel="noopener">OAuth 2.0 Playground</a>', '<code>https://www.googleapis.com/auth/webmasters.readonly</code>' ); ?></p>
                            <div class="clarity-set-fld">
                                <label class="clarity-set-lbl"><?php esc_html_e( 'Access Token', 'clarity-seo' ); ?></label>
                                <input type="text" name="gsc_access_token" value="<?php echo esc_attr($gsc_token); ?>" class="clarity-set-inp" placeholder="ya29.a0AfH6SMC..." autocomplete="off">
                            </div>
                            <div class="clarity-set-fld">
                                <label class="clarity-set-lbl"><?php esc_html_e( 'Site URL', 'clarity-seo' ); ?></label>
                                <input type="text" name="gsc_site_url" value="<?php echo esc_attr($gsc_site); ?>" class="clarity-set-inp" placeholder="sc-domain:<?php echo esc_attr( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>">
                                <span class="clarity-set-help"><?php esc_html_e( 'Format: sc-domain:yourdomain.com (Domain property) or https://yourdomain.com/ (URL prefix property)', 'clarity-seo' ); ?></span>
                            </div>
                        </div>
                    </details>
                </div>

                </div><div class="clarity-tab-panel" id="tools">
                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-download"></span>Import SEO Data</h2>
                    <p style="color:#6B7280;margin-bottom:20px;"><?php esc_html_e( 'Import meta titles, descriptions, and focus keywords from another SEO plugin. Existing Clarity SEO data will not be overwritten.', 'clarity-seo' ); ?></p>
                    <div class="clarity-set-row">
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'Import Source', 'clarity-seo' ); ?></label>
                            <select name="import_source" class="clarity-set-sel">
                                <option value="yoast">Yoast SEO</option>
                                <option value="rankmath">Rank Math</option>
                            </select>
                        </div>
                        <div class="clarity-set-fld" style="display:flex;align-items:flex-end;">
                            <button type="submit" name="clarity_seo_import" value="1" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Import SEO data? Existing Clarity SEO fields will not be overwritten.', 'clarity-seo' ) ); ?>');"><?php esc_html_e( 'Import Now', 'clarity-seo' ); ?></button>
                        </div>
                    </div>
                    <?php settings_errors( 'clarity_seo' ); ?>
                </div>

                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-admin-generic"></span><?php esc_html_e( 'Quick Tools', 'clarity-seo' ); ?></h2>
                    <p style="color:#6B7280;margin-bottom:20px;"><?php esc_html_e( 'Auto-generate meta titles and descriptions for all published posts and pages that don\'t have them yet.', 'clarity-seo' ); ?></p>
                    <div id="clarity-bulk-generate-wrap">
                        <button type="button" id="clarity-bulk-generate-btn" class="button button-secondary">
                            <?php esc_html_e( 'Generate Missing Meta Data', 'clarity-seo' ); ?>
                        </button>
                        <span id="clarity-bulk-generate-status" style="margin-left:12px;color:#6B7280;"></span>
                    </div>
                    <script>
                    (function(){
                        var btn = document.getElementById('clarity-bulk-generate-btn');
                        var status = document.getElementById('clarity-bulk-generate-status');
                        if (!btn) return;
                        btn.addEventListener('click', function(){
                            if (!confirm('<?php echo esc_js( __( 'Generate meta titles and descriptions for all posts missing them?', 'clarity-seo' ) ); ?>')) return;
                            btn.disabled = true;
                            status.textContent = '<?php echo esc_js( __( 'Processing...', 'clarity-seo' ) ); ?>';
                            var data = new FormData();
                            data.append('action', 'clarity_seo_bulk_generate');
                            data.append('_ajax_nonce', '<?php echo esc_js( wp_create_nonce( 'clarity_seo_bulk_generate_nonce' ) ); ?>');
                            fetch(ajaxurl, {method:'POST', body:data})
                                .then(function(r){return r.json();})
                                .then(function(r){
                                    if (r.success) {
                                        status.style.color = '#00a32a';
                                        status.textContent = '<?php echo esc_js( __( 'Done!', 'clarity-seo' ) ); ?> ' + r.data.titles + ' <?php echo esc_js( __( 'titles,', 'clarity-seo' ) ); ?> ' + r.data.descs + ' <?php echo esc_js( __( 'descriptions generated.', 'clarity-seo' ) ); ?> (' + r.data.checked + ' <?php echo esc_js( __( 'posts checked', 'clarity-seo' ) ); ?>)';
                                    } else {
                                        status.style.color = '#d63638';
                                        status.textContent = '<?php echo esc_js( __( 'Error occurred.', 'clarity-seo' ) ); ?>';
                                    }
                                    btn.disabled = false;
                                })
                                .catch(function(){
                                    status.style.color = '#d63638';
                                    status.textContent = '<?php echo esc_js( __( 'Request failed.', 'clarity-seo' ) ); ?>';
                                    btn.disabled = false;
                                });
                        });
                    })();
                    </script>
                </div>

                </div><div class="clarity-tab-panel" id="redirects">
                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-randomize"></span>301 Redirects</h2>
                    <?php $redirects = get_option('clarity_seo_redirects', []); ?>
                    <?php if ( ! empty( $redirects ) ) : ?>
                        <table class="wp-list-table widefat fixed striped" style="margin-bottom: 24px;">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'From URL', 'clarity-seo' ); ?></th>
                                    <th><?php esc_html_e( 'To URL', 'clarity-seo' ); ?></th>
                                    <th style="width:100px;"><?php esc_html_e( 'Action', 'clarity-seo' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $redirects as $from => $to ) : ?>
                                    <tr>
                                        <td><code><?php echo esc_html( $from ); ?></code></td>
                                        <td><code><?php echo esc_html( $to ); ?></code></td>
                                        <td>
                                            <button type="submit" name="delete_redirect" value="1" class="button button-small" onclick="document.getElementById('old_url_to_delete').value='<?php echo esc_attr( $from ); ?>';">
                                                <?php esc_html_e( 'Delete', 'clarity-seo' ); ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p style="color:#6B7280;margin-bottom:24px;"><?php esc_html_e( 'No redirects configured yet.', 'clarity-seo' ); ?></p>
                    <?php endif; ?>
                    <input type="hidden" id="old_url_to_delete" name="old_url_to_delete" value="">
                    <div class="clarity-set-row">
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'From URL (path or regex)', 'clarity-seo' ); ?></label>
                            <input type="text" name="old_url" class="clarity-set-inp" placeholder="/old-page/">
                        </div>
                        <div class="clarity-set-fld">
                            <label class="clarity-set-lbl"><?php esc_html_e( 'To URL', 'clarity-seo' ); ?></label>
                            <input type="url" name="new_url" class="clarity-set-inp" placeholder="https://example.com/new-page/">
                        </div>
                    </div>
                    <p style="margin-top:12px;">
                        <button type="submit" name="add_redirect" value="1" class="button button-secondary"><?php esc_html_e( 'Add Redirect', 'clarity-seo' ); ?></button>
                    </p>
                </div>

                </div><div class="clarity-tab-panel" id="monitor"><div class="clarity-set-sec"><h2><span class="dashicons dashicons-warning"></span>404 Monitor</h2><p style="color:#475569;margin:0 0 16px;">View and manage broken links in the dedicated 404 Monitor page.</p><p><a href="<?php echo esc_url( admin_url("admin.php?page=clarity-seo-404") ); ?>" class="clarity-button">Open 404 Monitor →</a></p></div></div><div class="clarity-set-save">
                    <input type="submit" name="submit" value="Save All Settings" class="clarity-set-btn">
                </div>
            </form>
        </div>
    </div>
    <?php
}
?>
