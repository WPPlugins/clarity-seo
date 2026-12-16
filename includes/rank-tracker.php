<?php
/**
 * Free rank tracker — users add up to 5 keywords, daily cron pulls the
 * average position for each from Site Kit's GSC data, stores 30 days of
 * history, and renders a sparkline per keyword.
 *
 * Free tier: 5 keywords, 30-day history, daily refresh.
 * Pro adds: 100 keywords, 12-month history, hourly refresh, AI alerts,
 *           competitor tracking.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const CLARITY_SEO_RANK_FREE_LIMIT   = 5;
const CLARITY_SEO_RANK_HISTORY_DAYS = 30;

function clarity_seo_get_tracked_keywords() {
    $stored = get_option( 'clarity_seo_rank_keywords', array() );
    if ( ! is_array( $stored ) ) $stored = array();
    return array_values( array_filter( array_map( 'trim', $stored ) ) );
}

function clarity_seo_get_rank_history() {
    $h = get_option( 'clarity_seo_rank_history', array() );
    return is_array( $h ) ? $h : array();
}

function clarity_seo_save_tracked_keywords( $list ) {
    $list = array_slice( array_values( array_filter( array_map( 'sanitize_text_field', $list ) ) ), 0, CLARITY_SEO_RANK_FREE_LIMIT );
    update_option( 'clarity_seo_rank_keywords', $list );
}

/**
 * Daily cron — fetch position for each tracked keyword from Site Kit GSC
 * and append to history.
 */
function clarity_seo_rank_cron() {
    if ( ! function_exists( 'clarity_seo_sitekit_gsc_connected' ) || ! clarity_seo_sitekit_gsc_connected() ) {
        return;
    }
    $keywords = clarity_seo_get_tracked_keywords();
    if ( empty( $keywords ) ) return;

    $history = clarity_seo_get_rank_history();
    $today   = gmdate( 'Y-m-d' );

    // Pull last 7 days of query data (more accurate than 1 day; GSC has lag).
    $rows = clarity_seo_sitekit_fetch_gsc_data( array(
        'days'       => 7,
        'limit'      => 500,
        'dimensions' => 'query',
    ) );

    $positions = array();
    foreach ( $rows as $r ) {
        $kw = isset( $r['keys'][0] ) ? strtolower( $r['keys'][0] ) : '';
        if ( $kw ) {
            $positions[ $kw ] = array(
                'position'    => (float) ( $r['position'] ?? 0 ),
                'clicks'      => (int) ( $r['clicks'] ?? 0 ),
                'impressions' => (int) ( $r['impressions'] ?? 0 ),
            );
        }
    }

    foreach ( $keywords as $kw ) {
        $k = strtolower( $kw );
        if ( ! isset( $history[ $k ] ) ) $history[ $k ] = array();
        if ( isset( $positions[ $k ] ) ) {
            $history[ $k ][ $today ] = $positions[ $k ];
        } else {
            // No data yet — record null so the chart shows a gap.
            $history[ $k ][ $today ] = array( 'position' => 0, 'clicks' => 0, 'impressions' => 0 );
        }
        // Trim to last 30 days.
        if ( count( $history[ $k ] ) > CLARITY_SEO_RANK_HISTORY_DAYS ) {
            $history[ $k ] = array_slice( $history[ $k ], -CLARITY_SEO_RANK_HISTORY_DAYS, null, true );
        }
    }

    update_option( 'clarity_seo_rank_history', $history );
}
add_action( 'clarity_seo_rank_daily', 'clarity_seo_rank_cron' );

// Schedule the cron on plugin load if missing.
if ( ! wp_next_scheduled( 'clarity_seo_rank_daily' ) ) {
    wp_schedule_event( time() + 60, 'daily', 'clarity_seo_rank_daily' );
}

/**
 * Handle the "Save keywords" form post + "Refresh now" trigger.
 */
