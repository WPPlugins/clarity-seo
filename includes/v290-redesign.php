<?php
/**
 * Clarity SEO v2.9.0 — Apple-style admin redesign
 *
 * - Smart dashboard status (what's done / what needs you)
 * - Polished welcome card
 * - GSC + Analytics shortcuts
 * - SEO Audit filterable cards + Auto-Fix
 * - Submenu reorg helpers
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Mark Setup Wizard as complete (called from wizard finish step).
 */
function clarity_seo_v290_mark_wizard_complete() {
    update_option( 'clarity_seo_wizard_complete', 1 );
}

/**
 * Smart Status — auto-detect what's set up and what needs the user's attention.
 * Returns array of items with status: 'good', 'warn', 'attention'.
 */
function clarity_seo_v290_smart_status() {
    $items = array();

    // Meta titles coverage — scoped to published posts/pages only
    $total_posts = (int) ( wp_count_posts( 'post' )->publish ?? 0 ) + (int) ( wp_count_posts( 'page' )->publish ?? 0 );
    global $wpdb;
    $with_meta = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- admin-only feature, manual cache flushed via plugin
        "SELECT COUNT(DISTINCT pm.post_id)
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = '_clarity_seo_meta_title'
           AND pm.meta_value != ''
           AND p.post_status = 'publish'
           AND p.post_type IN ('post','page')"
    );
    if ( $total_posts === 0 ) {
        // Empty-site case — show a helpful nudge instead of "0/0 0%".
        $items[] = array(
            'id'     => 'meta_coverage',
            'label'  => __( 'Meta titles & descriptions', 'clarity-seo' ),
            'status' => 'warn',
            'detail' => __( 'No published posts yet — add one to start optimising.', 'clarity-seo' ),
            'action' => array( 'label' => __( 'Add post →', 'clarity-seo' ), 'href' => admin_url( 'post-new.php' ) ),
        );
    } else {
        $coverage = min( 100, round( ( $with_meta / $total_posts ) * 100 ) );
        $with_meta = min( $with_meta, $total_posts );
        $items[] = array(
            'id'     => 'meta_coverage',
            'label'  => __( 'Meta titles & descriptions', 'clarity-seo' ),
            'status' => $coverage >= 80 ? 'good' : ( $coverage >= 40 ? 'warn' : 'attention' ),
            /* translators: %1$d, %2$d, %3$d = dynamic value */
            'detail' => sprintf( esc_html__( '%1$d of %2$d posts have meta data (%3$d%%)', 'clarity-seo' ), $with_meta, $total_posts, $coverage ),
            'action' => $coverage < 80 ? array( 'label' => __( 'Generate missing →', 'clarity-seo' ), 'href' => admin_url( 'admin.php?page=clarity-seo-settings' ) . '#tools' ) : null,
        );
    }

    // Sitemap
    $sitemap_url = home_url( '/sitemap.xml' );
    $items[] = array(
        'id'     => 'sitemap',
        'label'  => __( 'XML sitemap', 'clarity-seo' ),
        'status' => 'good',
        /* translators: %s = dynamic value */
        'detail' => sprintf( esc_html__( 'Live at %s', 'clarity-seo' ), esc_url( $sitemap_url ) ),
        'action' => array( 'label' => __( 'View sitemap →', 'clarity-seo' ), 'href' => $sitemap_url, 'target' => '_blank' ),
    );

    // /llms.txt
    $items[] = array(
        'id'     => 'llms_txt',
        'label'  => __( 'AI search visibility (/llms.txt)', 'clarity-seo' ),
        'status' => 'good',
        'detail' => __( 'Site discoverable by ChatGPT / Claude / Gemini / Perplexity.', 'clarity-seo' ),
        'action' => array( 'label' => __( 'View /llms.txt →', 'clarity-seo' ), 'href' => home_url( '/llms.txt' ), 'target' => '_blank' ),
    );

    // Schema markup
    $schema_active = ! get_option( 'clarity_seo_schema_disabled' );
    $items[] = array(
        'id'     => 'schema',
        'label'  => __( 'Schema.org markup', 'clarity-seo' ),
        'status' => $schema_active ? 'good' : 'attention',
        'detail' => $schema_active ? __( 'Active on posts, pages and products.', 'clarity-seo' ) : __( 'Disabled in settings.', 'clarity-seo' ),
        'action' => array( 'label' => __( 'Schema settings →', 'clarity-seo' ), 'href' => admin_url( 'admin.php?page=clarity-seo-settings#schema' ) ),
    );

    // GSC connection — counts Site Kit Search Console as connected too.
    $gsc_token     = get_option( 'clarity_seo_gsc_access_token', '' );
    $sitekit_gsc   = function_exists( 'clarity_seo_sitekit_gsc_connected' ) && clarity_seo_sitekit_gsc_connected();
    $gsc_connected = $sitekit_gsc || ! empty( $gsc_token );
    $sk_property   = $sitekit_gsc && function_exists( 'clarity_seo_sitekit_gsc_property' ) ? clarity_seo_sitekit_gsc_property() : '';
    $items[] = array(
        'id'     => 'gsc',
        'label'  => __( 'Google Search Console', 'clarity-seo' ),
        'status' => $gsc_connected ? 'good' : 'attention',
        'detail' => $gsc_connected
            ? ( $sitekit_gsc
                /* translators: %s = dynamic value */
                ? sprintf( esc_html__( 'Connected via Site Kit (%s) — keyword data live in Clarity.', 'clarity-seo' ), $sk_property )
                : __( 'Connected — keyword position data flowing in.', 'clarity-seo' )
              )
            : __( 'Not connected — connect for keyword tracking.', 'clarity-seo' ),
        'action' => array(
            'label'  => $gsc_connected ? __( 'View keywords →', 'clarity-seo' ) : __( 'Connect GSC →', 'clarity-seo' ),
            'href'   => admin_url( 'admin.php?page=clarity-seo-settings#gsc' ),
        ),
    );

    // Organization schema (logo + name)
    $org_logo = get_option( 'clarity_seo_logo_url', '' );
    $items[] = array(
        'id'     => 'org',
        'label'  => __( 'Organization info', 'clarity-seo' ),
        'status' => $org_logo ? 'good' : 'warn',
        'detail' => $org_logo ? __( 'Logo and contact info configured.', 'clarity-seo' ) : __( 'Add a logo URL for richer Schema.org output.', 'clarity-seo' ),
        'action' => $org_logo ? null : array( 'label' => __( 'Add logo →', 'clarity-seo' ), 'href' => admin_url( 'admin.php?page=clarity-seo-settings#general' ) ),
    );

    return $items;
}

