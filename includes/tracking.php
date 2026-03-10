<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
// Keyword Tracking: Via GSC Search Analytics API, position history, reports
function clarity_seo_track_keywords() {
    $gsc_access_token = get_option('clarity_seo_gsc_access_token', '');
    $gsc_site_url = get_option('clarity_seo_gsc_site_url', '');
    if (empty($gsc_access_token) || empty($gsc_site_url)) {
        return; // Skip if not configured; no mock in production
    }
    $keywords = get_option('clarity_seo_tracked_keywords', []); // Array from settings, e.g., ['keyword1', 'keyword2']
    $history = get_option('clarity_seo_keyword_history', []);
    $end_date = gmdate('Y-m-d', strtotime('-1 day')); // Yesterday
    $start_date = gmdate('Y-m-d', strtotime('-7 days')); // Last 7 days for average
    foreach ($keywords as $kw) {
        $api_url = "https://www.googleapis.com/webmasters/v3/sites/" . urlencode($gsc_site_url) . "/searchAnalytics/query";
        $body = json_encode([
            'startDate' => $start_date,
            'endDate' => $end_date,
            'dimensions' => ['query'],
            'dimensionFilterGroups' => [
                [
                    'filters' => [
                        [
                            'dimension' => 'query',
                            'operator' => 'equals',
                            'expression' => $kw
                        ]
                    ]
                ]
            ],
            'rowLimit' => 1,
            'aggregationType' => 'byProperty'
        ]);
        $response = wp_remote_post($api_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $gsc_access_token,
                'Content-Type' => 'application/json'
            ],
            'body' => $body
        ]);
        if (is_wp_error($response)) {
            continue;
        }
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        if (isset($data['error'])) {
            continue;
        }
        $row = $data['rows'][0] ?? null;
        $position = $row ? round($row['position'], 1) : 0;
        $impressions = $row ? $row['impressions'] : 0;
        $clicks = $row ? $row['clicks'] : 0;
        $history[$kw][] = [
            'date' => gmdate('Y-m-d'),
            'position' => $position,
            'impressions' => $impressions,
            'clicks' => $clicks
        ];
        // Keep only last 90 entries per keyword (~3 months of weekly data)
        if ( count( $history[$kw] ) > 90 ) {
            $history[$kw] = array_slice( $history[$kw], -90 );
        }
    }
    update_option('clarity_seo_keyword_history', $history);
}
add_action('clarity_seo_email_reports', 'clarity_seo_track_keywords');

// Send reports
function clarity_seo_send_email_reports() {
    $history = get_option('clarity_seo_keyword_history', []);
    if (empty($history)) return;
    $email = get_option('admin_email');
    $subject = __('Weekly SEO Report', 'clarity-seo');
    $message = __('Keyword Positions:', 'clarity-seo') . "\n";
    foreach ($history as $kw => $data) {
        $last = end($data);
        $message .= $kw . ': Position ' . $last['position'] . ', Impressions ' . $last['impressions'] . ', Clicks ' . $last['clicks'] . "\n";
    }
    wp_mail($email, $subject, $message);
}
// Add tracked keywords to settings (add field in settings.php)
?>