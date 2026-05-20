<?php
/**
 * Advanced Redirect Manager
 * Handles 301 redirects with regex support and 404 logging
 *
 * @package Clarity_SEO
 * @since 2.0.0
 * @updated 2.3.0 - Uses custom table for 404 logs
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handle redirects and log 404s
 */
function clarity_seo_handle_redirects() {
    if (!is_404()) {
        return;
    }

    if (!isset($_SERVER['REQUEST_URI'])) {
        return;
    }

    $current_url = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']));

    // Log 404 to custom table
    clarity_seo_log_404($current_url);

    // Check for redirects
    $redirects = get_option('clarity_seo_redirects', []);

    foreach ($redirects as $from => $to) {
        $matched = false;

        // Check if pattern looks like regex
        $is_regex = (strpos($from, '*') !== false || strpos($from, '(') !== false || strpos($from, '[') !== false);

        if ($is_regex) {
            // Sanitize and validate regex pattern
            $pattern = str_replace(['*', '#'], ['.*', '\\#'], $from);
            $pattern = '#^' . $pattern . '$#';

            // Test if regex is valid before using it
            $is_valid = @preg_match($pattern, '') !== false;
            
            if (!$is_valid) {
                // Log invalid regex for admin to fix
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('Clarity SEO: Invalid regex pattern: ' . $from); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug logging gated by WP_DEBUG
                }
                continue;
            }

            if (preg_match($pattern, $current_url)) {
                $matched = true;
            }
        } else {
            // Simple string comparison (faster and safer)
            if ($from === $current_url) {
                $matched = true;
            }
        }

        if ($matched) {
            wp_safe_redirect($to, 301);
            exit;
        }
    }
}

/**
 * 404 Monitor admin page callback
 */
function clarity_seo_404_callback() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Unauthorized access', 'clarity-seo'));
    }

    // Handle bulk actions
    if (isset($_POST['action']) && 'clear_all' === $_POST['action']) {
        check_admin_referer('clarity_seo_404_actions');
        global $wpdb;
        $table_name = $wpdb->prefix . 'clarity_seo_404_logs';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is constructed from wpdb prefix
        $wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        echo '<div class="notice notice-success"><p>' . esc_html__('All 404 logs cleared.', 'clarity-seo') . '</p></div>';
    }

    $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
    $per_page = 50;
    $offset = ($page - 1) * $per_page;
    
    $logs = clarity_seo_get_404_logs($per_page, $offset);
    
    $total_items = clarity_seo_get_404_count();
    $total_pages = ceil($total_items / $per_page);
    
    ?>
    <div class="wrap">
        <?php clarity_seo_render_admin_header( __( '404 Monitor', 'clarity-seo' ), __( 'Track broken URLs and create 301 redirects with regex support.', 'clarity-seo' ) ); ?>
        
        <?php if (!empty($logs)) : ?>
            <div class="tablenav top">
                <div class="alignleft actions">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                        <input type="hidden" name="action" value="clarity_seo_export_404">
                        <?php wp_nonce_field('clarity_seo_export_404'); ?>
                        <?php submit_button(__('Export CSV', 'clarity-seo'), 'secondary', 'export', false); ?>
                    </form>
                    
                    <form method="post" style="display:inline; margin-left:10px;">
                        <input type="hidden" name="action" value="clear_all">
                        <?php wp_nonce_field('clarity_seo_404_actions'); ?>
                        <?php submit_button(__('Clear All', 'clarity-seo'), 'delete', 'clear', false, ['onclick' => 'return confirm("' . esc_js(__('Are you sure?', 'clarity-seo')) . '");']); ?>
                    </form>
                </div>
                
                <?php if ($total_pages > 1) : ?>
                    <div class="tablenav-pages">
                        <?php /* translators: %s = dynamic value */ ?>
                        <span class="displaying-num"><?php echo esc_html( sprintf(esc_html__('%s items', 'clarity-seo'), number_format_i18n($total_items)) ); ?></span>
                        <?php
                        echo wp_kses_post(paginate_links([
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => __('&laquo;', 'clarity-seo'),
                            'next_text' => __('&raquo;'),
                            'total' => $total_pages,
                            'current' => $page,
                        ]));
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('URL', 'clarity-seo'); ?></th>
                        <th width="80"><?php esc_html_e('Count', 'clarity-seo'); ?></th>
                        <th width="150"><?php esc_html_e('First Seen', 'clarity-seo'); ?></th>
                        <th width="150"><?php esc_html_e('Last Seen', 'clarity-seo'); ?></th>
                        <th><?php esc_html_e('Referer', 'clarity-seo'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log) : ?>
                        <tr>
                            <td>
                                <code><?php echo esc_html($log->url); ?></code>
                            </td>
                            <td>
                                <span class="badge"><?php echo esc_html($log->count); ?></span>
                            </td>
                            <td><?php echo esc_html($log->first_seen); ?></td>
                            <td><?php echo esc_html($log->last_seen); ?></td>
                            <td>
                                <?php if (!empty($log->referer)) : ?>
                                    <a href="<?php echo esc_url($log->referer); ?>" target="_blank">
                                        <?php echo esc_html(wp_trim_words($log->referer, 5, '...')); ?>
                                    </a>
                                <?php else : ?>
                                    <em><?php esc_html_e('Direct', 'clarity-seo'); ?></em>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <style>
                .badge {
                    background: #2271b1;
                    color: white;
                    padding: 3px 8px;
                    border-radius: 3px;
                    font-size: 12px;
                    font-weight: bold;
                }
            </style>
        <?php else : ?>
            <p><?php esc_html_e('No 404 errors logged yet.', 'clarity-seo'); ?></p>
        <?php endif; ?>
    </div>
    <?php
}
