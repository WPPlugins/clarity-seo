<?php
/**
 * Clarity SEO admin header — shared WP.org-banner-style hero used across all
 * Clarity admin pages (Dashboard, Settings, Audit, 404, Wizard, AI Visibility).
 *
 * Matches the cyan→purple gradient + wings glyph + dot pattern used in the
 * WordPress.org plugin directory banner so admin UX feels like one cohesive brand.
 *
 * Usage: call clarity_seo_render_admin_header( $title, $subtitle, $tag = null ) at the
 * top of each Clarity admin page render function.
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function clarity_seo_render_admin_header( $title, $subtitle = '', $tag = null ) {
    $version = defined( 'CLARITY_SEO_VERSION' ) ? CLARITY_SEO_VERSION : '';
    $tag = $tag ?? ( clarity_seo_is_pro_active() ? 'PRO' : 'FREE' );
    ?>
    <div class="clarity-admin-hero" role="banner">
        <img class="clarity-admin-hero__logo" src="<?php echo esc_url( CLARITY_SEO_PLUGIN_URL . 'assets/logo.png' ); ?>" alt="Clarity SEO" width="84" height="84" />
        <div class="clarity-admin-hero__content">
            <div class="clarity-admin-hero__eyebrow">CLARITY SEO</div>
            <h1 class="clarity-admin-hero__title"><?php echo esc_html( $title ); ?></h1>
            <?php if ( $subtitle ) : ?>
                <p class="clarity-admin-hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
            <?php endif; ?>
        </div>
        <div class="clarity-admin-hero__badge">
            <span class="clarity-admin-hero__version">v<?php echo esc_html( $version ); ?></span>
            <span class="clarity-admin-hero__tag clarity-admin-hero__tag--<?php echo esc_attr( strtolower( $tag ) ); ?>"><?php echo esc_html( $tag ); ?></span>
        </div>
    </div>
    <?php
}

/**
 * v2.9.0 — Inject the Clarity hero on Pro plugin pages (Pro License, Pro
 * Settings, AI Visibility) so they match the Free admin branding.
 *
 * Pro plugin renders its own page bodies but doesn't add a hero — we hook
 * `all_admin_notices` (fires inside .wrap, just after the auto H1) and
 * prepend the hero. The default H1 is hidden via the body-class CSS in
 * `clarity_seo_admin_header_css()`.
 */
function clarity_seo_inject_pro_hero() {
    $screen = get_current_screen();
    if ( ! $screen ) return;

    // The Pro section uses a SINGLE shared title + cross-page tab nav so it
    // feels like one consolidated "Pro" page (same UX as Settings tabs).
    $pro_pages = array(
        'clarity-seo-pro-license'  => 'license',
        'clarity-seo-pro-settings' => 'settings',
        'clarity-seo-pro-aivis'    => 'aivis',
    );

    $current_tab = '';
    foreach ( $pro_pages as $slug => $tab_id ) {
        if ( strpos( $screen->id, $slug ) !== false ) { $current_tab = $tab_id; break; }
    }

    if ( $current_tab ) {
        // Pro hero — single consistent title across all Pro tabs.
        if ( function_exists( 'clarity_seo_render_admin_header' ) ) {
            clarity_seo_render_admin_header(
                __( 'Pro', 'clarity-seo' ),
                __( 'License, Pro settings, and AI visibility — all your Pro features in one place.', 'clarity-seo' )
            );
        }
        // Cross-page tabs (each tab is a real WP admin link).
        $tabs = array(
            array( 'id' => 'license',  'label' => __( 'License', 'clarity-seo' ),       'icon' => 'admin-network',  'href' => admin_url( 'admin.php?page=clarity-seo-pro-license' ) ),
            array( 'id' => 'settings', 'label' => __( 'Pro Settings', 'clarity-seo' ),  'icon' => 'admin-settings', 'href' => admin_url( 'admin.php?page=clarity-seo-pro-settings' ) ),
            array( 'id' => 'aivis',    'label' => __( 'AI Visibility', 'clarity-seo' ), 'icon' => 'chart-line',     'href' => admin_url( 'admin.php?page=clarity-seo-pro-aivis' ) ),
        );
        clarity_seo_render_page_tabs( $tabs, $current_tab );
        return;
    }

    // Non-Pro pages that still need the Clarity hero (upgrade landing).
    if ( strpos( $screen->id, 'clarity-seo-pro' ) !== false && function_exists( 'clarity_seo_render_admin_header' ) ) {
        clarity_seo_render_admin_header(
            __( 'Upgrade to Pro', 'clarity-seo' ),
            __( 'Unlock AI Visibility, advanced schema, GSC keyword tracking and more.', 'clarity-seo' )
        );
    }
}
add_action( 'all_admin_notices', 'clarity_seo_inject_pro_hero', 5 );

