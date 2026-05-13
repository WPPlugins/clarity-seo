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
        .clarity-set-badge { background: #F5F3FF; color: #7C3AED; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; }
        .clarity-set-wrap { max-width: 1000px; margin: 0 auto; padding: 0 40px 40px; }
        .clarity-set-sec { background: white; border-radius: 16px; padding: 40px; margin-bottom: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 2px solid #F3F4F6; }
        .clarity-set-sec h2 { display: flex; align-items: center; gap: 14px; margin: 0 0 32px 0; padding-bottom: 24px; border-bottom: 2px solid #F3F4F6; font-size: 22px; font-weight: 700; color: #111827; }
        .clarity-set-sec h2 .dashicons { font-size: 28px; width: 28px; height: 28px; color: #7C3AED; }
        .clarity-set-fld { margin-bottom: 28px; }
        .clarity-set-fld:last-child { margin-bottom: 0; }
        .clarity-set-lbl { display: block; font-weight: 600; color: #111827; margin-bottom: 12px; font-size: 15px; }
        .clarity-set-inp, .clarity-set-txt, .clarity-set-sel { display: block; width: 100%; padding: 14px 18px; border: 2px solid #D1D5DB; border-radius: 10px; font-size: 15px; font-family: inherit; background: white; box-sizing: border-box; transition: all 0.2s; }
        .clarity-set-inp:focus, .clarity-set-txt:focus, .clarity-set-sel:focus { outline: none; border-color: #7C3AED; box-shadow: 0 0 0 4px rgba(124,58,237,0.15); }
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
    <div class="clarity-set-page">
        <div class="clarity-set-head">
            <div class="clarity-set-head-inner">
                <div class="clarity-set-logo">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" fill="#7C3AED" opacity="0.1"/><circle cx="20" cy="20" r="12" fill="#7C3AED" opacity="0.3"/><circle cx="20" cy="20" r="7" fill="#7C3AED"/></svg>
                    <h1>Settings</h1>
                </div>
                <span class="clarity-set-badge">v<?php echo esc_html( CLARITY_SEO_VERSION ); ?></span>
            </div>
        </div>
        <div class="clarity-set-wrap">
            <form method="post">
                <?php wp_nonce_field('clarity_seo_settings_nonce'); ?>
                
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

                <div class="clarity-set-sec">
                    <h2><span class="dashicons dashicons-chart-line"></span>Google Search Console</h2>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Access Token</label>
                        <input type="text" name="gsc_access_token" value="<?php echo esc_attr($gsc_token); ?>" class="clarity-set-inp">
                    </div>
                    <div class="clarity-set-fld">
                        <label class="clarity-set-lbl">Site URL</label>
                        <input type="text" name="gsc_site_url" value="<?php echo esc_attr($gsc_site); ?>" class="clarity-set-inp" placeholder="sc-domain:example.com">
                        <span class="clarity-set-help">Format: sc-domain:example.com</span>
                    </div>
                </div>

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

                <div class="clarity-set-save">
                    <input type="submit" name="submit" value="Save All Settings" class="clarity-set-btn">
                </div>
            </form>
        </div>
    </div>
    <?php
}
?>