/**
 * Render smart status card grid on dashboard.
 */
function clarity_seo_v290_render_smart_status() {
    $items = clarity_seo_v290_smart_status();
    $tot = count( $items );
    $good = count( array_filter( $items, function( $i ){ return $i['status'] === 'good'; } ) );
    ?>
    <div class="clarity-card clarity-smart-status">
        <div class="clarity-smart-status__head">
            <div>
                <h2 style="margin:0 0 4px;font-size:18px;font-weight:700;color:#0F0820;">
                    <?php
                    /* translators: 1: number complete, 2: total */
                    echo esc_html( sprintf( __( 'Site SEO health: %1$d of %2$d things set up', 'clarity-seo' ), $good, $tot ) );
                    ?>
                </h2>
                <p style="margin:0;color:#6B7280;font-size:13px;"><?php esc_html_e( 'Click any item that needs attention to fix it.', 'clarity-seo' ); ?></p>
            </div>
            <div class="clarity-smart-status__overall">
                <div class="clarity-progress-ring" data-pct="<?php echo (int) round( ( $good / max( $tot, 1 ) ) * 100 ); ?>"></div>
            </div>
        </div>
        <div class="clarity-smart-status__grid">
            <?php foreach ( $items as $i ) :
                $cls = 'clarity-status-item clarity-status-' . $i['status'];
                $icon = $i['status'] === 'good' ? 'yes-alt' : ( $i['status'] === 'warn' ? 'info' : 'warning' );
                $color = $i['status'] === 'good' ? '#10B981' : ( $i['status'] === 'warn' ? '#F59E0B' : '#EF4444' );
                ?>
                <div class="<?php echo esc_attr( $cls ); ?>">
                    <span class="clarity-status-icon dashicons dashicons-<?php echo esc_attr( $icon ); ?>" style="color:<?php echo esc_attr( $color ); ?>;"></span>
                    <div class="clarity-status-body">
                        <strong><?php echo esc_html( $i['label'] ); ?></strong>
                        <div class="clarity-status-detail"><?php echo esc_html( $i['detail'] ); ?></div>
                        <?php if ( ! empty( $i['action'] ) ) : ?>
                            <a class="clarity-status-action" href="<?php echo esc_url( $i['action']['href'] ); ?>" <?php if ( ! empty( $i['action']['target'] ) ) echo 'target="' . esc_attr( $i['action']['target'] ) . '"'; ?>>
                                <?php echo esc_html( $i['action']['label'] ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

/**
 * GSC + Analytics + AI search visibility shortcuts row.
 */
function clarity_seo_v290_render_shortcuts() {
    $sitekit_gsc   = function_exists( 'clarity_seo_sitekit_gsc_connected' ) && clarity_seo_sitekit_gsc_connected();
    $gsc_connected = $sitekit_gsc || get_option( 'clarity_seo_gsc_access_token', '' ) !== '';
    ?>
    <div class="clarity-shortcuts">
        <a class="clarity-shortcut <?php echo $gsc_connected ? '' : 'is-attention'; ?>" href="<?php echo esc_url( $gsc_connected ? 'https://search.google.com/search-console' : admin_url( 'admin.php?page=clarity-seo-settings#gsc' ) ); ?>" <?php echo $gsc_connected ? 'target="_blank"' : ''; ?>>
            <span class="clarity-shortcut__icon" style="background:linear-gradient(135deg,#4285F4,#1E40AF);">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="#FFF"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
            </span>
            <div>
                <strong>Google Search Console</strong>
                <span class="clarity-shortcut__sub"><?php echo $gsc_connected ? esc_html__( 'Connected · view performance', 'clarity-seo' ) : esc_html__( 'Connect for keyword tracking →', 'clarity-seo' ); ?></span>
            </div>
        </a>
        <a class="clarity-shortcut" href="https://analytics.google.com/" target="_blank">
            <span class="clarity-shortcut__icon" style="background:linear-gradient(135deg,#F9AB00,#E37400);">
                <span class="dashicons dashicons-chart-bar" style="color:#FFF;font-size:22px;width:22px;height:22px;"></span>
            </span>
            <div>
                <strong>Google Analytics</strong>
                <span class="clarity-shortcut__sub"><?php esc_html_e( 'Traffic + behaviour', 'clarity-seo' ); ?></span>
            </div>
        </a>
        <a class="clarity-shortcut" href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank">
            <span class="clarity-shortcut__icon" style="background:linear-gradient(135deg,#6366F1,#4338CA);">
                <span class="dashicons dashicons-superhero" style="color:#FFF;font-size:22px;width:22px;height:22px;"></span>
            </span>
            <div>
                <strong>AI search visibility</strong>
                <span class="clarity-shortcut__sub"><?php esc_html_e( '/llms.txt for ChatGPT, Claude, Gemini', 'clarity-seo' ); ?></span>
            </div>
        </a>
        <a class="clarity-shortcut" href="<?php echo esc_url( admin_url( 'admin.php?page=clarity-seo-audit' ) ); ?>">
            <span class="clarity-shortcut__icon" style="background:linear-gradient(135deg,#10B981,#047857);">
                <span class="dashicons dashicons-shield-alt" style="color:#FFF;font-size:22px;width:22px;height:22px;"></span>
            </span>
            <div>
                <strong><?php esc_html_e( 'Run full SEO audit', 'clarity-seo' ); ?></strong>
                <span class="clarity-shortcut__sub"><?php esc_html_e( '30+ checks · one-click fixes', 'clarity-seo' ); ?></span>
            </div>
        </a>
    </div>
    <?php
}

/**
 * Inline CSS for v2.9.0 components.
 */
function clarity_seo_v290_css() {
    return '
    /* ============ v2.9.0 — Welcome card override ============ */
    .clarity-seo-wrap.wrap { margin-left: 0 !important; background: transparent !important; min-height: 0 !important; padding: 0 !important; }
    .clarity-container { display: flex; flex-direction: column; gap: 18px; padding: 0; }
    .clarity-card { background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 14px; padding: 22px 24px; box-shadow: 0 1px 2px rgba(15,8,32,0.04); }
    .clarity-card h2, .clarity-card h3 { color: #0F0820; }
    .clarity-welcome h2 { margin: 0 0 6px; font-size: 19px; font-weight: 700; }
    .clarity-welcome p { margin: 0 0 14px; color: #6B7280; line-height: 1.5; }
    .clarity-quick-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .clarity-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; transition: all 0.15s; border: 1px solid transparent; }
    .clarity-btn .dashicons { font-size: 16px; width: 16px; height: 16px; }
    .clarity-btn-primary { background: #6366F1; color: #FFFFFF; }
    .clarity-btn-primary:hover { background: #4F46E5; color: #FFFFFF; }
    .clarity-btn-secondary { background: #FFFFFF; color: #6366F1; border-color: #C7D2FE; }
    .clarity-btn-secondary:hover { background: #EEF2FF; color: #6366F1; }
    .clarity-btn-pro { background: linear-gradient(135deg,#F59E0B,#D97706); color: #FFFFFF; }
    .clarity-btn-pro:hover { background: linear-gradient(135deg,#D97706,#B45309); color: #FFFFFF; }

    /* Stats grid */
    .clarity-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
    .clarity-stat-card { display: flex; align-items: center; gap: 14px; padding: 18px; background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 14px; }
    .clarity-stat-card .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .clarity-stat-card .stat-icon-posts { background: #EEF2FF; color: #6366F1; }
    .clarity-stat-card .stat-icon-pages { background: #EFF6FF; color: #3B82F6; }
    .clarity-stat-card .stat-icon-404 { background: #FFF7ED; color: #F59E0B; }
    .clarity-stat-card .stat-icon-recent { background: #ECFDF5; color: #10B981; }
    .clarity-stat-card .stat-icon .dashicons { font-size: 22px; width: 22px; height: 22px; }
    .clarity-stat-card .stat-value { font-size: 28px; font-weight: 800; color: #0F0820; line-height: 1; }
    .clarity-stat-card .stat-label { font-size: 12px; color: #6B7280; margin-top: 2px; font-weight: 500; }

    /* ============ v2.9.0 — Smart Status section ============ */
    .clarity-smart-status__head { display: flex; align-items: center; justify-content: space-between; margin: 0 0 18px; gap: 16px; flex-wrap: wrap; }
    .clarity-smart-status__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px; }
    .clarity-status-item { display: flex; gap: 12px; padding: 14px; border-radius: 12px; background: #FAFAFA; border: 1px solid transparent; transition: border-color 0.15s; }
    .clarity-status-item:hover { border-color: #E5E7EB; }
    .clarity-status-good { background: #ECFDF5; }
    .clarity-status-warn { background: #FFFBEB; }
    .clarity-status-attention { background: #FEF2F2; }
    .clarity-status-icon { font-size: 20px; width: 20px; height: 20px; flex-shrink: 0; margin-top: 2px; }
    .clarity-status-body { flex: 1; min-width: 0; }
    .clarity-status-body strong { display: block; font-size: 13px; font-weight: 700; color: #0F0820; }
    .clarity-status-detail { font-size: 12px; color: #6B7280; line-height: 1.45; margin-top: 2px; }
    .clarity-status-action { display: inline-block; margin-top: 6px; font-size: 12px; font-weight: 600; color: #6366F1; text-decoration: none; }
    .clarity-status-action:hover { text-decoration: underline; }
    .clarity-progress-ring { width: 60px; height: 60px; border-radius: 50%; background: conic-gradient(#10B981 calc(var(--p,0%)), #E5E7EB 0); display: flex; align-items: center; justify-content: center; position: relative; }
    .clarity-progress-ring::before { content: ""; position: absolute; inset: 6px; background: #FFFFFF; border-radius: 50%; }
    .clarity-progress-ring::after { content: attr(data-pct) "%"; position: relative; font-size: 13px; font-weight: 700; color: #0F0820; }

    /* ============ v2.9.0 — Shortcuts row ============ */
    .clarity-shortcuts { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
    .clarity-shortcut { display: flex; align-items: center; gap: 12px; padding: 14px; background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 14px; text-decoration: none; color: inherit; transition: all 0.15s; }
    .clarity-shortcut:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(99,102,241,0.10); }
    .clarity-shortcut.is-attention { border-color: #FCD34D; background: #FFFBEB; }
    .clarity-shortcut__icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .clarity-shortcut strong { display: block; font-size: 13px; font-weight: 700; color: #0F0820; }
    .clarity-shortcut__sub { display: block; font-size: 11px; color: #6B7280; margin-top: 2px; }

    /* ============ v2.9.0 — SEO Audit redesign ============ */
    .clarity-audit-filter { display: flex; gap: 8px; margin: 0 0 16px; flex-wrap: wrap; }
    .clarity-audit-filter button { padding: 8px 14px; border-radius: 999px; border: 1px solid #E5E7EB; background: #FFFFFF; color: #6B7280; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.15s; }
    .clarity-audit-filter button.is-active { background: #6366F1; color: #FFFFFF; border-color: #6366F1; }
    .clarity-audit-filter button:hover:not(.is-active) { border-color: #6366F1; color: #6366F1; }
    .clarity-audit-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 12px; }
    .clarity-audit-item { padding: 16px; border-radius: 14px; background: #FFFFFF; border: 1px solid #E5E7EB; display: flex; flex-direction: column; gap: 8px; }
    .clarity-audit-item.is-pass { border-left: 4px solid #10B981; }
    .clarity-audit-item.is-warn { border-left: 4px solid #F59E0B; }
    .clarity-audit-item.is-fail { border-left: 4px solid #EF4444; }
    .clarity-audit-item__title { font-size: 13px; font-weight: 700; color: #0F0820; }
    .clarity-audit-item__status { font-size: 12px; color: #6B7280; }
    .clarity-audit-item__autofix { margin-top: 4px; padding: 6px 10px; border-radius: 8px; background: #6366F1; color: #FFFFFF; border: none; font-size: 12px; font-weight: 600; cursor: pointer; align-self: flex-start; }
    .clarity-audit-item__autofix:hover { background: #4F46E5; }

    /* ============ v2.9.0 — Setup wizard "done" banner ============ */
    .clarity-wizard-done { padding: 14px 18px; border-radius: 12px; background: linear-gradient(135deg, #ECFDF5, #FFFFFF); border: 1px solid #A7F3D0; display: flex; align-items: center; gap: 12px; }
    .clarity-wizard-done .dashicons { color: #10B981; font-size: 22px; width: 22px; height: 22px; }
    ';
}

/**
 * Inject v2.9.0 styles + progress-ring custom-property JS on Clarity admin pages.
 */
function clarity_seo_v290_enqueue() {
    $screen = get_current_screen();
    if ( ! $screen || strpos( $screen->id, 'clarity-seo' ) === false ) { return; }
    wp_add_inline_style( 'clarity-seo-admin', clarity_seo_v290_css() );
    wp_add_inline_script(
        'jquery-core',
        "document.addEventListener('DOMContentLoaded',function(){
            document.querySelectorAll('.clarity-progress-ring').forEach(function(el){
                var pct = parseInt(el.getAttribute('data-pct') || 0, 10);
                el.style.setProperty('--p', pct + '%');
            });
            // Audit filter
            var btns = document.querySelectorAll('.clarity-audit-filter button');
            var items = document.querySelectorAll('.clarity-audit-item');
            btns.forEach(function(b){
                b.addEventListener('click', function(){
                    btns.forEach(function(x){x.classList.remove('is-active');});
                    b.classList.add('is-active');
                    var f = b.dataset.filter;
                    items.forEach(function(it){
                        it.style.display = (f==='all' || it.classList.contains('is-'+f)) ? '' : 'none';
                    });
                });
            });
        });"
    );
}
add_action( 'admin_enqueue_scripts', 'clarity_seo_v290_enqueue', 40 );