/**
 * Render a cross-page horizontal tab nav (each tab is a real link to a
 * different WP admin page). Used by the Pro hero — same visual style as
 * the in-page Settings tabs (clarity_seo_render_tabs_nav) for consistency.
 */
function clarity_seo_render_page_tabs( $tabs, $current_id = '' ) {
    if ( empty( $tabs ) ) return;
    echo '<nav class="clarity-tabs-nav" role="tablist">';
    foreach ( $tabs as $t ) {
        $is_active = ( $t['id'] === $current_id );
        printf(
            '<a href="%1$s" class="%2$s" role="tab" aria-selected="%3$s"><span class="dashicons dashicons-%4$s"></span>%5$s</a>',
            esc_url( $t['href'] ),
            $is_active ? 'is-active' : '',
            $is_active ? 'true' : 'false',
            esc_attr( $t['icon'] ),
            esc_html( $t['label'] )
        );
    }
    echo '</nav>';
}

/**
 * Render the horizontal tab nav for a Clarity sub-page.
 * @param array $tabs  Array of ['id'=>slug, 'label'=>text, 'icon'=>dashicon-suffix]
 * @param string $current_id  Active tab id (falls back to first).
 */
function clarity_seo_render_tabs_nav( $tabs, $current_id = '' ) {
    if ( empty( $tabs ) ) return;
    if ( ! $current_id ) { $current_id = $tabs[0]['id']; }
    echo '<nav class="clarity-tabs-nav" role="tablist">';
    foreach ( $tabs as $t ) {
        $is_active = ( $t['id'] === $current_id );
        // External tab? Direct link to another admin page (no hash toggling).
        if ( ! empty( $t['href'] ) ) {
            printf(
                '<a href="%1$s" class="%2$s" role="tab" aria-selected="%3$s"><span class="dashicons dashicons-%4$s"></span>%5$s</a>',
                esc_url( $t['href'] ),
                $is_active ? 'is-active' : '',
                $is_active ? 'true' : 'false',
                esc_attr( $t['icon'] ),
                esc_html( $t['label'] )
            );
        } else {
            // In-page tab: hash anchor toggles tab-panel via JS.
            printf(
                '<a href="#%1$s" data-tab="%1$s" class="%2$s" role="tab" aria-selected="%3$s"><span class="dashicons dashicons-%4$s"></span>%5$s</a>',
                esc_attr( $t['id'] ),
                $is_active ? 'is-active' : '',
                $is_active ? 'true' : 'false',
                esc_attr( $t['icon'] ),
                esc_html( $t['label'] )
            );
        }
    }
    echo '</nav>';
    echo "<script>(function(){function init(){var nav=document.querySelector('.clarity-tabs-nav');if(!nav)return;function show(id){document.querySelectorAll('.clarity-tab-panel').forEach(function(p){p.classList.toggle('is-active',p.id===id);});nav.querySelectorAll('a[data-tab]').forEach(function(a){var on=a.dataset.tab===id;a.classList.toggle('is-active',on);a.setAttribute('aria-selected',on?'true':'false');});if(history.replaceState)history.replaceState(null,'','#'+id);}nav.addEventListener('click',function(e){var a=e.target.closest('a[data-tab]');if(!a)return;e.preventDefault();show(a.dataset.tab);});var h=location.hash.replace('#','');if(h&&document.getElementById(h))show(h);}if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}})();</script>";
}

/**
 * Enqueue the hero/header stylesheet on Clarity admin pages.
 */
function clarity_seo_enqueue_admin_header() {
    $screen = get_current_screen();
    if ( ! $screen || strpos( $screen->id, 'clarity-seo' ) === false ) {
        return;
    }
    wp_add_inline_style( 'clarity-seo-admin', clarity_seo_admin_header_css() );
}
add_action( 'admin_enqueue_scripts', 'clarity_seo_enqueue_admin_header', 30 );

