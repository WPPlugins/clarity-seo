<?php
/**
 * Database Management
 * Custom tables for better performance
 *
 * @package Clarity_SEO
 * @since 2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Create custom tables on plugin activation
 */
function clarity_seo_create_tables() {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();
    $table_404_logs  = $wpdb->prefix . 'clarity_seo_404_logs';

    $sql = "CREATE TABLE IF NOT EXISTS $table_404_logs (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        url varchar(2048) NOT NULL,
        url_hash varchar(64) NOT NULL,
        referer varchar(2048) DEFAULT NULL,
        user_agent varchar(512) DEFAULT NULL,
        ip_address varchar(45) DEFAULT NULL,
        count int(11) DEFAULT 1,
        first_seen datetime DEFAULT CURRENT_TIMESTAMP,
        last_seen datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY url_hash (url_hash),
        KEY last_seen (last_seen),
        KEY count (count)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    // Store DB version for future migrations
    update_option( 'clarity_seo_db_version', '2.6.0' );

    // Migrate old data from options if exists
    clarity_seo_migrate_404_logs();
}

/**
 * Migrate 404 logs from options table to custom table
 */
function clarity_seo_migrate_404_logs() {
    global $wpdb;

    $old_logs = get_option( 'clarity_seo_404_logs', array() );

    if ( empty( $old_logs ) ) {
        return;
    }

    $table_name = $wpdb->prefix . 'clarity_seo_404_logs';

    foreach ( $old_logs as $log ) {
        if ( ! isset( $log['url'] ) ) {
            continue;
        }

        $url_hash = hash( 'sha256', $log['url'] );
        $time     = isset( $log['time'] ) ? $log['time'] : current_time( 'mysql' );

        $wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
            "INSERT INTO {$table_name} (url, url_hash, referer, user_agent, first_seen, last_seen)
             VALUES (%s, %s, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE
             count = count + 1,
             last_seen = %s",
            $log['url'],
            $url_hash,
            isset( $log['referer'] ) ? $log['referer'] : '',
            '',
            $time,
            $time,
            $time
        ) );
    }

    // Delete old option after migration
    delete_option( 'clarity_seo_404_logs' );
}

/**
 * Log 404 error to custom table
 *
 * @param string $url The 404 URL.
 */
function clarity_seo_log_404( $url ) {
    global $wpdb;

    // Sanitize and limit URL length
    $url = substr( sanitize_text_field( $url ), 0, 2048 );

    // Skip common bot/junk/scanner requests
    $skip_patterns = array( '.map', '.env', '.git', 'wp-login', 'xmlrpc', '.php', 'wp-cron', '.sql', '.bak', '.zip', 'wp-config', '.DS_Store', 'favicon.ico' );
    foreach ( $skip_patterns as $ext ) {
        if ( strpos( $url, $ext ) !== false ) {
            return;
        }
    }

    $table_name = $wpdb->prefix . 'clarity_seo_404_logs';
    $url_hash   = hash( 'sha256', $url );

    $wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        "INSERT INTO {$table_name} (url, url_hash, referer, user_agent, ip_address)
         VALUES (%s, %s, %s, %s, %s)
         ON DUPLICATE KEY UPDATE
         count = count + 1,
         last_seen = CURRENT_TIMESTAMP",
        $url,
        $url_hash,
        wp_get_referer() ? wp_get_referer() : '',
        isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
        isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : ''
    ) );
}

/**
 * Get 404 logs from custom table
 *
 * @param int $limit  Number of logs to retrieve.
 * @param int $offset Offset for pagination.
 * @return array Array of log objects.
 */
function clarity_seo_get_404_logs( $limit = 100, $offset = 0 ) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'clarity_seo_404_logs';

    // Check if table exists
    $table_exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only feature, manual cache flushed via plugin
        $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
    );

    if ( $table_exists !== $table_name ) {
        return array();
    }

    return $wpdb->get_results( $wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        "SELECT * FROM {$table_name} ORDER BY last_seen DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        $limit,
        $offset
    ) );
}

/**
 * Get total count of 404 logs
 *
 * @return int Total count.
 */
function clarity_seo_get_404_count() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'clarity_seo_404_logs';

    $table_exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only feature, manual cache flushed via plugin
        $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )
    );

    if ( $table_exists !== $table_name ) {
        return 0;
    }

    return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
}

/**
 * Clean up old 404 logs
 *
 * @param int $days Keep logs newer than this many days.
 */
function clarity_seo_cleanup_404_logs( $days = 30 ) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'clarity_seo_404_logs';

    $wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        "DELETE FROM {$table_name} WHERE last_seen < DATE_SUB(NOW(), INTERVAL %d DAY)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name is hardcoded, not user input
        $days
    ) );
}

/**
 * Export 404 logs as CSV
 */
function clarity_seo_export_404_csv() {
    if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'clarity_seo_export_404' ) ) {
        wp_die( esc_html__( 'Security check failed', 'clarity-seo' ) );
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized access', 'clarity-seo' ) );
    }

    $logs = clarity_seo_get_404_logs( 1000 );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename="clarity-seo-404-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );

    $output = fopen( 'php://output', 'w' );

    fputcsv( $output, array( 'URL', 'Count', 'First Seen', 'Last Seen', 'Referer', 'User Agent', 'IP' ) );

    $csv_safe = static function ( $value ) {
        $str = (string) $value;
        if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
            return "'" . $str;
        }
        return $str;
    };

    foreach ( $logs as $log ) {
        fputcsv( $output, array(
            $csv_safe( $log->url ),
            (int) $log->count,
            $csv_safe( $log->first_seen ),
            $csv_safe( $log->last_seen ),
            $csv_safe( $log->referer ),
            $csv_safe( $log->user_agent ),
            $csv_safe( $log->ip_address ),
        ) );
    }

    fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- intentional use
    exit;
}
add_action( 'admin_post_clarity_seo_export_404', 'clarity_seo_export_404_csv' );

/**
 * Schedule cleanup of old 404 logs
 */
function clarity_seo_schedule_cleanup() {
    if ( ! wp_next_scheduled( 'clarity_seo_cleanup_404' ) ) {
        wp_schedule_event( time(), 'daily', 'clarity_seo_cleanup_404' );
    }
}
add_action( 'wp', 'clarity_seo_schedule_cleanup' );

add_action( 'clarity_seo_cleanup_404', function () {
    clarity_seo_cleanup_404_logs( 30 );
} );
