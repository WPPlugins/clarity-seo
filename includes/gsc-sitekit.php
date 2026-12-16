<?php
/**
 * GSC data via Google Site Kit — read keyword performance from Site Kit's
 * already-authenticated Search Console module and render it inside Clarity.
 *
 * Uses Site Kit's internal REST endpoint via rest_do_request() so we inherit
 * its OAuth token + property — no separate credentials needed in Clarity.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Is Site Kit installed AND has Search Console property configured?
 */
function clarity_seo_sitekit_gsc_connected() {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    if ( ! is_plugin_active( 'google-site-kit/google-site-kit.php' ) ) {
        return false;
    }
    $sk = get_option( 'googlesitekit_search-console_settings', array() );
    return is_array( $sk ) && ! empty( $sk['propertyID'] );
}

function clarity_seo_sitekit_gsc_property() {
    $sk = get_option( 'googlesitekit_search-console_settings', array() );
    return is_array( $sk ) && ! empty( $sk['propertyID'] ) ? (string) $sk['propertyID'] : '';
}

/**
 * Fetch Search Console data via Site Kit's REST endpoint.
 *
 * @param array $args  ['days'=>28, 'limit'=>10, 'dimensions'=>'query'|'page'|'date']
 * @return array       Rows from GSC: [{keys:[..], clicks, impressions, ctr, position}, ...]
 *                     Empty array on failure or no Site Kit.
 */
function clarity_seo_sitekit_fetch_gsc_data( $args = array() ) {
    $defaults = array(
        'days'       => 28,
        'limit'      => 10,
        'dimensions' => 'query',
        'offset'     => 0, // days back from the standard end_date — used for previous-period comparisons
    );
    $args = array_merge( $defaults, $args );

    if ( ! clarity_seo_sitekit_gsc_connected() ) {
        return array();
    }

    // Cache hits avoid hitting Site Kit / Google API on every dashboard load.
    $cache_key = 'clarity_seo_gsc_' . md5( wp_json_encode( $args ) );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    // GSC has ~2-3 day lag. Offset shifts both endpoints back by N days.
    $offset_days = (int) $args['offset'];
    $end_date    = gmdate( 'Y-m-d', strtotime( '-' . ( 3 + $offset_days ) . ' days' ) );
    $start_date  = gmdate( 'Y-m-d', strtotime( '-' . ( $args['days'] + 3 + $offset_days ) . ' days' ) );

    $request = new WP_REST_Request( 'GET', '/google-site-kit/v1/modules/search-console/data/searchanalytics' );
    $request->set_param( 'startDate',  $start_date );
    $request->set_param( 'endDate',    $end_date );
    $request->set_param( 'dimensions', $args['dimensions'] );
    $request->set_param( 'limit',      $args['limit'] );

    $response = rest_do_request( $request );
    if ( is_wp_error( $response ) || $response->is_error() ) {
        set_transient( $cache_key, array(), 30 * MINUTE_IN_SECONDS );
        return array();
    }

    $data = $response->get_data();
    if ( ! is_array( $data ) ) {
        $data = array();
    }

    // Cache for 6 hours — GSC data updates daily, hourly refresh is overkill.
    set_transient( $cache_key, $data, 6 * HOUR_IN_SECONDS );
    return $data;
}

/**
 * Compute 28-day totals + top keyword from GSC. Returns associative array
 * or null if not connected. Used by the dashboard MINI card.
 */
function clarity_seo_get_gsc_summary() {
    if ( ! clarity_seo_sitekit_gsc_connected() ) {
        return null;
    }
    $rows = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => 28, 'limit' => 5, 'dimensions' => 'query' ) );
    $clicks = 0; $impressions = 0; $top_kw = '';
    foreach ( $rows as $r ) {
        $clicks      += isset( $r['clicks'] ) ? (float) $r['clicks'] : 0;
        $impressions += isset( $r['impressions'] ) ? (float) $r['impressions'] : 0;
        if ( ! $top_kw && ! empty( $r['keys'][0] ) ) $top_kw = $r['keys'][0];
    }
    return array(
        'clicks'      => (int) $clicks,
        'impressions' => (int) $impressions,
        'top_keyword' => $top_kw,
        'property'    => clarity_seo_sitekit_gsc_property(),
    );
}