function clarity_seo_admin_header_css() {
    return '
    /* Clarity Settings — horizontal tabs (v2.9.2) */
    .clarity-tabs-nav {
        display: flex; flex-wrap: wrap; gap: 4px;
        margin: 0 0 22px; padding: 6px;
        background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15,8,32,0.04);
    }
    .clarity-tabs-nav a {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 9px 14px; border-radius: 8px;
        color: #475569; text-decoration: none; font-weight: 600; font-size: 13px;
        transition: all 0.15s; line-height: 1;
    }
    .clarity-tabs-nav a:hover { background: #EEF2FF; color: #4338CA; }
    .clarity-tabs-nav a.is-active { background: linear-gradient(135deg, #6366F1, #4F46E5); color: #FFFFFF; box-shadow: 0 2px 6px rgba(99,102,241,0.25); }
    .clarity-tabs-nav a.is-active .dashicons { color: #FFFFFF !important; }
    .clarity-tabs-nav a .dashicons { font-size: 16px; width: 16px; height: 16px; color: #6366F1; }
    .clarity-tab-panel { display: none; animation: fadeInTab 0.18s ease-out; }
    .clarity-tab-panel.is-active { display: block; }
    @keyframes fadeInTab { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 782px) {
        .clarity-tabs-nav { overflow-x: auto; flex-wrap: nowrap; }
        .clarity-tabs-nav a { white-space: nowrap; }
    }

    /* Clarity SEO admin hero — WP.org banner style (v2.9.0) */
    .clarity-admin-hero {
        position: relative;
        display: flex;
        align-items: center;
        gap: 20px;
        margin: 0 0 22px;
        padding: 22px 28px;
        border-radius: 14px;
        background: linear-gradient(135deg, #ECEEFF 0%, #FFFFFF 60%);
        background-image:
            radial-gradient(circle at 1px 1px, rgba(99,102,241,0.08) 1px, transparent 0),
            linear-gradient(135deg, #ECEEFF 0%, #FFFFFF 60%);
        background-size: 22px 22px, 100% 100%;
        border: 1px solid #C7D2FE;
        overflow: hidden;
    }
    .clarity-admin-hero__logo {
        flex-shrink: 0;
        width: 84px; height: 84px;
        border-radius: 18px;
        box-shadow: 0 8px 24px -8px rgba(99,102,241,0.35);
        display: block;
    }
    .clarity-admin-hero__content { flex: 1; min-width: 0; }
    .clarity-admin-hero__eyebrow {
        font-size: 11px; font-weight: 700; letter-spacing: 2.5px;
        color: #6366F1; margin-bottom: 4px; text-transform: uppercase;
    }
    .clarity-admin-hero__title {
        margin: 0 0 4px; padding: 0;
        font-size: 28px; font-weight: 800; letter-spacing: -0.6px;
        color: #0F0820; line-height: 1.15;
    }
    .clarity-admin-hero__subtitle {
        margin: 0; font-size: 14px; color: #475569; line-height: 1.45;
    }
    .clarity-admin-hero__badge {
        flex-shrink: 0;
        display: flex; flex-direction: column; align-items: flex-end; gap: 4px;
    }
    .clarity-admin-hero__version {
        font-size: 11px; color: #6B7280; font-weight: 600;
    }
    .clarity-admin-hero__tag {
        padding: 3px 10px; border-radius: 999px;
        font-size: 10px; font-weight: 800; letter-spacing: 1px;
    }
    .clarity-admin-hero__tag--free {
        background: rgba(99,102,241,0.10);
        color: #6366F1;
    }
    .clarity-admin-hero__tag--pro {
        background: linear-gradient(135deg, #6366F1, #4338CA);
        color: #FFFFFF;
    }

    
    /* Clickable stat cards on Clarity dashboard (v2.9.0) */
    a.clarity-stat-card { text-decoration: none !important; color: inherit !important; transition: transform 0.15s, box-shadow 0.15s; }
    a.clarity-stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(99,102,241,0.14); }
    a.clarity-stat-card:focus { outline: 2px solid #6366F1; outline-offset: 2px; }

    /* Clarity card system — used on all sub-pages for consistency */
    .clarity-card {
        background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px;
        padding: 18px 22px; margin: 0 0 16px;
        box-shadow: 0 1px 2px rgba(15,8,32,0.04);
    }
    .clarity-card h2 {
        margin: 0 0 10px; font-size: 16px; font-weight: 700; color: #0F0820;
        display: flex; align-items: center; gap: 8px;
    }
    .clarity-card h2 .dashicons { color: #6366F1; }

    /* Hide the default WP H1 on every Clarity admin page (Free + Pro). The
     * hero replaces it. Uses attribute-contains so Pro pages with body classes
     * like clarity-seo_page_clarity-seo-pro-license are also covered. */
    body[class*="_page_clarity-seo"] .wrap > h1,
    body.toplevel_page_clarity-seo .wrap > h1 {
        display: none;
    }
    /* Make sure injected hero has top breathing room on Pro pages */
    body[class*="_page_clarity-seo-pro"] .wrap > .clarity-admin-hero {
        margin-top: 8px;
    }

    /* Override Clarity\'s old purple-full-bleed hero — we now use the new banner style */
    .clarity-old-hero { display: none !important; }

    /* Buttons in Clarity admin */
    .clarity-button {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 16px; border-radius: 8px;
        background: #6366F1; color: #FFFFFF; border: none; font-weight: 600;
        text-decoration: none; cursor: pointer; transition: background 0.15s;
    }
    .clarity-button:hover { background: #4F46E5; color: #FFFFFF; }
    .clarity-button--secondary {
        background: #FFFFFF; color: #6366F1; border: 1px solid #C7D2FE;
    }
    .clarity-button--secondary:hover { background: #EEF2FF; color: #6366F1; }
    ';
}
