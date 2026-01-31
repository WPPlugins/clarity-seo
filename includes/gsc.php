<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

/**
 * GSC Integration – Correct endpoints (still v3 for searchanalytics in 2026)
 * Cache results to respect quotas
 */
function clarity_seo_fetch_gsc_data($access_token, $site_url) {
    if (empty($access_token) || empty($site_url)) {
        return ['error' => 'Access token or site URL missing.'];
    }

    $cache_key = 'clarity_seo_gsc_' . md5($site_url . $access_token);
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    // Correct endpoint for Search Analytics
    $api_url = "https://www.googleapis.com/webmasters/v3/sites/" . urlencode($site_url) . "/searchAnalytics/query";

    $body = json_encode([
        'startDate'  => gmdate('Y-m-d', strtotime('-30 days')),
        'endDate'    => gmdate('Y-m-d', strtotime('-1 day')),
        'dimensions' => ['page'],
        'rowLimit'   => 5,
    ]);

    $response = wp_remote_post($api_url, [
        'headers' => [
            'Authorization' => 'Bearer ' . trim($access_token),
            'Content-Type'  => 'application/json',
        ],
        'body'    => $body,
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) {
        return ['error' => $response->get_error_message()];
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body_data   = wp_remote_retrieve_body($response);
    $data        = json_decode($body_data, true);

    if ($status_code !== 200 || isset($data['error'])) {
        $msg = isset($data['error']['message']) ? $data['error']['message'] : 'HTTP ' . $status_code;
        return ['error' => $msg];
    }

    $result = $data['rows'] ?? ['No data found.'];

    // Cache for 6 hours (quota-friendly)
    set_transient($cache_key, $result, 6 * HOUR_IN_SECONDS);

    return $result;
}

// URL Inspection – this one is correct (v1 path)
function clarity_seo_fetch_gsc_index_status($access_token, $url) {
    $cache_key = 'clarity_seo_gsc_inspect_' . md5($url);
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    $api_url = "https://searchconsole.googleapis.com/v1/urlInspection/index:inspect";

    $body = json_encode([
        'inspectionUrl' => $url,
        'siteUrl'       => get_option('clarity_seo_gsc_site_url', ''),
    ]);

    $response = wp_remote_post($api_url, [
        'headers' => [
            'Authorization' => 'Bearer ' . trim($access_token),
            'Content-Type'  => 'application/json',
        ],
        'body'    => $body,
        'timeout' => 15,
    ]);

    if (is_wp_error($response)) {
        return 'Error: ' . $response->get_error_message();
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    $verdict = $data['inspectionResult']['indexStatusResult']['verdict'] ?? 'Unknown';

    set_transient($cache_key, $verdict, 6 * HOUR_IN_SECONDS);

    return $verdict;
}