/**
 * Render the COMPACT GSC summary card for the Clarity dashboard. Two stats +
 * top keyword + "View all keywords →" link to the GSC settings tab.
 */
function clarity_seo_render_gsc_mini_card() {
    if ( ! clarity_seo_sitekit_gsc_connected() ) return;
    $s = clarity_seo_get_gsc_summary();
    if ( ! $s ) return;
    $tab_url = admin_url( 'admin.php?page=clarity-seo-settings#gsc' );
    ?>
    <a href="<?php echo esc_url( $tab_url ); ?>" class="clarity-card" style="text-decoration:none;color:inherit;display:block;transition:transform .15s,box-shadow .15s;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
            <h2 style="margin:0;font-size:15px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;">
                <svg width="16" height="16" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                <?php esc_html_e( 'Search performance (28d)', 'clarity-seo' ); ?>
            </h2>
            <span style="color:#4F46E5;font-size:12px;font-weight:600;"><?php esc_html_e( 'View all →', 'clarity-seo' ); ?></span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#4F46E5;"><?php esc_html_e( 'Clicks', 'clarity-seo' ); ?></div>
                <div style="font-size:22px;font-weight:800;color:#0F0820;line-height:1.1;margin-top:2px;"><?php echo esc_html( number_format_i18n( $s['clicks'] ) ); ?></div>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#047857;"><?php esc_html_e( 'Impressions', 'clarity-seo' ); ?></div>
                <div style="font-size:22px;font-weight:800;color:#0F0820;line-height:1.1;margin-top:2px;"><?php echo esc_html( number_format_i18n( $s['impressions'] ) ); ?></div>
            </div>
            <div style="min-width:0;">
                <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#6B7280;"><?php esc_html_e( 'Top keyword', 'clarity-seo' ); ?></div>
                <div style="font-size:14px;font-weight:600;color:#0F0820;line-height:1.2;margin-top:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo esc_attr( $s['top_keyword'] ); ?>"><?php echo esc_html( $s['top_keyword'] ?: '—' ); ?></div>
            </div>
        </div>
    </a>
    <?php
}

/**
 * Render the FULL GSC keyword table — top 10 keywords, totals, deep links.
 * Used inside the Settings page's GSC tab.
 */
/**
 * Render the multi-section GSC sub-dashboard inside Settings → Search Console.
 * Pill-tabs: Overview · Keywords · Pages · Countries · Rank tracker (Pro).
 */
