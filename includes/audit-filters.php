<?php
/**
 * Audit → edit.php closed-loop filters.
 *
 * When the user clicks an action button on the SEO Audit ("Show duplicates →",
 * "Show short posts →" etc.), they land on edit.php?clarity_filter=X.
 * This file:
 *   1. Filters the post list query to only show posts that match the issue.
 *   2. Adds an admin notice at the top explaining what's being shown and how
 *      to fix it (closes the audit → fix → re-audit loop).
 *
 * @package Clarity_SEO
 * @since   2.9.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Constrain edit.php query when ?clarity_filter=X is set.
 */
function clarity_seo_audit_filter_posts( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) return;
    global $pagenow;
    if ( $pagenow !== 'edit.php' ) return;
    if ( empty( $_GET['clarity_filter'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change

    $f = sanitize_key( $_GET['clarity_filter'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change

    switch ( $f ) {
        case 'missing_meta_title':
            $query->set( 'meta_query', array(
                'relation' => 'OR',
                array( 'key' => '_clarity_seo_meta_title', 'compare' => 'NOT EXISTS' ),
                array( 'key' => '_clarity_seo_meta_title', 'value' => '', 'compare' => '=' ),
            ) );
            break;

        case 'missing_meta_desc':
            $query->set( 'meta_query', array(
                'relation' => 'OR',
                array( 'key' => '_clarity_seo_meta_description', 'compare' => 'NOT EXISTS' ),
                array( 'key' => '_clarity_seo_meta_description', 'value' => '', 'compare' => '=' ),
            ) );
            break;

        case 'short_content':
            $query->set( 'post__in', clarity_seo_get_filtered_post_ids( 'short_content' ) );
            break;

        case 'low_density':
            $query->set( 'post__in', clarity_seo_get_filtered_post_ids( 'low_density' ) );
            break;

        case 'no_internal_links':
            $query->set( 'post__in', clarity_seo_get_filtered_post_ids( 'no_internal_links' ) );
            break;

        case 'low_readability':
            $query->set( 'post__in', clarity_seo_get_filtered_post_ids( 'low_readability' ) );
            break;

        case 'duplicate_title':
            $query->set( 'post__in', clarity_seo_get_filtered_post_ids( 'duplicate_title' ) );
            break;
    }
}
add_action( 'pre_get_posts', 'clarity_seo_audit_filter_posts' );

/**
 * Compute post IDs that match a content-based audit filter.
 * Results cached for 5 minutes so the filter is fast on big sites.
 *
 * @param string $kind  short_content | low_density | no_internal_links | low_readability | duplicate_title
 * @return array        post IDs
 */
function clarity_seo_get_filtered_post_ids( $kind ) {
    $cache_key = 'clarity_audit_filter_' . $kind;
    $cached    = get_transient( $cache_key );
    if ( is_array( $cached ) ) return $cached;

    $posts = get_posts( array(
        'post_type'      => array( 'post', 'page' ),
        'post_status'    => 'publish',
        'posts_per_page' => 200,
        'fields'         => 'ids',
    ) );
    if ( empty( $posts ) ) {
        // post__in [] would return all posts — use a non-existent ID to mean "no results".
        return array( 0 );
    }

    $home_host = wp_parse_url( home_url(), PHP_URL_HOST );
    $matches   = array();
    $titles_seen = array();

    foreach ( $posts as $pid ) {
        $p = get_post( $pid );
        if ( ! $p ) continue;
        $words = str_word_count( wp_strip_all_tags( $p->post_content ) );

        switch ( $kind ) {
            case 'short_content':
                if ( $words < 300 ) $matches[] = $pid;
                break;

            case 'low_density':
                $kw = get_post_meta( $pid, '_clarity_seo_focus_keyword', true );
                if ( ! $kw ) { $matches[] = $pid; break; }
                $count   = substr_count( strtolower( wp_strip_all_tags( $p->post_content ) ), strtolower( $kw ) );
                $density = $words > 0 ? ( $count / $words ) * 100 : 0;
                if ( $density < 0.5 ) $matches[] = $pid;
                break;

            case 'no_internal_links':
                if ( ! preg_match( '#<a [^>]*href=[\'"]https?://' . preg_quote( $home_host, '#' ) . '#i', $p->post_content ) ) {
                    $matches[] = $pid;
                }
                break;

            case 'low_readability':
                // Long paragraphs are the simplest readability proxy.
                if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', $p->post_content, $m ) ) {
                    foreach ( $m[1] as $para ) {
                        if ( str_word_count( wp_strip_all_tags( $para ) ) > 150 ) {
                            $matches[] = $pid;
                            break;
                        }
                    }
                } elseif ( $words > 300 && substr_count( $p->post_content, "\n\n" ) < 2 ) {
                    $matches[] = $pid;
                }
                break;

            case 'duplicate_title':
                $t = strtolower( trim( $p->post_title ) );
                if ( $t && isset( $titles_seen[ $t ] ) ) {
                    $matches[] = $pid;
                    $matches[] = $titles_seen[ $t ];
                } else {
                    $titles_seen[ $t ] = $pid;
                }
                break;
        }
    }

    $matches = array_values( array_unique( $matches ) );
    if ( empty( $matches ) ) $matches = array( 0 ); // "no results"

    set_transient( $cache_key, $matches, 5 * MINUTE_IN_SECONDS );
    return $matches;
}

/**
 * Friendly admin notice + back-to-audit link on filtered edit.php views.
 */
/**
 * Make every edit link in a filtered post list jump straight to the Clarity
 * metabox (closes the audit → fix loop). Appends ?clarity_focus=1 to the
 * post edit row links via WP's get_edit_post_link filter.
 */
function clarity_seo_audit_focus_edit_links( $link ) {
    if ( is_admin() && ! empty( $_GET['clarity_filter'] ) && $link ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change
        $link = add_query_arg( 'clarity_focus', '1', $link );
    }
    return $link;
}
add_filter( 'get_edit_post_link', 'clarity_seo_audit_focus_edit_links' );

function clarity_seo_audit_filter_notice() {
    global $pagenow;
    if ( $pagenow !== 'edit.php' || empty( $_GET['clarity_filter'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change

    $f = sanitize_key( $_GET['clarity_filter'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only param, no state change
    $labels = array(
        'missing_meta_title' => array( __( 'Posts missing a meta title', 'clarity-seo' ), __( 'These posts don\'t have a Clarity SEO meta title yet. Edit a post → fill the "SEO Title" field in the Clarity metabox. Or use', 'clarity-seo' ), 'tools' ),
        'missing_meta_desc'  => array( __( 'Posts missing a meta description', 'clarity-seo' ), __( 'These posts don\'t have a Clarity SEO meta description yet. Edit a post → fill the "Meta Description" field in the Clarity metabox. Or use', 'clarity-seo' ), 'tools' ),
        'short_content'      => array( __( 'Posts shorter than 300 words', 'clarity-seo' ), __( 'Search engines treat thin content poorly. Expand each post to at least 300 words covering the topic thoroughly.', 'clarity-seo' ), '' ),
        'low_density'        => array( __( 'Posts with low keyword density', 'clarity-seo' ), __( 'Your focus keyword appears less than 0.5% of the time. Edit the post and naturally include the keyword more often (don\'t overdo it — 1-2% is healthy).', 'clarity-seo' ), '' ),
        'no_internal_links'  => array( __( 'Posts without internal links', 'clarity-seo' ), __( 'Add at least one link to another page on your site. Internal links help search engines understand site structure and keep readers exploring.', 'clarity-seo' ), '' ),
        'low_readability'    => array( __( 'Posts with long paragraphs', 'clarity-seo' ), __( 'These posts have paragraphs over 150 words. Break them up — short paragraphs (40-80 words) read much easier on screen.', 'clarity-seo' ), '' ),
        'duplicate_title'    => array( __( 'Posts with duplicate titles', 'clarity-seo' ), __( 'Two or more posts share the same title — Google may treat them as duplicates. Rewrite at least one title to be unique.', 'clarity-seo' ), '' ),
    );
    if ( ! isset( $labels[ $f ] ) ) return;
    list( $title, $body, $tool ) = $labels[ $f ];

    $audit_url = admin_url( 'admin.php?page=clarity-seo-audit' );
    $tools_url = admin_url( 'admin.php?page=clarity-seo-settings#tools' );
    ?>
    <div class="notice notice-info" style="border-left-color:#6366F1;background:linear-gradient(135deg,#EEF2FF,#FFFFFF);padding:14px 18px;margin:16px 20px 16px 2px;">
        <h3 style="margin:0 0 6px;font-size:14px;font-weight:700;color:#0F0820;display:flex;align-items:center;gap:8px;">
            <span class="dashicons dashicons-shield-alt" style="color:#6366F1;"></span>
            <?php echo esc_html( $title ); ?>
        </h3>
        <p style="margin:0;font-size:13px;color:#475569;line-height:1.55;">
            <?php echo esc_html( $body ); ?>
            <?php if ( $tool === 'tools' ) : ?>
                <a href="<?php echo esc_url( $tools_url ); ?>" style="color:#4F46E5;font-weight:600;text-decoration:none;"><?php esc_html_e( 'Auto-generate for all posts →', 'clarity-seo' ); ?></a>.
            <?php endif; ?>
        </p>
        <p style="margin:8px 0 0;font-size:12px;color:#6B7280;">
            <a href="<?php echo esc_url( remove_query_arg( 'clarity_filter' ) ); ?>" style="color:#6B7280;"><?php esc_html_e( '× Clear filter', 'clarity-seo' ); ?></a> ·
            <a href="<?php echo esc_url( $audit_url ); ?>" style="color:#6B7280;"><?php esc_html_e( 'Back to SEO Audit', 'clarity-seo' ); ?></a>
        </p>
    </div>
    <?php
}
add_action( 'admin_notices', 'clarity_seo_audit_filter_notice' );

/**
 * Bust the content-filter cache when posts are saved — so the audit re-runs
 * accurately after a fix.
 */
function clarity_seo_audit_clear_filter_cache( $post_id ) {
    if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
    foreach ( array( 'short_content', 'low_density', 'no_internal_links', 'low_readability', 'duplicate_title' ) as $kind ) {
        delete_transient( 'clarity_audit_filter_' . $kind );
    }
}
add_action( 'save_post', 'clarity_seo_audit_clear_filter_cache' );
