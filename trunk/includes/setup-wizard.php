<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function clarity_seo_wizard_callback() {
    if (isset($_POST['clarity_seo_wizard_submit'])) {
        check_admin_referer('clarity_seo_wizard_nonce');
        if (isset($_POST['default_keywords'])) {
            update_option('clarity_seo_default_keywords', sanitize_text_field(wp_unslash($_POST['default_keywords'])));
        }
        if (isset($_POST['default_og_image'])) {
            update_option('clarity_seo_default_og_image', esc_url_raw(wp_unslash($_POST['default_og_image'])));
        }
        if (isset($_POST['logo_url'])) {
            update_option('clarity_seo_logo_url', esc_url_raw(wp_unslash($_POST['logo_url'])));
        }
        if (isset($_POST['organization_description'])) {
            update_option('clarity_seo_organization_description', sanitize_textarea_field(wp_unslash($_POST['organization_description'])));
        }
        if (isset($_POST['contact_phone'])) {
            update_option('clarity_seo_contact_phone', sanitize_text_field(wp_unslash($_POST['contact_phone'])));
        }
        if (isset($_POST['contact_type'])) {
            update_option('clarity_seo_contact_type', sanitize_text_field(wp_unslash($_POST['contact_type'])));
        }
        if (isset($_POST['social_links'])) {
            update_option('clarity_seo_social_links', sanitize_text_field(wp_unslash($_POST['social_links'])));
        }
        if (isset($_POST['gsc_key'])) {
            update_option('clarity_seo_gsc_key', sanitize_text_field(wp_unslash($_POST['gsc_key'])));
        }
        if (isset($_POST['local_address'])) {
            update_option('clarity_seo_local_address', sanitize_textarea_field(wp_unslash($_POST['local_address'])));
        }
        if (isset($_POST['local_geo'])) {
            update_option('clarity_seo_local_geo', sanitize_text_field(wp_unslash($_POST['local_geo'])));
        }
        if (isset($_POST['auto_image_alt'])) {
            update_option('clarity_seo_auto_image_alt', sanitize_text_field(wp_unslash($_POST['auto_image_alt'])));
        }
        update_option('clarity_seo_wizard_completed', true);
    }
    $completed = get_option('clarity_seo_wizard_completed', false);
    ?>
    <style>
        .clarity-wiz-page { margin: 20px 0 0 -20px; background: #F9FAFB; min-height: 100vh; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .clarity-wiz-head { background: white; border-bottom: 1px solid #E5E7EB; padding: 24px 40px; margin-bottom: 40px; }
        .clarity-wiz-head-inner { display: flex; justify-content: space-between; align-items: center; max-width: 900px; margin: 0 auto; }
        .clarity-wiz-logo { display: flex; align-items: center; gap: 16px; }
        .clarity-wiz-logo h1 { margin: 0; font-size: 28px; font-weight: 700; color: #111827; }
        .clarity-wiz-badge { background: #F5F3FF; color: #7C3AED; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; }
        .clarity-wiz-wrap { max-width: 900px; margin: 0 auto; padding: 0 40px 40px; }
        .clarity-wiz-card { background: white; border-radius: 16px; padding: 48px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .clarity-wiz-intro { text-align: center; margin-bottom: 48px; }
        .clarity-wiz-intro h2 { font-size: 32px; font-weight: 700; margin: 0 0 16px 0; color: #111827; }
        .clarity-wiz-intro p { font-size: 16px; color: #6B7280; margin: 0; line-height: 1.6; }
        .clarity-wiz-sec { background: #F9FAFB; border-radius: 16px; padding: 40px; margin-bottom: 32px; border: 2px solid #F3F4F6; }
        .clarity-wiz-sec-title { display: flex; align-items: center; gap: 14px; margin: 0 0 36px 0; padding-bottom: 24px; border-bottom: 2px solid #E5E7EB; font-size: 22px; font-weight: 700; color: #111827; }
        .clarity-wiz-sec-title .dashicons { font-size: 28px; width: 28px; height: 28px; color: #7C3AED; }
        .clarity-wiz-fld { margin-bottom: 32px; }
        .clarity-wiz-fld:last-child { margin-bottom: 0; }
        .clarity-wiz-lbl { display: block; font-weight: 600; color: #111827; margin-bottom: 12px; font-size: 15px; }
        .clarity-wiz-inp, .clarity-wiz-txt, .clarity-wiz-sel { display: block; width: 100%; padding: 16px 18px; border: 2px solid #D1D5DB; border-radius: 10px; font-size: 15px; font-family: inherit; background: white; box-sizing: border-box; transition: all 0.2s; }
        .clarity-wiz-inp:focus, .clarity-wiz-txt:focus, .clarity-wiz-sel:focus { outline: none; border-color: #7C3AED; box-shadow: 0 0 0 4px rgba(124,58,237,0.15); }
        .clarity-wiz-txt { resize: vertical; min-height: 120px; line-height: 1.6; }
        .clarity-wiz-help { display: block; color: #6B7280; font-size: 14px; margin-top: 10px; line-height: 1.5; }
        .clarity-wiz-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
        .clarity-wiz-row:last-child { margin-bottom: 0; }
        .clarity-wiz-row .clarity-wiz-fld { margin-bottom: 0; }
        .clarity-wiz-sub { margin-top: 56px; padding-top: 56px; border-top: 3px solid #E5E7EB; text-align: center; }
        .clarity-wiz-btn { background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; font-weight: 600; padding: 18px 48px; border-radius: 10px; font-size: 16px; border: none; cursor: pointer; transition: all 0.2s; min-width: 280px; }
        .clarity-wiz-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(245,158,11,0.3); }
        @media (max-width: 782px) {
            .clarity-wiz-card { padding: 32px 24px; }
            .clarity-wiz-sec { padding: 28px 24px; }
            .clarity-wiz-row { grid-template-columns: 1fr; }
            .clarity-wiz-wrap { padding: 0 20px 20px; }
        }
    </style>
    <div class="clarity-wiz-page">
        <div class="clarity-wiz-head">
            <div class="clarity-wiz-head-inner">
                <div class="clarity-wiz-logo">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" fill="#7C3AED" opacity="0.1"/><circle cx="20" cy="20" r="12" fill="#7C3AED" opacity="0.3"/><circle cx="20" cy="20" r="7" fill="#7C3AED"/></svg>
                    <h1>Setup Wizard</h1>
                </div>
                <span class="clarity-wiz-badge">Quick Setup</span>
            </div>
        </div>
        <div class="clarity-wiz-wrap">
            <?php if ($completed): ?>
                <div class="clarity-wiz-card">
                    <div class="clarity-wiz-intro">
                        <h2>✅ Setup Complete!</h2>
                        <p style="margin-top: 16px;">Your Clarity SEO setup is complete!</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="clarity-wiz-card">
                    <div class="clarity-wiz-intro">
                        <h2>Welcome to Clarity SEO! 🚀</h2>
                        <p>Let's get your site optimized in just a few minutes.</p>
                    </div>
                    
                    <form method="post">
                        <?php wp_nonce_field('clarity_seo_wizard_nonce'); ?>
                        
                        <div class="clarity-wiz-sec">
                            <h3 class="clarity-wiz-sec-title">
                                <span class="dashicons dashicons-admin-settings"></span>
                                Basic SEO Settings
                            </h3>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Default Keywords</label>
                                <input type="text" name="default_keywords" value="<?php echo esc_attr(get_option('clarity_seo_default_keywords', 'seo, schema, optimization, wordpress')); ?>" class="clarity-wiz-inp" placeholder="seo, wordpress, optimization">
                                <span class="clarity-wiz-help">Comma-separated keywords for your site</span>
                            </div>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Default OG Image URL</label>
                                <input type="url" name="default_og_image" value="<?php echo esc_attr(get_option('clarity_seo_default_og_image', '')); ?>" class="clarity-wiz-inp" placeholder="https://yoursite.com/image.jpg">
                                <span class="clarity-wiz-help">Default image for social media shares</span>
                            </div>
                        </div>

                        <div class="clarity-wiz-sec">
                            <h3 class="clarity-wiz-sec-title">
                                <span class="dashicons dashicons-building"></span>
                                Organization Information
                            </h3>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Organization Logo URL</label>
                                <input type="url" name="logo_url" value="<?php echo esc_attr(get_option('clarity_seo_logo_url', '')); ?>" class="clarity-wiz-inp" placeholder="https://yoursite.com/logo.png">
                                <span class="clarity-wiz-help">Your company logo for Schema markup</span>
                            </div>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Organization Description</label>
                                <textarea name="organization_description" rows="4" class="clarity-wiz-txt" placeholder="Brief description"><?php echo esc_textarea(get_option('clarity_seo_organization_description', get_bloginfo('description'))); ?></textarea>
                                <span class="clarity-wiz-help">Short description for Schema markup</span>
                            </div>
                        </div>

                        <div class="clarity-wiz-sec">
                            <h3 class="clarity-wiz-sec-title">
                                <span class="dashicons dashicons-phone"></span>
                                Contact Information
                            </h3>
                            <div class="clarity-wiz-row">
                                <div class="clarity-wiz-fld">
                                    <label class="clarity-wiz-lbl">Contact Phone</label>
                                    <input type="tel" name="contact_phone" value="<?php echo esc_attr(get_option('clarity_seo_contact_phone', '')); ?>" class="clarity-wiz-inp" placeholder="+1-234-567-8900">
                                </div>
                                <div class="clarity-wiz-fld">
                                    <label class="clarity-wiz-lbl">Contact Type</label>
                                    <input type="text" name="contact_type" value="<?php echo esc_attr(get_option('clarity_seo_contact_type', 'Customer Service')); ?>" class="clarity-wiz-inp" placeholder="Customer Service">
                                </div>
                            </div>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Social Media Links</label>
                                <input type="text" name="social_links" value="<?php echo esc_attr(get_option('clarity_seo_social_links', '')); ?>" class="clarity-wiz-inp" placeholder="https://facebook.com/yoursite">
                                <span class="clarity-wiz-help">Comma-separated URLs</span>
                            </div>
                        </div>

                        <div class="clarity-wiz-sec">
                            <h3 class="clarity-wiz-sec-title">
                                <span class="dashicons dashicons-location"></span>
                                Local SEO (Optional)
                            </h3>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Business Address</label>
                                <textarea name="local_address" rows="3" class="clarity-wiz-txt" placeholder="123 Main Street, City, State"><?php echo esc_textarea(get_option('clarity_seo_local_address', '')); ?></textarea>
                            </div>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Geo Coordinates</label>
                                <input type="text" name="local_geo" value="<?php echo esc_attr(get_option('clarity_seo_local_geo', '')); ?>" class="clarity-wiz-inp" placeholder="40.7128,-74.0060">
                                <span class="clarity-wiz-help">Latitude, Longitude format</span>
                            </div>
                        </div>

                        <div class="clarity-wiz-sec">
                            <h3 class="clarity-wiz-sec-title">
                                <span class="dashicons dashicons-admin-tools"></span>
                                Advanced Settings
                            </h3>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Google Search Console API Key</label>
                                <input type="text" name="gsc_key" value="<?php echo esc_attr(get_option('clarity_seo_gsc_key', '')); ?>" class="clarity-wiz-inp" placeholder="Enter GSC API key (optional)">
                                <span class="clarity-wiz-help">Optional: For Search Console integration</span>
                            </div>
                            <div class="clarity-wiz-fld">
                                <label class="clarity-wiz-lbl">Auto Generate Image Alt/Titles</label>
                                <select name="auto_image_alt" class="clarity-wiz-sel">
                                    <option value="on" <?php selected(get_option('clarity_seo_auto_image_alt', 'off'), 'on'); ?>>On</option>
                                    <option value="off" <?php selected(get_option('clarity_seo_auto_image_alt', 'off'), 'off'); ?>>Off</option>
                                </select>
                                <span class="clarity-wiz-help">Automatically generate alt text for images</span>
                            </div>
                        </div>

                        <div class="clarity-wiz-sub">
                            <input type="submit" name="clarity_seo_wizard_submit" value="Complete Setup" class="clarity-wiz-btn">
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
}
?>