function clarity_seo_render_gsc_subdashboard() {
    if ( ! clarity_seo_sitekit_gsc_connected() ) return;
    $prop = clarity_seo_sitekit_gsc_property();

    // Date-range pills. Allowed: 7, 28, 90, 180, 365, 480 (~16 months, GSC max).
    $allowed = array( 7, 28, 90, 180, 365, 480 );
    $range   = isset( $_GET['gsc_days'] ) ? (int) $_GET['gsc_days'] : 28; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change
    if ( ! in_array( $range, $allowed, true ) ) { $range = 28; }
    $range_labels = array( 7 => '7d', 28 => '28d', 90 => '3m', 180 => '6m', 365 => '12m', 480 => '16m' );

    // Fetch each dataset for the chosen range.
    $keywords  = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => $range, 'limit' => 10, 'dimensions' => 'query' ) );
    $pages     = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => $range, 'limit' => 10, 'dimensions' => 'page' ) );
    $countries = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => $range, 'limit' => 10, 'dimensions' => 'country' ) );
    // Time-series (per-day) for the chart — bucket size adapts to range length.
    $series    = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => $range, 'limit' => 500, 'dimensions' => 'date' ) );
    // Previous-period series (same length, offset by $range days). Used for delta arrows.
    $series_prev = clarity_seo_sitekit_fetch_gsc_data( array( 'days' => $range, 'limit' => 500, 'dimensions' => 'date', 'offset' => $range ) );
    // Sort series chronologically (Site Kit returns by row count desc otherwise).
    usort( $series, function( $a, $b ) {
        $ad = $a['keys'][0] ?? ''; $bd = $b['keys'][0] ?? ''; return strcmp( $ad, $bd );
    } );

    $sum_series = function( $rows ) {
        $t = array( 'clicks' => 0, 'impressions' => 0, 'position_sum' => 0, 'position_n' => 0 );
        foreach ( $rows as $r ) {
            $t['clicks']      += (float) ( $r['clicks'] ?? 0 );
            $t['impressions'] += (float) ( $r['impressions'] ?? 0 );
            if ( isset( $r['position'] ) ) { $t['position_sum'] += (float) $r['position']; $t['position_n']++; }
        }
        $t['ctr']      = $t['impressions'] > 0 ? ( $t['clicks'] / $t['impressions'] ) * 100 : 0;
        $t['avg_pos']  = $t['position_n'] ? $t['position_sum'] / $t['position_n'] : 0;
        return $t;
    };
    $totals       = $sum_series( $series );
    $prev_totals  = $sum_series( $series_prev );
    $avg_position = $totals['avg_pos'];
    $ctr          = $totals['ctr'];

    $gsc_external = 'https://search.google.com/search-console/performance/search-analytics?resource_id=' . urlencode( $prop );
    ?>
    <div class="clarity-card clarity-gsc-dashboard" style="padding:24px 26px;">
        <!-- Pills sub-nav -->
        <nav class="clarity-gsc-pills" style="display:flex;flex-wrap:wrap;gap:4px;padding:5px;background:#F3F4F6;border-radius:10px;margin-bottom:20px;">
            <a href="#gsc-overview"  data-gsc-pill="overview"  class="is-active"><?php esc_html_e( 'Overview', 'clarity-seo' ); ?></a>
            <a href="#gsc-keywords"  data-gsc-pill="keywords"><?php esc_html_e( 'Keywords', 'clarity-seo' ); ?></a>
            <a href="#gsc-pages"     data-gsc-pill="pages"><?php esc_html_e( 'Pages', 'clarity-seo' ); ?></a>
            <a href="#gsc-countries" data-gsc-pill="countries"><?php esc_html_e( 'Countries', 'clarity-seo' ); ?></a>
            <a href="#gsc-ranktracker" data-gsc-pill="ranktracker"><?php esc_html_e( 'Rank tracker', 'clarity-seo' ); ?></a>
        </nav>

        <!-- Overview -->
        <div class="gsc-subtab-panel is-active" id="gsc-overview">
            <!-- Range pills -->
            <div class="clarity-gsc-range" style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:14px;">
                <?php
                $base = remove_query_arg( 'gsc_days' );
                foreach ( $range_labels as $days => $label ) :
                    $url = add_query_arg( 'gsc_days', $days, $base ) . '#gsc';
                    $is  = ( $range === $days );
                ?>
                    <a href="<?php echo esc_url( $url ); ?>" style="padding:6px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;background:<?php echo $is ? '#0F0820' : '#F3F4F6'; ?>;color:<?php echo $is ? '#FFFFFF' : '#475569'; ?>;transition:all .15s;"><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </div>

            <!-- Stat cards with vs-previous-period deltas -->
            <div style="display:grid;grid-template-columns:repeat(4, 1fr);gap:12px;margin-bottom:18px;">
                <?php clarity_seo_render_gsc_stat_card( __( 'Clicks', 'clarity-seo' ), number_format_i18n( (int) $totals['clicks'] ), '#4F46E5', '#EEF2FF', '#C7D2FE', clarity_seo_gsc_delta( $totals['clicks'], $prev_totals['clicks'] ) ); ?>
                <?php clarity_seo_render_gsc_stat_card( __( 'Impressions', 'clarity-seo' ), number_format_i18n( (int) $totals['impressions'] ), '#047857', '#ECFDF5', '#A7F3D0', clarity_seo_gsc_delta( $totals['impressions'], $prev_totals['impressions'] ) ); ?>
                <?php clarity_seo_render_gsc_stat_card( __( 'CTR', 'clarity-seo' ), number_format_i18n( $ctr, 2 ) . '%', '#D97706', '#FFFBEB', '#FDE68A', clarity_seo_gsc_delta( $ctr, $prev_totals['ctr'] ) ); ?>
                <?php clarity_seo_render_gsc_stat_card( __( 'Avg position', 'clarity-seo' ), number_format_i18n( $avg_position, 1 ), '#6B7280', '#F3F4F6', '#D1D5DB', clarity_seo_gsc_delta( $avg_position, $prev_totals['avg_pos'], true ) ); ?>
            </div>

            <!-- SVG chart -->
            <?php clarity_seo_render_gsc_chart( $series ); ?>

            <p style="margin:14px 0 0;color:#6B7280;font-size:13px;line-height:1.55;">
                <?php /* translators: %1$s, %2$s = dynamic value */ ?>
                <?php printf( esc_html__( 'Live Search Console data for property %s — last %s.', 'clarity-seo' ), '<code style="background:#F3F4F6;padding:2px 6px;border-radius:4px;font-size:12px;">' . esc_html( $prop ) . '</code>', esc_html( $range_labels[ $range ] ) ); ?>
                <a href="<?php echo esc_url( $gsc_external ); ?>" target="_blank" rel="noopener" style="color:#4F46E5;font-weight:600;text-decoration:none;margin-left:6px;"><?php esc_html_e( 'Open in GSC →', 'clarity-seo' ); ?></a>
            </p>
        </div>

        <!-- Keywords -->
        <div class="gsc-subtab-panel" id="gsc-keywords" style="display:none;">
            <?php clarity_seo_render_gsc_data_table( $keywords, __( 'Keyword', 'clarity-seo' ), 'query' ); ?>
        </div>

        <!-- Pages -->
        <div class="gsc-subtab-panel" id="gsc-pages" style="display:none;">
            <?php clarity_seo_render_gsc_data_table( $pages, __( 'Page', 'clarity-seo' ), 'page' ); ?>
        </div>

        <!-- Countries -->
        <div class="gsc-subtab-panel" id="gsc-countries" style="display:none;">
            <?php clarity_seo_render_gsc_data_table( $countries, __( 'Country', 'clarity-seo' ), 'country' ); ?>
        </div>

        <!-- Rank Tracker (real free implementation) -->
        <div class="gsc-subtab-panel" id="gsc-ranktracker" style="display:none;">
            <?php if ( function_exists( 'clarity_seo_render_rank_tracker' ) ) clarity_seo_render_rank_tracker(); ?>
        </div>

        <!-- Note + GSC deep link -->
        <p style="margin:20px 0 0;padding-top:14px;border-top:1px solid #F3F4F6;font-size:11px;color:#9CA3AF;">
            <?php esc_html_e( 'Data via Google Site Kit · cached 6h · GSC reports lag 2–3 days.', 'clarity-seo' ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=googlesitekit-search-console' ) ); ?>" style="margin-left:6px;color:#6B7280;text-decoration:underline;"><?php esc_html_e( 'Site Kit dashboard', 'clarity-seo' ); ?></a>
        </p>
    </div>

    <style>
        .clarity-gsc-pills a {
            flex: 0 1 auto; padding: 8px 14px; border-radius: 7px;
            color: #475569; font-weight: 600; font-size: 13px;
            text-decoration: none; transition: all .15s;
            display: inline-flex; align-items: center;
        }
        .clarity-gsc-pills a:hover { background: rgba(255,255,255,.6); color: #0F0820; }
        .clarity-gsc-pills a.is-active { background: #FFFFFF; color: #0F0820; box-shadow: 0 1px 3px rgba(15,8,32,0.1); }
    </style>
    <script>
    (function(){
        var nav = document.querySelector('.clarity-gsc-pills');
        if (!nav) return;
        nav.addEventListener('click', function(e){
            var a = e.target.closest('a[data-gsc-pill]');
            if (!a) return; e.preventDefault();
            var id = a.dataset.gscPill;
            nav.querySelectorAll('a').forEach(function(x){ x.classList.toggle('is-active', x.dataset.gscPill === id); });
            document.querySelectorAll('.gsc-subtab-panel').forEach(function(p){
                p.style.display = p.id === 'gsc-' + id ? 'block' : 'none';
            });
        });
    })();
    </script>
    <?php
}

/**
 * Render a dual-line SVG chart (clicks + impressions over time) from the
 * per-day series. Pure inline SVG — no Chart.js, no canvas, no extra requests.
 *
 * @param array $series  Rows from GSC, each with keys=[YYYY-MM-DD], clicks, impressions.
 */
function clarity_seo_render_gsc_chart( $series ) {
    if ( count( $series ) < 2 ) {
        echo '<div style="padding:20px;text-align:center;color:#9CA3AF;font-size:13px;background:#F9FAFB;border:1px dashed #E5E7EB;border-radius:10px;">' . esc_html__( 'Not enough data to chart yet.', 'clarity-seo' ) . '</div>';
        return;
    }
    $w = 800; $h = 220; $pad_l = 44; $pad_r = 14; $pad_t = 16; $pad_b = 28;
    $iw = $w - $pad_l - $pad_r; $ih = $h - $pad_t - $pad_b;
    $n  = count( $series );

    $max_c = 0; $max_i = 0;
    foreach ( $series as $r ) {
        $max_c = max( $max_c, (float) ( $r['clicks'] ?? 0 ) );
        $max_i = max( $max_i, (float) ( $r['impressions'] ?? 0 ) );
    }
    $max_c = max( 1, $max_c );
    $max_i = max( 1, $max_i );

    $pts_c = array();
    $pts_i = array();
    foreach ( $series as $idx => $r ) {
        $x = $pad_l + ( $n === 1 ? $iw / 2 : ( $idx / ( $n - 1 ) ) * $iw );
        $yc = $pad_t + $ih - ( (float) ( $r['clicks'] ?? 0 ) / $max_c ) * $ih;
        $yi = $pad_t + $ih - ( (float) ( $r['impressions'] ?? 0 ) / $max_i ) * $ih;
        $pts_c[] = sprintf( '%.1f,%.1f', $x, $yc );
        $pts_i[] = sprintf( '%.1f,%.1f', $x, $yi );
    }
    $line_c = implode( ' ', $pts_c );
    $line_i = implode( ' ', $pts_i );
    $area_c = $line_c . sprintf( ' %.1f,%.1f %.1f,%.1f', $pad_l + $iw, $pad_t + $ih, $pad_l, $pad_t + $ih );
    $area_i = $line_i . sprintf( ' %.1f,%.1f %.1f,%.1f', $pad_l + $iw, $pad_t + $ih, $pad_l, $pad_t + $ih );

    // X-axis labels: 4 evenly-spaced dates.
    $labels = array();
    $label_count = min( 6, $n );
    for ( $i = 0; $i < $label_count; $i++ ) {
        $idx = (int) round( $i * ( $n - 1 ) / max( 1, $label_count - 1 ) );
        if ( ! isset( $series[ $idx ]['keys'][0] ) ) continue;
        $d = $series[ $idx ]['keys'][0];
        $ts = strtotime( $d );
        $labels[] = array(
            'x'    => $pad_l + ( $n === 1 ? $iw / 2 : ( $idx / ( $n - 1 ) ) * $iw ),
            'text' => $ts ? gmdate( $n > 60 ? 'M Y' : 'M j', $ts ) : $d,
        );
    }
    ?>
    <div class="clarity-gsc-chart" style="background:#FFFFFF;border:1px solid #E5E7EB;border-radius:10px;padding:14px 16px;margin-bottom:6px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
            <div style="display:flex;gap:18px;font-size:11px;color:#475569;">
                <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:12px;height:3px;background:#6366F1;border-radius:2px;"></span><?php esc_html_e( 'Clicks', 'clarity-seo' ); ?></span>
                <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:12px;height:3px;background:#10B981;border-radius:2px;"></span><?php esc_html_e( 'Impressions', 'clarity-seo' ); ?></span>
            </div>
            <?php /* translators: %d = dynamic value */ ?>
            <span style="font-size:11px;color:#9CA3AF;"><?php echo esc_html( sprintf( esc_html__( '%d days', 'clarity-seo' ), $n ) ); ?></span>
        </div>
        <svg viewBox="0 0 <?php echo esc_html($w); ?> <?php echo esc_html($h); ?>" preserveAspectRatio="none" style="width:100%;height:220px;display:block;" xmlns="http://www.w3.org/2000/svg">
            <!-- Y-axis grid -->
            <?php for ( $g = 0; $g <= 4; $g++ ) :
                $yg = $pad_t + ( $g / 4 ) * $ih;
                $val_c = number_format_i18n( $max_c * ( 1 - $g / 4 ) );
            ?>
                <line x1="<?php echo esc_attr($pad_l); ?>" y1="<?php echo esc_attr($yg); ?>" x2="<?php echo esc_attr($w - $pad_r); ?>" y2="<?php echo esc_attr($yg); ?>" stroke="#F3F4F6" stroke-width="1"/>
                <text x="<?php echo esc_attr($pad_l - 6); ?>" y="<?php echo $yg + 4; ?>" text-anchor="end" font-size="10" fill="#9CA3AF" font-family="-apple-system,BlinkMacSystemFont,sans-serif"><?php echo esc_html( $val_c ); ?></text>
            <?php endfor; ?>

            <!-- Impressions area + line (green, behind) -->
            <polygon points="<?php echo esc_attr( $area_i ); ?>" fill="rgba(16,185,129,0.12)" />
            <polyline points="<?php echo esc_attr( $line_i ); ?>" fill="none" stroke="#10B981" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>

            <!-- Clicks area + line (indigo, front) -->
            <polygon points="<?php echo esc_attr( $area_c ); ?>" fill="rgba(99,102,241,0.16)" />
            <polyline points="<?php echo esc_attr( $line_c ); ?>" fill="none" stroke="#6366F1" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>

            <!-- X-axis labels -->
            <?php foreach ( $labels as $lab ) : ?>
                <text x="<?php echo esc_attr($lab['x']); ?>" y="<?php echo esc_attr($h - 8); ?>" text-anchor="middle" font-size="10" fill="#9CA3AF" font-family="-apple-system,BlinkMacSystemFont,sans-serif"><?php echo esc_html( $lab['text'] ); ?></text>
            <?php endforeach; ?>
        </svg>
    </div>
    <?php
}

function clarity_seo_render_gsc_stat_card( $label, $value, $color, $bg, $border, $delta = null ) {
    ?>
    <div style="background:<?php echo esc_attr( $bg ); ?>;border:1px solid <?php echo esc_attr( $border ); ?>;border-radius:10px;padding:14px 16px;">
        <div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:<?php echo esc_attr( $color ); ?>;"><?php echo esc_html( $label ); ?></div>
        <div style="font-size:22px;font-weight:800;color:#0F0820;line-height:1.1;margin-top:4px;font-variant-numeric:tabular-nums;"><?php echo esc_html( $value ); ?></div>
        <?php if ( is_array( $delta ) && isset( $delta['html'] ) ) echo $delta['html']; // already escaped ?>
    </div>
    <?php
}

/**
 * Compute a period-over-period delta with arrow + color.
 * @param float $current
 * @param float $previous
 * @param bool  $lower_is_better  Avg position is better when lower → invert colors.
 * @return array{html:string,pct:float,direction:string}
 */
function clarity_seo_gsc_delta( $current, $previous, $lower_is_better = false ) {
    $pct = 0;
    if ( $previous > 0 ) {
        $pct = ( ( $current - $previous ) / $previous ) * 100;
    } elseif ( $current > 0 ) {
        $pct = 100;
    }
    if ( $previous == 0 && $current == 0 ) {
        return array(
            'html'      => '<div style="font-size:11px;color:#9CA3AF;margin-top:6px;font-weight:500;">' . esc_html__( 'no prior data', 'clarity-seo' ) . '</div>',
            'pct'       => 0,
            'direction' => 'flat',
        );
    }

    $up        = $pct > 0.5;
    $down      = $pct < -0.5;
    $is_good   = $lower_is_better ? $down : $up;
    $direction = $up ? 'up' : ( $down ? 'down' : 'flat' );
    $color     = 'flat' === $direction ? '#9CA3AF' : ( $is_good ? '#10B981' : '#EF4444' );
    $arrow     = $up ? '↑' : ( $down ? '↓' : '–' );
    $pct_abs   = abs( $pct );

    return array(
        'html'      => sprintf(
            '<div style="font-size:11px;color:%s;margin-top:6px;font-weight:700;">%s %s%% <span style="color:#9CA3AF;font-weight:500;">%s</span></div>',
            esc_attr( $color ),
            esc_html( $arrow ),
            esc_html( number_format_i18n( $pct_abs, $pct_abs < 10 ? 1 : 0 ) ),
            esc_html__( 'vs prev', 'clarity-seo' )
        ),
        'pct'       => $pct,
        'direction' => $direction,
    );
}

function clarity_seo_render_gsc_data_table( $rows, $dim_label, $dim_kind ) {
    if ( empty( $rows ) ) {
        echo '<div style="padding:24px;text-align:center;color:#6B7280;font-size:13px;background:#F9FAFB;border-radius:8px;">' . esc_html__( 'No data yet — Search Console has a 2–3 day reporting lag.', 'clarity-seo' ) . '</div>';
        return;
    }
    ?>
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
            <tr style="border-bottom:1px solid #E5E7EB;">
                <th style="text-align:left;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;"><?php echo esc_html( $dim_label ); ?></th>
                <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:80px;"><?php esc_html_e( 'Clicks', 'clarity-seo' ); ?></th>
                <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:110px;"><?php esc_html_e( 'Impressions', 'clarity-seo' ); ?></th>
                <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:80px;"><?php esc_html_e( 'CTR', 'clarity-seo' ); ?></th>
                <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:90px;"><?php esc_html_e( 'Position', 'clarity-seo' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $rows as $r ) :
                $key = $r['keys'][0] ?? '—';
                $cl  = (float) ( $r['clicks'] ?? 0 );
                $imp = (float) ( $r['impressions'] ?? 0 );
                $pos = (float) ( $r['position'] ?? 0 );
                $ctr = $imp > 0 ? ( $cl / $imp ) * 100 : 0;
                $pos_color = $pos <= 10 ? '#047857' : ( $pos <= 20 ? '#D97706' : '#6B7280' );
                $display = $key;
                if ( 'page' === $dim_kind && filter_var( $key, FILTER_VALIDATE_URL ) ) {
                    $display = '<a href="' . esc_url( $key ) . '" target="_blank" rel="noopener" style="color:#0F0820;text-decoration:none;font-weight:500;">' . esc_html( wp_parse_url( $key, PHP_URL_PATH ) ?: $key ) . '</a>';
                } else {
                    $display = '<span style="color:#0F0820;font-weight:500;">' . esc_html( $key ) . '</span>';
                }
            ?>
                <tr style="border-bottom:1px solid #F3F4F6;">
                    <td style="padding:10px 6px;max-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo $display; // already escaped above ?></td>
                    <td style="padding:10px 6px;text-align:right;color:#0F0820;font-variant-numeric:tabular-nums;font-weight:600;"><?php echo esc_html( number_format_i18n( $cl ) ); ?></td>
                    <td style="padding:10px 6px;text-align:right;color:#475569;font-variant-numeric:tabular-nums;"><?php echo esc_html( number_format_i18n( $imp ) ); ?></td>
                    <td style="padding:10px 6px;text-align:right;color:#475569;font-variant-numeric:tabular-nums;"><?php echo esc_html( number_format_i18n( $ctr, 1 ) ); ?>%</td>
                    <td style="padding:10px 6px;text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:<?php echo esc_attr( $pos_color ); ?>;"><?php echo esc_html( number_format_i18n( $pos, 1 ) ); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

/* clarity_seo_render_gsc_keyword_widget() removed — superseded by
 * clarity_seo_render_gsc_subdashboard() which has tabs (Overview/Keywords/
 * Pages/Countries/Rank tracker) and shares the data-table renderer. */
