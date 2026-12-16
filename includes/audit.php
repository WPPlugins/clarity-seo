<?php
/**
 * SEO Audit Checklist
 * 30-point dynamic SEO health check
 *
 * @package Clarity_SEO
 * @since 2.1.0
 * @updated 2.4.0 - Fixed bugs, improved performance, better checks
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Audit page callback
 */
function clarity_seo_audit_page() {
    $audit_results = array();
    // Full-site stats (cached 1h). Still pull a small sample for live checks
    // that don't aggregate well across all posts.
    $site_stats   = function_exists( 'clarity_seo_get_site_audit_stats' ) ? clarity_seo_get_site_audit_stats() : array( 'total' => 0 );
    $recent_posts  = get_posts( array(
        'numberposts' => 10,
        'post_status' => 'publish',
    ) );

    $home_url  = home_url();
    $admin_url = admin_url();
    $local_ssl = apply_filters( 'https_local_ssl_verify', false );

    // Track last audit run timestamp.
    update_option( 'clarity_seo_audit_last_run', time(), false );

    // 1. HTTPS Enabled
    $is_https        = is_ssl();
    $audit_results[] = array(
        'name'        => __( 'HTTPS Enabled', 'clarity-seo' ),
        'description' => __( 'Checks if your site uses HTTPS.', 'clarity-seo' ),
        'status'      => $is_https ? 'Pass' : 'Fail - Enable SSL for security and SEO.',
        'action'      => $is_https ? '' : '<a href="https://wordpress.org/documentation/article/https-for-wordpress/" target="_blank" class="button">' . esc_html__( 'Learn How', 'clarity-seo' ) . '</a>',
    );

    // 2. Permalink Structure
    $has_permalinks  = (bool) get_option( 'permalink_structure' );
    $audit_results[] = array(
        'name'        => __( 'Permalink Structure', 'clarity-seo' ),
        'description' => __( 'Ensures user-friendly URL structures.', 'clarity-seo' ),
        'status'      => $has_permalinks ? 'Pass' : 'Fail - Use pretty permalinks like /%postname%/.',
        'action'      => '<a href="' . esc_url( $admin_url . 'options-permalink.php' ) . '" class="button">' . esc_html__( 'Check', 'clarity-seo' ) . '</a>',
    );

    // 3. XML Sitemap Exists
    $sitemap_url     = $home_url . '/sitemap.xml';
    $sitemap_resp    = wp_remote_get( $sitemap_url, array( 'timeout' => 5, 'sslverify' => $local_ssl ) );
    $sitemap_ok      = ! is_wp_error( $sitemap_resp ) && wp_remote_retrieve_response_code( $sitemap_resp ) === 200;
    $audit_results[] = array(
        'name'        => __( 'XML Sitemap', 'clarity-seo' ),
        'description' => __( 'Verifies if sitemap.xml is accessible.', 'clarity-seo' ),
        'status'      => $sitemap_ok ? 'Pass' : 'Fail - Sitemap not accessible.',
        'action'      => '<a href="' . esc_url( $sitemap_url ) . '" target="_blank" rel="noopener noreferrer" class="button">' . esc_html__( 'View Sitemap', 'clarity-seo' ) . '</a>',
    );

    // 4. Robots.txt Exists
    $robots_resp     = wp_remote_get( $home_url . '/robots.txt', array( 'timeout' => 5, 'sslverify' => $local_ssl ) );
    $robots_ok       = ! is_wp_error( $robots_resp ) && wp_remote_retrieve_response_code( $robots_resp ) === 200;
    $audit_results[] = array(
        'name'        => __( 'Robots.txt Exists', 'clarity-seo' ),
        'description' => __( 'Checks for robots.txt file.', 'clarity-seo' ),
        'status'      => $robots_ok ? 'Pass' : 'Fail - Create robots.txt.',
        'action'      => '<a href="' . esc_url( $home_url . '/robots.txt' ) . '" target="_blank" rel="noopener noreferrer" class="button">' . esc_html__( 'View', 'clarity-seo' ) . '</a>',
    );

    // 5. Alt Tags on Images
    $missing_alt   = array();
    foreach ( $recent_posts as $p ) {
        if ( preg_match_all( '/<img [^>]*>/i', $p->post_content, $imgs ) ) {
            foreach ( $imgs[0] as $img ) {
                if ( strpos( $img, 'alt=' ) === false || preg_match( '/alt=[\'"]\s*[\'"]/', $img ) ) {
                    $missing_alt[] = $p->post_title;
                    break;
                }
            }
        }
    }
    $has_alt         = empty( $missing_alt );
    $audit_results[] = array(
        'name'        => __( 'Image Alt Tags', 'clarity-seo' ),
        'description' => __( 'Ensures images have alt attributes.', 'clarity-seo' ),
        'status'      => $has_alt ? 'Pass' : 'Fail - Missing alt in: ' . implode( ', ', array_unique( array_slice( $missing_alt, 0, 3 ) ) ),
        'action'      => $has_alt ? '' : '<a href="' . esc_url( $admin_url . 'upload.php?mode=list&author=&clarity_filter=missing_alt' ) . '" class="button">' . esc_html__( 'Add alt text →', 'clarity-seo' ) . '</a>',
    );

    // 6. Meta Titles Set — full-site coverage check (handles empty-site case).
    $real_total   = (int) ( $site_stats['total'] ?? 0 );
    $titles_with  = (int) ( $site_stats['with_meta_title'] ?? 0 );
    if ( $real_total === 0 ) {
        $audit_results[] = array(
            'name'        => __( 'Meta Titles', 'clarity-seo' ),
            'description' => __( 'Add at least one post to start the audit.', 'clarity-seo' ),
            'status'      => 'Warning - No published posts yet — add one to start the audit.',
            'action'      => '<a href="' . esc_url( $admin_url . 'post-new.php' ) . '" class="button">' . esc_html__( 'Add post →', 'clarity-seo' ) . '</a>',
        );
        $audit_results[] = array(
            'name'        => __( 'Meta Descriptions', 'clarity-seo' ),
            'description' => __( 'Add at least one post to start the audit.', 'clarity-seo' ),
            'status'      => 'Warning - No published posts yet — add one to start the audit.',
            'action'      => '<a href="' . esc_url( $admin_url . 'post-new.php' ) . '" class="button">' . esc_html__( 'Add post →', 'clarity-seo' ) . '</a>',
        );
    } else {
        $titles_pct = round( ( $titles_with / $real_total ) * 100 );
        $audit_results[] = array(
            'name'        => __( 'Meta Titles', 'clarity-seo' ),
            'description' => __( 'Posts and pages with a Clarity SEO meta title.', 'clarity-seo' ),
            'status'      => $titles_pct >= 80 ? sprintf( 'Pass — %d/%d (%d%%) posts have meta titles.', $titles_with, $real_total, $titles_pct ) : sprintf( 'Fail - %d/%d (%d%%) posts have meta titles.', $titles_with, $real_total, $titles_pct ),
            'action'      => $titles_pct >= 80 ? '' : '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#tools' ) . '" class="button">' . esc_html__( 'Auto-generate missing →', 'clarity-seo' ) . '</a>',
        );

        $descs_with = (int) ( $site_stats['with_meta_desc'] ?? 0 );
        $descs_pct  = round( ( $descs_with / $real_total ) * 100 );
        $audit_results[] = array(
            'name'        => __( 'Meta Descriptions', 'clarity-seo' ),
            'description' => __( 'Posts and pages with a Clarity SEO meta description.', 'clarity-seo' ),
            'status'      => $descs_pct >= 80 ? sprintf( 'Pass — %d/%d (%d%%) posts have descriptions.', $descs_with, $real_total, $descs_pct ) : sprintf( 'Fail - %d/%d (%d%%) posts have descriptions.', $descs_with, $real_total, $descs_pct ),
            'action'      => $descs_pct >= 80 ? '' : '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#tools' ) . '" class="button">' . esc_html__( 'Auto-generate missing →', 'clarity-seo' ) . '</a>',
        );
    }

    // 8. Canonical Tags (Clarity SEO outputs these automatically)
    $audit_results[] = array(
        'name'        => __( 'Canonical Tags', 'clarity-seo' ),
        'description' => __( 'Ensures canonical URLs are set.', 'clarity-seo' ),
        'status'      => 'Pass - Clarity SEO adds canonical tags automatically.',
        'action'      => '',
    );

    // 9. Mobile Friendly (check viewport meta)
    $audit_results[] = array(
        'name'        => __( 'Mobile Friendly', 'clarity-seo' ),
        'description' => __( 'Check with Google Mobile-Friendly Test.', 'clarity-seo' ),
        'status'      => 'Warning - Test with Google.',
        'action'      => '<a href="https://search.google.com/test/mobile-friendly?url=' . urlencode( $home_url ) . '" target="_blank" class="button">' . esc_html__( 'Test Now', 'clarity-seo' ) . '</a>',
    );

    // 10. Page Speed
    $audit_results[] = array(
        'name'        => __( 'Page Speed', 'clarity-seo' ),
        'description' => __( 'Test site speed with PageSpeed Insights.', 'clarity-seo' ),
        'status'      => 'Warning - Test with Google PageSpeed.',
        'action'      => '<a href="https://pagespeed.web.dev/report?url=' . urlencode( $home_url ) . '&form_factor=mobile" target="_blank" class="button">' . esc_html__( 'Test Now', 'clarity-seo' ) . '</a>',
    );

    // 11. Broken Links (simplified check - no HTTP requests for performance)
    $audit_results[] = array(
        'name'        => __( 'Broken Links', 'clarity-seo' ),
        'description' => __( 'Check 404 monitor for broken internal links.', 'clarity-seo' ),
        'status'      => clarity_seo_get_404_count() > 0 ? 'Warning - ' . clarity_seo_get_404_count() . ' 404 errors logged.' : 'Pass - No 404s logged.',
        'action'      => '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-404' ) . '" class="button">' . esc_html__( 'View 404s', 'clarity-seo' ) . '</a>',
    );

    // 12. Duplicate Titles
    $titles    = array_map( function ( $p ) { return $p->post_title; }, $recent_posts );
    $duplicate = count( $titles ) !== count( array_unique( $titles ) );
    $audit_results[] = array(
        'name'        => __( 'Duplicate Titles', 'clarity-seo' ),
        'description' => __( 'Checks for duplicate post titles.', 'clarity-seo' ),
        'status'      => ! $duplicate ? 'Pass' : 'Fail - Duplicate titles found.',
        'action'      => $duplicate ? '<a href="' . esc_url( $admin_url . 'edit.php?clarity_filter=duplicate_title' ) . '" class="button">' . esc_html__( 'Show duplicates →', 'clarity-seo' ) . '</a>' : '',
    );

    // 13. Content Length
    $short_posts = 0;
    foreach ( $recent_posts as $p ) {
        if ( str_word_count( wp_strip_all_tags( $p->post_content ) ) < 300 ) {
            $short_posts++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Content Length', 'clarity-seo' ),
        'description' => __( 'Posts should have 300+ words for SEO.', 'clarity-seo' ),
        'status'      => $short_posts === 0 ? 'Pass' : sprintf( 'Warning - %d posts under 300 words.', $short_posts ),
        'action'      => $short_posts > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php?clarity_filter=short_content' ) . '" class="button">' . esc_html__( 'Show short posts →', 'clarity-seo' ) . '</a>' : '',
    );

    // 14. Keyword Density
    $low_density = 0;
    foreach ( $recent_posts as $p ) {
        $focus = get_post_meta( $p->ID, '_clarity_seo_focus_keywords', true );
        if ( $focus ) {
            $content = wp_strip_all_tags( $p->post_content );
            $words   = str_word_count( $content );
            if ( $words > 0 ) {
                $density = ( substr_count( strtolower( $content ), strtolower( $focus ) ) / $words ) * 100;
                if ( $density < 0.5 ) {
                    $low_density++;
                }
            }
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Keyword Density', 'clarity-seo' ),
        'description' => __( 'Checks focus keyword usage.', 'clarity-seo' ),
        'status'      => $low_density === 0 ? 'Pass' : sprintf( 'Warning - %d posts with low density.', $low_density ),
        'action'      => $low_density > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php?clarity_filter=low_density' ) . '" class="button">' . esc_html__( 'Show low-density posts →', 'clarity-seo' ) . '</a>' : '',
    );

    // 15. Internal Links
    $no_internal = 0;
    foreach ( $recent_posts as $p ) {
        if ( substr_count( $p->post_content, home_url() ) < 1 ) {
            $no_internal++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Internal Links', 'clarity-seo' ),
        'description' => __( 'Ensures posts have internal links.', 'clarity-seo' ),
        'status'      => $no_internal === 0 ? 'Pass' : sprintf( 'Warning - %d posts lack internal links.', $no_internal ),
        'action'      => $no_internal > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php?clarity_filter=no_internal_links' ) . '" class="button">' . esc_html__( 'Show posts →', 'clarity-seo' ) . '</a>' : '',
    );

    // 16. External Links
    $no_external = 0;
    $host        = wp_parse_url( home_url(), PHP_URL_HOST );
    foreach ( $recent_posts as $p ) {
        if ( preg_match_all( '/<a\s+[^>]*href=["\']https?:\/\/([^"\'\/]+)/i', $p->post_content, $links ) ) {
            $has_external = false;
            foreach ( $links[1] as $link_host ) {
                if ( $link_host !== $host ) {
                    $has_external = true;
                    break;
                }
            }
            if ( ! $has_external ) {
                $no_external++;
            }
        } else {
            $no_external++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'External Links', 'clarity-seo' ),
        'description' => __( 'External links add credibility.', 'clarity-seo' ),
        'status'      => $no_external <= 3 ? 'Pass' : 'Warning - Consider adding external links.',
        'action'      => '',
    );

    // 17. Readability Score
    $low_readability = 0;
    foreach ( $recent_posts as $p ) {
        $content   = wp_strip_all_tags( $p->post_content );
        $words     = str_word_count( $content );
        $sentences = preg_match_all( '/[.!?]+/', $content ) ?: 1;
        preg_match_all( '/[aeiouy]+/i', $content, $syllable_matches );
        $syllables = count( $syllable_matches[0] );
        if ( $words > 0 && $syllables > 0 ) {
            $score = 206.835 - ( 1.015 * ( $words / $sentences ) ) - ( 84.6 * ( $syllables / $words ) );
            if ( $score < 60 ) {
                $low_readability++;
            }
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Readability', 'clarity-seo' ),
        'description' => __( 'Flesch-Kincaid score above 60.', 'clarity-seo' ),
        'status'      => $low_readability === 0 ? 'Pass' : sprintf( 'Warning - %d posts score below 60.', $low_readability ),
        'action'      => $low_readability > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php?clarity_filter=low_readability' ) . '" class="button">' . esc_html__( 'Show posts →', 'clarity-seo' ) . '</a>' : '',
    );

    // 18. GSC Connected — passes if connected via Site Kit OR via a manual token.
    $gsc_token        = get_option( 'clarity_seo_gsc_access_token', '' );
    $sitekit_gsc      = function_exists( 'clarity_seo_sitekit_gsc_connected' ) && clarity_seo_sitekit_gsc_connected();
    $gsc_pass         = $sitekit_gsc || ! empty( $gsc_token );
    $gsc_status_text  = $sitekit_gsc
        ? 'Pass — connected via Google Site Kit.'
        : ( ! empty( $gsc_token ) ? 'Pass — connected via manual token.' : 'Fail - Connect Search Console to track keyword performance.' );
    $audit_results[] = array(
        'name'        => __( 'GSC Connected', 'clarity-seo' ),
        'description' => __( 'Google Search Console integration — pulls keyword data into Clarity.', 'clarity-seo' ),
        'status'      => $gsc_status_text,
        'action'      => $gsc_pass
            ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#gsc' ) . '" class="button">' . esc_html__( 'View data', 'clarity-seo' ) . '</a>'
            : '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#gsc' ) . '" class="button">' . esc_html__( 'Connect Search Console', 'clarity-seo' ) . '</a>',
    );

    // 19. Social Links
    $social          = get_option( 'clarity_seo_social_links', '' );
    $audit_results[] = array(
        'name'        => __( 'Social Links', 'clarity-seo' ),
        'description' => __( 'Social profiles for schema.', 'clarity-seo' ),
        'status'      => ! empty( $social ) ? 'Pass' : 'Fail - Add social profiles.',
        'action'      => empty( $social ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#general' ) . '" class="button">' . esc_html__( 'Add social →', 'clarity-seo' ) . '</a>' : '',
    );

    // 20. Logo Set
    $logo            = get_option( 'clarity_seo_logo_url', '' );
    $audit_results[] = array(
        'name'        => __( 'Organization Logo', 'clarity-seo' ),
        'description' => __( 'Logo for schema markup.', 'clarity-seo' ),
        'status'      => ! empty( $logo ) ? 'Pass' : 'Fail - Upload logo.',
        'action'      => empty( $logo ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#general' ) . '" class="button">' . esc_html__( 'Add logo →', 'clarity-seo' ) . '</a>' : '',
    );

    // 21. Contact Point
    $contact         = get_option( 'clarity_seo_contact_phone', '' );
    $audit_results[] = array(
        'name'        => __( 'Contact Info', 'clarity-seo' ),
        'description' => __( 'Contact phone for schema.', 'clarity-seo' ),
        'status'      => ! empty( $contact ) ? 'Pass' : 'Fail - Add contact info.',
        'action'      => empty( $contact ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#general' ) . '" class="button">' . esc_html__( 'Add contact →', 'clarity-seo' ) . '</a>' : '',
    );

    // 22. Schemas Implemented
    $schema_set = 0;
    foreach ( $recent_posts as $p ) {
        if ( get_post_meta( $p->ID, '_clarity_seo_type', true ) ) {
            $schema_set++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Schema Markup', 'clarity-seo' ),
        'description' => __( 'Schema types set on posts.', 'clarity-seo' ),
        'status'      => $schema_set >= 5 ? 'Pass' : sprintf( 'Warning - Only %d/10 posts have schema.', $schema_set ),
        'action'      => $schema_set < 5 ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#schema' ) . '" class="button">' . esc_html__( 'Schema settings →', 'clarity-seo' ) . '</a>' : '',
    );

    // 23. Auto Image Alt
    $auto_alt        = get_option( 'clarity_seo_auto_image_alt', 'off' );
    $audit_results[] = array(
        'name'        => __( 'Auto Image Alt', 'clarity-seo' ),
        'description' => __( 'Auto-generate alt text on upload.', 'clarity-seo' ),
        'status'      => $auto_alt === 'on' ? 'Pass' : 'Fail - Enable in Settings.',
        'action'      => $auto_alt !== 'on' ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#schema' ) . '" class="button">' . esc_html__( 'Enable auto-alt →', 'clarity-seo' ) . '</a>' : '',
    );

    // 24. Local SEO
    $local_address   = get_option( 'clarity_seo_local_address', '' );
    $audit_results[] = array(
        'name'        => __( 'Local SEO', 'clarity-seo' ),
        'description' => __( 'Business address for local schema.', 'clarity-seo' ),
        'status'      => ! empty( $local_address ) ? 'Pass' : 'Fail - Set business address.',
        'action'      => empty( $local_address ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#schema' ) . '" class="button">' . esc_html__( 'Add address →', 'clarity-seo' ) . '</a>' : '',
    );

    // 25. Breadcrumbs
    $audit_results[] = array(
        'name'        => __( 'Breadcrumbs', 'clarity-seo' ),
        'description' => __( 'Use [clarity_seo_breadcrumbs] shortcode.', 'clarity-seo' ),
        'status'      => 'Pass - Available via shortcode.',
        'action'      => '',
    );

    // 26. Redirects
    $redirects       = get_option( 'clarity_seo_redirects', array() );
    $audit_results[] = array(
        'name'        => __( 'Redirects', 'clarity-seo' ),
        'description' => __( 'Redirect manager configured.', 'clarity-seo' ),
        'status'      => ! empty( $redirects ) ? 'Pass - ' . count( $redirects ) . ' redirects active.' : 'Warning - No redirects configured.',
        'action'      => '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#redirects' ) . '" class="button">' . esc_html__( 'Manage →', 'clarity-seo' ) . '</a>',
    );

    // 27. 404 Errors
    $total_404s      = clarity_seo_get_404_count();
    $audit_results[] = array(
        'name'        => __( '404 Errors', 'clarity-seo' ),
        'description' => __( 'Monitor broken URLs.', 'clarity-seo' ),
        'status'      => $total_404s === 0 ? 'Pass - No 404s' : sprintf( 'Warning - %d 404 errors logged.', $total_404s ),
        'action'      => '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-404' ) . '" class="button">' . esc_html__( 'View', 'clarity-seo' ) . '</a>',
    );

    // 28. Keyword Tracking
    $keywords        = get_option( 'clarity_seo_tracked_keywords', array() );
    $audit_results[] = array(
        'name'        => __( 'Keyword Tracking', 'clarity-seo' ),
        'description' => __( 'Track keyword positions via GSC.', 'clarity-seo' ),
        'status'      => ! empty( $keywords ) ? 'Pass - Tracking ' . count( $keywords ) . ' keywords.' : 'Fail - Add keywords to track.',
        'action'      => empty( $keywords ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#schema' ) . '" class="button">' . esc_html__( 'Add keywords →', 'clarity-seo' ) . '</a>' : '',
    );

    // 29. OG Image Default
    $og_image        = get_option( 'clarity_seo_default_og_image', '' );
    $audit_results[] = array(
        'name'        => __( 'Default OG Image', 'clarity-seo' ),
        'description' => __( 'Fallback image for social sharing.', 'clarity-seo' ),
        'status'      => ! empty( $og_image ) ? 'Pass' : 'Fail - Set default OG image.',
        'action'      => empty( $og_image ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings#general' ) . '" class="button">' . esc_html__( 'Set OG image →', 'clarity-seo' ) . '</a>' : '',
    );

    // 30. Setup Wizard
    $wizard          = (bool) get_option( 'clarity_seo_wizard_complete', false ) || (bool) get_option( 'clarity_seo_wizard_completed', false );
    $audit_results[] = array(
        'name'        => __( 'Setup Wizard', 'clarity-seo' ),
        'description' => __( 'Initial configuration completed.', 'clarity-seo' ),
        'status'      => $wizard ? 'Pass' : 'Fail - Complete setup wizard.',
        'action'      => ! $wizard ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-wizard' ) . '" class="button">' . esc_html__( 'Run Wizard', 'clarity-seo' ) . '</a>' : '',
    );

    // 31. AI Search Readiness (/llms.txt & AI Crawlers)
    $llms_url        = $home_url . '/llms.txt';
    $llms_resp       = wp_remote_get( $llms_url, array( 'timeout' => 5, 'sslverify' => $local_ssl ) );
    $llms_ok         = ! is_wp_error( $llms_resp ) && 200 === (int) wp_remote_retrieve_response_code( $llms_resp ) && false !== strpos( (string) wp_remote_retrieve_body( $llms_resp ), '# ' );
    $ai_allowed      = (bool) apply_filters( 'clarity_seo_allow_ai_crawlers', true );
    $ai_ready        = $llms_ok && $ai_allowed;
    $audit_results[] = array(
        'name'        => __( 'AI Search Readiness (/llms.txt)', 'clarity-seo' ),
        'description' => __( 'Verifies /llms.txt is reachable and AI crawlers (GPTBot, ClaudeBot, PerplexityBot) are welcomed.', 'clarity-seo' ),
        'status'      => $ai_ready
            ? 'Pass — /llms.txt live and AI crawlers allowed.'
            : ( ! $llms_ok ? 'Warning - /llms.txt not responding (flush Permalinks in Settings → Permalinks).' : 'Warning - AI crawlers are currently disallowed via filter.' ),
        'action'      => '<a href="' . esc_url( $llms_url ) . '" target="_blank" rel="noopener noreferrer" class="button">' . esc_html__( 'View /llms.txt →', 'clarity-seo' ) . '</a>',
    );

    // Count results
    $pass_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Pass' ) === 0; } ) );
    $fail_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Fail' ) !== false; } ) );
    $warn_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Warning' ) !== false; } ) );

    ?>
    <div class="wrap">
        <?php clarity_seo_render_admin_header( __( 'SEO Audit', 'clarity-seo' ), __( 'Run 30+ automated SEO checks across your site.', 'clarity-seo' ) ); ?>

        <div class="clarity-card" style="margin-bottom:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <div>
                    <h2 style="margin:0 0 4px;font-size:18px;font-weight:700;color:#0F0820;">
                        <?php /* translators: %1$d, %2$d, %3$d = dynamic value */ ?>
                        <?php echo esc_html( sprintf( esc_html__( '%1$d passed · %2$d warnings · %3$d failed', 'clarity-seo' ), $pass_count, $warn_count, $fail_count ) ); ?>
                    </h2>
                    <p style="margin:0;color:#6B7280;font-size:13px;"><?php esc_html_e( 'Filter the results below to focus on what needs fixing.', 'clarity-seo' ); ?></p>
                </div>
                <div class="clarity-audit-filter">
                    <?php /* translators: %d = dynamic value */ ?>
                    <button data-filter="all" class="is-active"><?php printf( esc_html__( 'All (%d)', 'clarity-seo' ), count( $audit_results ) ); ?></button>
                    <?php /* translators: %d = dynamic value */ ?>
                    <button data-filter="fail" style="color:#EF4444;"><?php echo esc_html( sprintf( esc_html__( 'Failed (%d)', 'clarity-seo' ), $fail_count ) ); ?></button>
                    <?php /* translators: %d = dynamic value */ ?>
                    <button data-filter="warn" style="color:#F59E0B;"><?php echo esc_html( sprintf( esc_html__( 'Warnings (%d)', 'clarity-seo' ), $warn_count ) ); ?></button>
                    <?php /* translators: %d = dynamic value */ ?>
                    <button data-filter="pass" style="color:#10B981;"><?php echo esc_html( sprintf( esc_html__( 'Passed (%d)', 'clarity-seo' ), $pass_count ) ); ?></button>
                </div>
            </div>
        </div>

        <div class="clarity-audit-grid">
            <?php foreach ( $audit_results as $result ) :
                if ( strpos( $result['status'], 'Pass' ) === 0 ) {
                    $cls = 'is-pass'; $badge = __( 'Pass', 'clarity-seo' ); $badge_color = '#10B981';
                } elseif ( strpos( $result['status'], 'Fail' ) !== false ) {
                    $cls = 'is-fail'; $badge = __( 'Fail', 'clarity-seo' ); $badge_color = '#EF4444';
                } else {
                    $cls = 'is-warn'; $badge = __( 'Warning', 'clarity-seo' ); $badge_color = '#F59E0B';
                }
                // Detect auto-fixable items (we have bulk-generate for meta, image-seo for alt text)
                $is_autofixable = (bool) preg_match( '/(meta|description|title|alt|sitemap|canonical)/i', $result['name'] );
                $autofix_url = null;
                if ( $is_autofixable && $cls !== 'is-pass' ) {
                    if ( preg_match( '/meta|title|description/i', $result['name'] ) ) {
                        $autofix_url = admin_url( 'admin.php?page=clarity-seo#quick-optimize' );
                    } elseif ( preg_match( '/sitemap/i', $result['name'] ) ) {
                        $autofix_url = home_url( '/sitemap.xml' );
                    } elseif ( preg_match( '/canonical/i', $result['name'] ) ) {
                        $autofix_url = admin_url( 'admin.php?page=clarity-seo-settings' );
                    }
                }
                ?>
                <div class="clarity-audit-item <?php echo esc_attr( $cls ); ?>">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <div class="clarity-audit-item__title"><?php echo esc_html( $result['name'] ); ?></div>
                        <span style="font-size:10px;font-weight:800;letter-spacing:1px;padding:2px 8px;border-radius:999px;background:<?php echo esc_attr( $badge_color ); ?>15;color:<?php echo esc_attr( $badge_color ); ?>;text-transform:uppercase;"><?php echo esc_html( $badge ); ?></span>
                    </div>
                    <div class="clarity-audit-item__status"><?php echo esc_html( $result['description'] ); ?></div>
                    <?php if ( ! empty( $result['action'] ) ) : ?>
                        <div style="font-size:11px;color:#6B7280;"><?php echo wp_kses_post( $result['action'] ); ?></div>
                    <?php endif; ?>
                    <?php if ( $autofix_url && $cls !== 'is-pass' ) : ?>
                        <a class="clarity-audit-item__autofix" href="<?php echo esc_url( $autofix_url ); ?>" <?php if ( strpos( $autofix_url, 'sitemap' ) !== false ) echo 'target="_blank"'; ?>>
                            <?php esc_html_e( '⚡ Fix this →', 'clarity-seo' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}