function clarity_seo_handle_rank_form() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( isset( $_POST['clarity_seo_rank_save'] ) && check_admin_referer( 'clarity_seo_rank' ) ) {
        $kws = isset( $_POST['rank_keywords'] ) ? explode( "\n", sanitize_textarea_field( wp_unslash( $_POST['rank_keywords'] ) ) ) : array();
        clarity_seo_save_tracked_keywords( $kws );
        // Trigger an immediate fetch so the user sees data right away.
        clarity_seo_rank_cron();
        wp_safe_redirect( add_query_arg( array( 'page' => 'clarity-seo-settings', 'updated' => 'rank' ), admin_url( 'admin.php' ) ) . '#gsc' );
        exit;
    }
    if ( isset( $_GET['clarity_seo_rank_refresh'] ) && check_admin_referer( 'clarity_seo_rank_refresh' ) ) {
        clarity_seo_rank_cron();
        wp_safe_redirect( add_query_arg( 'page', 'clarity-seo-settings', admin_url( 'admin.php' ) ) . '#gsc' );
        exit;
    }
}
add_action( 'admin_init', 'clarity_seo_handle_rank_form' );

/**
 * Render the rank-tracker panel — used inside the GSC sub-dashboard's
 * Rank Tracker pill (replaces the Pro-only teaser when the user is free).
 */
