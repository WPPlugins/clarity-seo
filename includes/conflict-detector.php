<?php
/**
 * Detect other active SEO plugins (Yoast, Rank Math, AIOSEO, SEOPress).
 * If found, surface a one-time admin notice explaining why duplicate meta
 * output can hurt rankings and offer two clear paths:
 *   1. Disable Clarity's meta output (keep schema + AI features)
 *   2. Disable the other plugin
 *
 * Quiet by default — only shows once until dismissed.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * @return array Detected conflicts: [ ['name' => 'Yoast SEO', 'file' => '...'], ... ]
 */
function clarity_seo_detect_seo_conflicts() {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $candidates = array(
        'Yoast SEO'             => 'wordpress-seo/wp-seo.php',
        'Yoast SEO Premium'     => 'wordpress-seo-premium/wp-seo-premium.php',
        'Rank Math SEO'         => 'seo-by-rank-math/rank-math.php',
        'All In One SEO (AIOSEO)' => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
        'AIOSEO Pro'            => 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php',
        'SEOPress'              => 'wp-seopress/seopress.php',
        'SEOPress Pro'          => 'wp-seopress-pro/seopress-pro.php',
        'The SEO Framework'     => 'autodescription/autodescription.php',
        'SEO Squirrly'          => 'squirrly-seo/squirrly.php',
        'Slim SEO'              => 'slim-seo/slim-seo.php',
    );
    $found = array();
    foreach ( $candidates as $name => $file ) {
        if ( is_plugin_active( $file ) ) {
            $found[] = array( 'name' => $name, 'file' => $file );
        }
    }
    return $found;
}

/**
 * Render the dismissable admin notice. Only fires on Clarity admin pages so we
 * don't add noise to unrelated screens, and only when a real conflict exists.
 */
function clarity_seo_render_conflict_notice() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $screen = get_current_screen();
    if ( ! $screen || strpos( $screen->id, 'clarity-seo' ) === false ) return;
    if ( get_option( 'clarity_seo_conflict_notice_dismissed' ) ) return;

    $found = clarity_seo_detect_seo_conflicts();
    if ( empty( $found ) ) return;

    $names    = wp_list_pluck( $found, 'name' );
    $first    = $found[0];
    $names_html = '<strong>' . esc_html( implode( ', ', $names ) ) . '</strong>';

    $dismiss_url = wp_nonce_url(
        add_query_arg( 'clarity_seo_dismiss_conflict', '1' ),
        'clarity_seo_dismiss_conflict'
    );
    $clarity_settings_url = admin_url( 'admin.php?page=clarity-seo-settings#general' );
    $other_plugin_url     = admin_url( 'plugins.php?s=' . urlencode( $first['name'] ) );
    ?>
    <div class="notice" style="border-left:4px solid #D97706;background:#FFFBEB;padding:14px 18px;margin:14px 20px 14px 2px;">
        <h3 style="margin:0 0 6px;font-size:14px;font-weight:700;color:#78350F;display:flex;align-items:center;gap:8px;">
            <span class="dashicons dashicons-warning" style="color:#D97706;"></span>
            <?php esc_html_e( 'Heads up — another SEO plugin is active', 'clarity-seo' ); ?>
        </h3>
        <p style="margin:0 0 10px;font-size:13px;color:#78350F;line-height:1.55;">
            <?php
            printf(
                /* translators: %s: list of conflicting SEO plugin names */
                esc_html__( 'Clarity SEO detected %s running alongside it. Two SEO plugins both writing meta tags can produce duplicates and confuse Google — usually you only want one active.', 'clarity-seo' ),
                wp_kses_post( $names_html )
            );
            ?>
        </p>
        <p style="margin:0 0 6px;font-size:12px;color:#92400E;">
            <strong><?php esc_html_e( 'Pick one of the two:', 'clarity-seo' ); ?></strong>
            <?php esc_html_e( 'Keep your existing SEO plugin and deactivate Clarity, OR deactivate the other and let Clarity handle SEO (lightweight + AI search + Site Kit GSC inside Clarity).', 'clarity-seo' ); ?>
        </p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
            <?php /* translators: %s = dynamic value */ ?>
            <a href="<?php echo esc_url( $other_plugin_url ); ?>" class="clarity-button clarity-button--secondary" style="font-size:12px;padding:6px 12px;"><?php printf( esc_html__( 'Open %s →', 'clarity-seo' ), esc_html( $first['name'] ) ); ?></a>
            <a href="<?php echo esc_url( $clarity_settings_url ); ?>" class="clarity-button clarity-button--secondary" style="font-size:12px;padding:6px 12px;"><?php esc_html_e( 'Clarity settings →', 'clarity-seo' ); ?></a>
            <a href="<?php echo esc_url( $dismiss_url ); ?>" style="font-size:12px;color:#92400E;align-self:center;text-decoration:underline;"><?php esc_html_e( 'I know what I\'m doing — dismiss', 'clarity-seo' ); ?></a>
        </div>
    </div>
    <?php
}
add_action( 'admin_notices', 'clarity_seo_render_conflict_notice' );

/**
 * Persist the user's dismissal so the notice stays gone.
 */
function clarity_seo_dismiss_conflict_notice() {
    if ( empty( $_GET['clarity_seo_dismiss_conflict'] ) ) return;
    if ( ! current_user_can( 'manage_options' ) ) return;
    check_admin_referer( 'clarity_seo_dismiss_conflict' );
    update_option( 'clarity_seo_conflict_notice_dismissed', 1 );
    wp_safe_redirect( remove_query_arg( array( 'clarity_seo_dismiss_conflict', '_wpnonce' ) ) );
    exit;
}
add_action( 'admin_init', 'clarity_seo_dismiss_conflict_notice' );
