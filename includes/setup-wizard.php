<?php
/**
 * Clarity SEO Setup Wizard — 3-minute guided onboarding.
 * Matches the Clarity hero + tab style used everywhere else.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function clarity_seo_wizard_callback() {

    // --- Save handler -------------------------------------------------------
    if ( isset( $_POST['clarity_seo_wizard_submit'] ) ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'clarity-seo' ), 403 );
        }
        check_admin_referer( 'clarity_seo_wizard_nonce' );

        $fields = array(
            'default_keywords'         => 'sanitize_text_field',
            'default_og_image'         => 'esc_url_raw',
            'logo_url'                 => 'esc_url_raw',
            'organization_description' => 'sanitize_textarea_field',
            'contact_phone'            => 'sanitize_text_field',
            'contact_type'             => 'sanitize_text_field',
            'social_links'             => 'sanitize_text_field',
            'local_address'            => 'sanitize_textarea_field',
            'local_geo'                => 'sanitize_text_field',
            'auto_image_alt'           => 'sanitize_text_field',
        );
        foreach ( $fields as $key => $sanitizer ) {
            if ( isset( $_POST[ $key ] ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized immediately via strict allowlisted callback.
                $raw_val = (string) wp_unslash( $_POST[ $key ] );
                update_option( 'clarity_seo_' . $key, call_user_func( $sanitizer, $raw_val ) );
            }
        }
        // CRITICAL — use the same option key the rest of the plugin reads from.
        update_option( 'clarity_seo_wizard_complete', 1 );
    }

    $completed   = (bool) get_option( 'clarity_seo_wizard_complete', false );
    $sitekit_gsc = function_exists( 'clarity_seo_sitekit_gsc_connected' ) && clarity_seo_sitekit_gsc_connected();
    ?>
    <div class="wrap clarity-seo-wrap">
        <?php
        if ( function_exists( 'clarity_seo_render_admin_header' ) ) {
            clarity_seo_render_admin_header(
                __( 'Setup Wizard', 'clarity-seo' ),
                $completed
                    ? __( 'Your Clarity SEO is set up. Pick your next move below.', 'clarity-seo' )
                    : __( '3 minutes to set the SEO basics for your whole site.', 'clarity-seo' )
            );
        }
        ?>

        <?php if ( $completed ) : ?>
            <div class="clarity-card" style="padding:28px 32px;text-align:center;">
                <div style="display:inline-flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:50%;background:#ECFDF5;margin-bottom:14px;">
                    <span class="dashicons dashicons-yes-alt" style="color:#10B981;font-size:36px;width:36px;height:36px;"></span>
                </div>
                <h2 style="margin:0 0 6px;font-size:22px;font-weight:800;color:#0F0820;"><?php esc_html_e( 'Setup complete — nice work', 'clarity-seo' ); ?></h2>
                <p style="margin:0 0 22px;color:#475569;font-size:14px;line-height:1.55;"><?php esc_html_e( 'You can revisit any of these settings any time.', 'clarity-seo' ); ?></p>
                <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo' ) ); ?>" class="clarity-button"><?php esc_html_e( 'Open dashboard', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-audit' ) ); ?>" class="clarity-button clarity-button--secondary"><?php esc_html_e( 'Run SEO audit', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-settings' ) ); ?>" class="clarity-button clarity-button--secondary"><?php esc_html_e( 'All settings', 'clarity-seo' ); ?></a>
                </div>
            </div>

            <!-- Suggest Site Kit if not connected — biggest single value-add. -->
            <?php if ( ! $sitekit_gsc ) : ?>
                <div class="clarity-card" style="padding:22px 26px;background:linear-gradient(135deg,#EEF2FF,#FFFFFF);border-color:#C7D2FE;">
                    <h2 style="margin:0 0 6px;font-size:16px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;"><svg width="20" height="20" viewBox="0 0 24 24" style="vertical-align:-4px;"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg> <?php esc_html_e( 'One more thing — connect Search Console', 'clarity-seo' ); ?></h2>
                    <p style="margin:0 0 14px;color:#475569;font-size:13px;line-height:1.55;"><?php esc_html_e( 'Install Google Site Kit (free) and your real keyword positions, impressions and clicks appear inside Clarity automatically. It\'s the single biggest value-add in the free version.', 'clarity-seo' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=Google+Site+Kit&tab=search&type=term' ) ); ?>" class="clarity-button"><?php esc_html_e( 'Install Site Kit', 'clarity-seo' ); ?></a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-settings#gsc' ) ); ?>" style="margin-left:10px;color:#4F46E5;font-weight:600;text-decoration:none;font-size:13px;"><?php esc_html_e( 'See setup guide →', 'clarity-seo' ); ?></a>
                </div>
            <?php endif; ?>

        <?php else : ?>

            <!-- Progress meter (3 steps) -->
            <div class="clarity-card" style="padding:14px 22px;display:flex;align-items:center;gap:14px;">
                <div style="display:flex;flex:1;align-items:center;gap:8px;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#6366F1;color:#FFFFFF;font-weight:700;font-size:12px;">1</span>
                    <span style="font-size:13px;font-weight:600;color:#0F0820;"><?php esc_html_e( 'Brand & schema', 'clarity-seo' ); ?></span>
                    <span style="flex:1;height:2px;background:#E5E7EB;margin:0 6px;"></span>
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#E5E7EB;color:#6B7280;font-weight:700;font-size:12px;">2</span>
                    <span style="font-size:13px;font-weight:500;color:#6B7280;"><?php esc_html_e( 'Contact & social', 'clarity-seo' ); ?></span>
                    <span style="flex:1;height:2px;background:#E5E7EB;margin:0 6px;"></span>
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#E5E7EB;color:#6B7280;font-weight:700;font-size:12px;">3</span>
                    <span style="font-size:13px;font-weight:500;color:#6B7280;"><?php esc_html_e( 'Optional polish', 'clarity-seo' ); ?></span>
                </div>
                <span style="font-size:11px;color:#9CA3AF;"><?php esc_html_e( 'Save once at the end', 'clarity-seo' ); ?></span>
            </div>

            <form method="post">
                <?php wp_nonce_field( 'clarity_seo_wizard_nonce' ); ?>

                <!-- 1. Brand & schema -->
                <div class="clarity-card" style="padding:24px 28px;">
                    <h2 style="margin:0 0 4px;font-size:18px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#EEF2FF;color:#4F46E5;font-weight:800;font-size:13px;">1</span> <?php esc_html_e( 'Your brand & schema', 'clarity-seo' ); ?></h2>
                    <p style="margin:0 0 18px;color:#6B7280;font-size:13px;"><?php esc_html_e( 'Powers your Organization schema and Open Graph defaults. Helps Google show your logo and name in search.', 'clarity-seo' ); ?></p>

                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Organization / site description', 'clarity-seo' ); ?></label>
                        <textarea name="organization_description" rows="2" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-family:inherit;font-size:13px;" placeholder="<?php esc_attr_e( 'A one-liner about what your site does.', 'clarity-seo' ); ?>"><?php echo esc_textarea( get_option( 'clarity_seo_organization_description', get_bloginfo( 'description' ) ) ); ?></textarea>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Logo URL', 'clarity-seo' ); ?></label>
                            <input type="url" name="logo_url" value="<?php echo esc_attr( get_option( 'clarity_seo_logo_url', '' ) ); ?>" placeholder="https://yoursite.com/logo.png" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Default share image (OG)', 'clarity-seo' ); ?></label>
                            <input type="url" name="default_og_image" value="<?php echo esc_attr( get_option( 'clarity_seo_default_og_image', '' ) ); ?>" placeholder="https://yoursite.com/cover.png" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Default keywords', 'clarity-seo' ); ?></label>
                        <input type="text" name="default_keywords" value="<?php echo esc_attr( get_option( 'clarity_seo_default_keywords', '' ) ); ?>" placeholder="<?php esc_attr_e( 'comma, separated, keywords', 'clarity-seo' ); ?>" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                    </div>
                </div>

                <!-- 2. Contact & social -->
                <div class="clarity-card" style="padding:24px 28px;">
                    <h2 style="margin:0 0 4px;font-size:18px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#EEF2FF;color:#4F46E5;font-weight:800;font-size:13px;">2</span> <?php esc_html_e( 'Contact & social', 'clarity-seo' ); ?></h2>
                    <p style="margin:0 0 18px;color:#6B7280;font-size:13px;"><?php esc_html_e( 'Lets Google show your phone number, social profiles and verified contact in rich results.', 'clarity-seo' ); ?></p>

                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:14px;">
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Phone', 'clarity-seo' ); ?></label>
                            <input type="tel" name="contact_phone" value="<?php echo esc_attr( get_option( 'clarity_seo_contact_phone', '' ) ); ?>" placeholder="+31 6 12 34 56 78" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        </div>
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Type', 'clarity-seo' ); ?></label>
                            <input type="text" name="contact_type" value="<?php echo esc_attr( get_option( 'clarity_seo_contact_type', 'Customer Service' ) ); ?>" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Social profiles', 'clarity-seo' ); ?></label>
                        <input type="text" name="social_links" value="<?php echo esc_attr( get_option( 'clarity_seo_social_links', '' ) ); ?>" placeholder="https://x.com/you, https://linkedin.com/in/you" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        <small style="display:block;color:#9CA3AF;font-size:11px;margin-top:4px;"><?php esc_html_e( 'Comma-separated URLs', 'clarity-seo' ); ?></small>
                    </div>
                </div>

                <!-- 3. Optional polish -->
                <div class="clarity-card" style="padding:24px 28px;">
                    <h2 style="margin:0 0 4px;font-size:18px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;"><span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#EEF2FF;color:#4F46E5;font-weight:800;font-size:13px;">3</span> <?php esc_html_e( 'Optional polish', 'clarity-seo' ); ?> <small style="color:#9CA3AF;font-weight:500;font-size:12px;"><?php esc_html_e( 'skip if not relevant', 'clarity-seo' ); ?></small></h2>

                    <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:14px;">
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Local SEO — business address', 'clarity-seo' ); ?></label>
                            <textarea name="local_address" rows="2" placeholder="<?php esc_attr_e( 'Street, city, country (only if you have a physical location)', 'clarity-seo' ); ?>" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-family:inherit;font-size:13px;"><?php echo esc_textarea( get_option( 'clarity_seo_local_address', '' ) ); ?></textarea>
                        </div>
                        <div>
                            <label style="display:block;font-weight:600;font-size:13px;color:#0F0820;margin-bottom:4px;"><?php esc_html_e( 'Geo coordinates', 'clarity-seo' ); ?></label>
                            <input type="text" name="local_geo" value="<?php echo esc_attr( get_option( 'clarity_seo_local_geo', '' ) ); ?>" placeholder="52.3676,4.9041" style="width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:13px;">
                        </div>
                    </div>

                    <div>
                        <label style="display:flex;align-items:center;gap:10px;font-size:13px;color:#0F0820;cursor:pointer;">
                            <input type="checkbox" name="auto_image_alt" value="on" <?php checked( get_option( 'clarity_seo_auto_image_alt', 'off' ), 'on' ); ?>>
                            <span><strong><?php esc_html_e( 'Auto-fill missing image alt text', 'clarity-seo' ); ?></strong> · <span style="color:#6B7280;"><?php esc_html_e( 'Uses post title as fallback alt when none is set.', 'clarity-seo' ); ?></span></span>
                        </label>
                    </div>
                </div>

                <!-- Submit -->
                <div style="text-align:center;padding:14px 0 32px;">
                    <button type="submit" name="clarity_seo_wizard_submit" value="1" class="clarity-button" style="font-size:15px;padding:12px 32px;"><?php esc_html_e( 'Finish setup →', 'clarity-seo' ); ?></button>
                    <p style="margin:10px 0 0;color:#9CA3AF;font-size:12px;"><?php esc_html_e( 'All fields are optional — Clarity SEO works fine with defaults.', 'clarity-seo' ); ?></p>
                </div>
            </form>

        <?php endif; ?>
    </div>
    <?php
}