function clarity_seo_render_rank_tracker() {
    $keywords = clarity_seo_get_tracked_keywords();
    $history  = clarity_seo_get_rank_history();
    $sitekit  = function_exists( 'clarity_seo_sitekit_gsc_connected' ) && clarity_seo_sitekit_gsc_connected();
    ?>
    <div style="margin-bottom:18px;">
        <h3 style="margin:0 0 6px;font-size:16px;font-weight:700;color:#0F0820;"><?php esc_html_e( 'Rank tracker', 'clarity-seo' ); ?>
            <span style="display:inline-block;font-size:10px;font-weight:700;letter-spacing:1px;color:#10B981;background:#ECFDF5;border:1px solid #A7F3D0;padding:2px 8px;border-radius:999px;margin-left:6px;vertical-align:2px;"><?php esc_html_e( 'FREE', 'clarity-seo' ); ?></span>
        </h3>
        <?php /* translators: %d = dynamic value */ ?>
        <p style="margin:0 0 10px;color:#475569;font-size:13px;line-height:1.55;"><?php echo esc_html( sprintf( esc_html__( 'Track up to %d keywords. We fetch their position daily from your Search Console data — see if you\'re climbing or slipping.', 'clarity-seo' ), CLARITY_SEO_RANK_FREE_LIMIT ) ); ?></p>
    </div>

    <?php if ( ! $sitekit ) : ?>
        <div style="background:#FEF3C7;border:1px solid #FCD34D;border-radius:10px;padding:14px 16px;font-size:13px;color:#78350F;line-height:1.55;">
            <strong><?php esc_html_e( 'Connect Site Kit first.', 'clarity-seo' ); ?></strong>
            <?php esc_html_e( 'The rank tracker reads position data from your Search Console connection.', 'clarity-seo' ); ?>
        </div>
    <?php else : ?>

        <form method="post" style="background:#F9FAFB;border:1px solid #E5E7EB;border-radius:10px;padding:16px 18px;margin-bottom:18px;">
            <?php wp_nonce_field( 'clarity_seo_rank' ); ?>
            <label style="display:block;font-weight:600;margin-bottom:8px;font-size:13px;color:#0F0820;">
                <?php /* translators: %d = dynamic value */ ?>
                <?php echo esc_html( sprintf( esc_html__( 'Your %d keywords (one per line)', 'clarity-seo' ), CLARITY_SEO_RANK_FREE_LIMIT ) ); ?>
            </label>
            <textarea name="rank_keywords" rows="<?php echo (int) CLARITY_SEO_RANK_FREE_LIMIT; ?>" placeholder="<?php esc_attr_e( 'wordpress seo plugin&#10;lightweight seo&#10;ai search visibility', 'clarity-seo' ); ?>" style="width:100%;font-family:inherit;font-size:13px;padding:10px 12px;border-radius:8px;border:1px solid #D1D5DB;"><?php echo esc_textarea( implode( "\n", $keywords ) ); ?></textarea>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:10px;">
                <span style="font-size:12px;color:#6B7280;"><?php esc_html_e( 'Updates daily. Tip: pick keywords you actually rank for or want to.', 'clarity-seo' ); ?></span>
                <button type="submit" name="clarity_seo_rank_save" value="1" class="clarity-button"><?php esc_html_e( 'Save & refresh', 'clarity-seo' ); ?></button>
            </div>
        </form>

        <?php if ( empty( $keywords ) ) : ?>
            <div style="padding:18px;text-align:center;color:#6B7280;font-size:13px;background:#F9FAFB;border:1px dashed #E5E7EB;border-radius:10px;"><?php esc_html_e( 'Add your first keyword above to start tracking.', 'clarity-seo' ); ?></div>
        <?php else : ?>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid #E5E7EB;">
                        <th style="text-align:left;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;"><?php esc_html_e( 'Keyword', 'clarity-seo' ); ?></th>
                        <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:80px;"><?php esc_html_e( 'Current', 'clarity-seo' ); ?></th>
                        <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:80px;"><?php esc_html_e( 'Change', 'clarity-seo' ); ?></th>
                        <th style="text-align:right;padding:10px 6px;color:#475569;font-weight:600;font-size:11px;letter-spacing:0.5px;text-transform:uppercase;width:180px;"><?php esc_html_e( '30-day trend', 'clarity-seo' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $keywords as $kw ) :
                        $k  = strtolower( $kw );
                        $rows = isset( $history[ $k ] ) ? $history[ $k ] : array();
                        ksort( $rows );
                        $last_n = array_slice( $rows, -CLARITY_SEO_RANK_HISTORY_DAYS, null, true );

                        $positions = array_map( function( $r ) { return (float) ( $r['position'] ?? 0 ); }, $last_n );
                        $positions_visible = array_filter( $positions, function( $p ) { return $p > 0; } );

                        $latest = count( $positions_visible ) ? end( $positions_visible ) : 0;
                        $first  = count( $positions_visible ) ? reset( $positions_visible ) : 0;
                        $delta  = ( $first > 0 && $latest > 0 ) ? ( $first - $latest ) : 0; // positive = improved
                        $pos_color = $latest > 0 && $latest <= 10 ? '#047857' : ( $latest > 0 && $latest <= 20 ? '#D97706' : '#6B7280' );
                        $delta_color = $delta > 0.3 ? '#10B981' : ( $delta < -0.3 ? '#EF4444' : '#9CA3AF' );
                        $arrow       = $delta > 0.3 ? '↑' : ( $delta < -0.3 ? '↓' : '–' );
                    ?>
                        <tr style="border-bottom:1px solid #F3F4F6;">
                            <td style="padding:10px 6px;color:#0F0820;font-weight:500;"><?php echo esc_html( $kw ); ?></td>
                            <td style="padding:10px 6px;text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:<?php echo esc_attr( $pos_color ); ?>;"><?php echo $latest > 0 ? esc_html( number_format_i18n( $latest, 1 ) ) : '<span style="color:#9CA3AF;font-weight:500;">—</span>'; ?></td>
                            <td style="padding:10px 6px;text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:<?php echo esc_attr( $delta_color ); ?>;">
                                <?php if ( abs( $delta ) > 0.3 ) : ?>
                                    <?php echo esc_html( $arrow . ' ' . number_format_i18n( abs( $delta ), 1 ) ); ?>
                                <?php else : ?>
                                    <span style="color:#9CA3AF;font-weight:500;">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:10px 6px;text-align:right;"><?php clarity_seo_render_rank_sparkline( $positions ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top:14px;display:flex;justify-content:space-between;align-items:center;font-size:11px;color:#9CA3AF;">
                <span><?php
                    $last_fetched = ! empty( $history ) ? max( array_map( function( $h ) { return $h ? max( array_keys( $h ) ) : ''; }, $history ) ) : '';
                    if ( $last_fetched ) {
                        /* translators: %s = dynamic value */
                        printf( esc_html__( 'Last refresh: %s', 'clarity-seo' ), esc_html( $last_fetched ) );
                    } else {
                        esc_html_e( 'No history yet — first fetch runs daily.', 'clarity-seo' );
                    }
                ?></span>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=clarity-seo-settings&clarity_seo_rank_refresh=1#gsc' ), 'clarity_seo_rank_refresh' ) ); ?>" style="color:#6B7280;"><?php esc_html_e( 'Refresh now', 'clarity-seo' ); ?></a>
            </div>

            <?php if ( ! clarity_seo_is_pro_active() ) : ?>
            <div style="margin-top:14px;padding:12px 16px;background:linear-gradient(135deg,#FFFBEB,#FFF7ED);border:1px solid #FDE68A;border-radius:10px;font-size:12px;color:#78350F;line-height:1.55;">
                <strong><?php esc_html_e( 'Want more?', 'clarity-seo' ); ?></strong>
                <?php esc_html_e( 'Clarity Pro tracks 100 keywords, keeps 12 months of history, refreshes hourly, and emails you on rank drops.', 'clarity-seo' ); ?>
                <a href="<?php echo esc_url( defined( 'CLARITY_SEO_PRO_URL' ) ? CLARITY_SEO_PRO_URL : 'https://pluginjoy.com/plugins/clarity-seo/' ); ?>" target="_blank" rel="noopener noreferrer" style="color:#92400E;font-weight:700;text-decoration:underline;"><?php esc_html_e( 'See Pro →', 'clarity-seo' ); ?></a>
            </div>
            <?php endif; ?>
        <?php endif; ?>

    <?php endif; ?>
    <?php
}

/**
 * Render a tiny inline SVG sparkline (40×24) from a list of position values.
 * Lower positions = higher rank → invert the y-axis so "up" on the chart
 * means "better".
 */
function clarity_seo_render_rank_sparkline( $positions ) {
    $vals = array_values( array_map( 'floatval', $positions ) );
    if ( count( $vals ) < 2 ) {
        echo '<span style="color:#9CA3AF;font-size:11px;">—</span>';
        return;
    }
    $w = 120; $h = 28;
    $visible = array_filter( $vals, function( $v ) { return $v > 0; } );
    if ( empty( $visible ) ) {
        echo '<span style="color:#9CA3AF;font-size:11px;">—</span>';
        return;
    }
    $min = min( $visible );
    $max = max( $visible );
    $range = max( 1, $max - $min );
    $pts = array();
    foreach ( $vals as $i => $v ) {
        $x = ( $i / ( count( $vals ) - 1 ) ) * $w;
        if ( $v <= 0 ) continue;
        // Lower = better → invert (smaller position → higher on chart)
        $y = ( ( $v - $min ) / $range ) * ( $h - 4 ) + 2;
        $pts[] = sprintf( '%.1f,%.1f', $x, $y );
    }
    if ( count( $pts ) < 2 ) {
        echo '<span style="color:#9CA3AF;font-size:11px;">—</span>';
        return;
    }
    $stroke = end( $visible ) <= reset( $visible ) ? '#10B981' : '#EF4444'; // improving = green
    ?>
    <svg width="<?php echo esc_attr($w); ?>" height="<?php echo esc_attr($h); ?>" viewBox="0 0 <?php echo esc_attr($w); ?> <?php echo esc_attr($h); ?>" style="display:inline-block;vertical-align:middle;">
        <polyline points="<?php echo esc_attr( implode( ' ', $pts ) ); ?>" fill="none" stroke="<?php echo esc_attr( $stroke ); ?>" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
    </svg>
    <?php
}
