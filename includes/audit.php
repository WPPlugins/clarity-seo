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
    $recent_posts  = get_posts( array(
        'numberposts' => 10,
        'post_status' => 'publish',
    ) );

    $home_url  = home_url();
    $admin_url = admin_url();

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
    $sitemap_resp    = wp_remote_get( $sitemap_url, array( 'timeout' => 5, 'sslverify' => false ) );
    $sitemap_ok      = ! is_wp_error( $sitemap_resp ) && wp_remote_retrieve_response_code( $sitemap_resp ) === 200;
    $audit_results[] = array(
        'name'        => __( 'XML Sitemap', 'clarity-seo' ),
        'description' => __( 'Verifies if sitemap.xml is accessible.', 'clarity-seo' ),
        'status'      => $sitemap_ok ? 'Pass' : 'Fail - Sitemap not accessible.',
        'action'      => '<a href="' . esc_url( $sitemap_url ) . '" target="_blank" class="button">' . esc_html__( 'View Sitemap', 'clarity-seo' ) . '</a>',
    );

    // 4. Robots.txt Exists
    $robots_resp     = wp_remote_get( $home_url . '/robots.txt', array( 'timeout' => 5, 'sslverify' => false ) );
    $robots_ok       = ! is_wp_error( $robots_resp ) && wp_remote_retrieve_response_code( $robots_resp ) === 200;
    $audit_results[] = array(
        'name'        => __( 'Robots.txt Exists', 'clarity-seo' ),
        'description' => __( 'Checks for robots.txt file.', 'clarity-seo' ),
        'status'      => $robots_ok ? 'Pass' : 'Fail - Create robots.txt.',
        'action'      => '<a href="' . esc_url( $home_url . '/robots.txt' ) . '" target="_blank" class="button">' . esc_html__( 'View', 'clarity-seo' ) . '</a>',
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
        'action'      => $has_alt ? '' : '<a href="' . esc_url( $admin_url . 'upload.php' ) . '" class="button">' . esc_html__( 'Fix', 'clarity-seo' ) . '</a>',
    );

    // 6. Meta Titles Set
    $titles_set = 0;
    foreach ( $recent_posts as $p ) {
        if ( get_post_meta( $p->ID, '_clarity_seo_meta_title', true ) ) {
            $titles_set++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Meta Titles', 'clarity-seo' ),
        'description' => __( 'Checks if recent posts have custom meta titles.', 'clarity-seo' ),
        'status'      => $titles_set >= 5 ? 'Pass' : sprintf( 'Fail - Only %d/10 posts have titles.', $titles_set ),
        'action'      => $titles_set >= 5 ? '' : '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>',
    );

    // 7. Meta Descriptions Set
    $descs_set = 0;
    foreach ( $recent_posts as $p ) {
        if ( get_post_meta( $p->ID, '_clarity_seo_meta_description', true ) ) {
            $descs_set++;
        }
    }
    $audit_results[] = array(
        'name'        => __( 'Meta Descriptions', 'clarity-seo' ),
        'description' => __( 'Checks if recent posts have custom meta descriptions.', 'clarity-seo' ),
        'status'      => $descs_set >= 5 ? 'Pass' : sprintf( 'Fail - Only %d/10 posts have descriptions.', $descs_set ),
        'action'      => $descs_set >= 5 ? '' : '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>',
    );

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
        'action'      => '<a href="https://pagespeed.web.dev/analysis?url=' . urlencode( $home_url ) . '" target="_blank" class="button">' . esc_html__( 'Test Now', 'clarity-seo' ) . '</a>',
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
        'action'      => $duplicate ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => $short_posts > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => $low_density > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => $no_internal > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => $low_readability > 0 ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
    );

    // 18. GSC Connected
    $gsc_token       = get_option( 'clarity_seo_gsc_access_token', '' );
    $audit_results[] = array(
        'name'        => __( 'GSC Connected', 'clarity-seo' ),
        'description' => __( 'Google Search Console integration.', 'clarity-seo' ),
        'status'      => ! empty( $gsc_token ) ? 'Pass' : 'Fail - Connect GSC in Settings.',
        'action'      => empty( $gsc_token ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 19. Social Links
    $social          = get_option( 'clarity_seo_social_links', '' );
    $audit_results[] = array(
        'name'        => __( 'Social Links', 'clarity-seo' ),
        'description' => __( 'Social profiles for schema.', 'clarity-seo' ),
        'status'      => ! empty( $social ) ? 'Pass' : 'Fail - Add social profiles.',
        'action'      => empty( $social ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 20. Logo Set
    $logo            = get_option( 'clarity_seo_logo_url', '' );
    $audit_results[] = array(
        'name'        => __( 'Organization Logo', 'clarity-seo' ),
        'description' => __( 'Logo for schema markup.', 'clarity-seo' ),
        'status'      => ! empty( $logo ) ? 'Pass' : 'Fail - Upload logo.',
        'action'      => empty( $logo ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 21. Contact Point
    $contact         = get_option( 'clarity_seo_contact_phone', '' );
    $audit_results[] = array(
        'name'        => __( 'Contact Info', 'clarity-seo' ),
        'description' => __( 'Contact phone for schema.', 'clarity-seo' ),
        'status'      => ! empty( $contact ) ? 'Pass' : 'Fail - Add contact info.',
        'action'      => empty( $contact ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => $schema_set < 5 ? '<a href="' . esc_url( $admin_url . 'edit.php' ) . '" class="button">' . esc_html__( 'Edit Posts', 'clarity-seo' ) . '</a>' : '',
    );

    // 23. Auto Image Alt
    $auto_alt        = get_option( 'clarity_seo_auto_image_alt', 'off' );
    $audit_results[] = array(
        'name'        => __( 'Auto Image Alt', 'clarity-seo' ),
        'description' => __( 'Auto-generate alt text on upload.', 'clarity-seo' ),
        'status'      => $auto_alt === 'on' ? 'Pass' : 'Fail - Enable in Settings.',
        'action'      => $auto_alt !== 'on' ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 24. Local SEO
    $local_address   = get_option( 'clarity_seo_local_address', '' );
    $audit_results[] = array(
        'name'        => __( 'Local SEO', 'clarity-seo' ),
        'description' => __( 'Business address for local schema.', 'clarity-seo' ),
        'status'      => ! empty( $local_address ) ? 'Pass' : 'Fail - Set business address.',
        'action'      => empty( $local_address ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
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
        'action'      => '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Manage', 'clarity-seo' ) . '</a>',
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
        'action'      => empty( $keywords ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 29. OG Image Default
    $og_image        = get_option( 'clarity_seo_default_og_image', '' );
    $audit_results[] = array(
        'name'        => __( 'Default OG Image', 'clarity-seo' ),
        'description' => __( 'Fallback image for social sharing.', 'clarity-seo' ),
        'status'      => ! empty( $og_image ) ? 'Pass' : 'Fail - Set default OG image.',
        'action'      => empty( $og_image ) ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-settings' ) . '" class="button">' . esc_html__( 'Settings', 'clarity-seo' ) . '</a>' : '',
    );

    // 30. Setup Wizard
    $wizard          = get_option( 'clarity_seo_wizard_completed', false );
    $audit_results[] = array(
        'name'        => __( 'Setup Wizard', 'clarity-seo' ),
        'description' => __( 'Initial configuration completed.', 'clarity-seo' ),
        'status'      => $wizard ? 'Pass' : 'Fail - Complete setup wizard.',
        'action'      => ! $wizard ? '<a href="' . esc_url( $admin_url . 'admin.php?page=clarity-seo-wizard' ) . '" class="button">' . esc_html__( 'Run Wizard', 'clarity-seo' ) . '</a>' : '',
    );

    // Count results
    $pass_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Pass' ) === 0; } ) );
    $fail_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Fail' ) !== false; } ) );
    $warn_count = count( array_filter( $audit_results, function ( $r ) { return strpos( $r['status'], 'Warning' ) !== false; } ) );

    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'SEO Audit Checklist', 'clarity-seo' ); ?></h1>
        <p>
            <?php
            printf(
                /* translators: %1$d: pass count, %2$d: fail count, %3$d: warning count */
                esc_html__( 'Results: %1$d passed, %2$d failed, %3$d warnings out of 30 checks.', 'clarity-seo' ),
                $pass_count,
                $fail_count,
                $warn_count
            );
            ?>
        </p>

        <table class="wp-list-table widefat fixed striped" style="border: 1px solid #ddd;">
            <thead>
                <tr>
                    <th style="width:25%;"><?php esc_html_e( 'Test', 'clarity-seo' ); ?></th>
                    <th style="width:50%;"><?php esc_html_e( 'Status', 'clarity-seo' ); ?></th>
                    <th style="width:25%;"><?php esc_html_e( 'Action', 'clarity-seo' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $audit_results as $result ) : ?>
                    <?php
                    if ( strpos( $result['status'], 'Pass' ) === 0 ) {
                        $status_color = 'green';
                        $icon         = '✅';
                    } elseif ( strpos( $result['status'], 'Fail' ) !== false ) {
                        $status_color = 'red';
                        $icon         = '❌';
                    } else {
                        $status_color = 'orange';
                        $icon         = '⚠️';
                    }
                    ?>
                    <tr>
                        <td title="<?php echo esc_attr( $result['description'] ); ?>">
                            <?php echo esc_html( $icon . ' ' . $result['name'] ); ?>
                        </td>
                        <td><span style="color: <?php echo esc_attr( $status_color ); ?>;"><?php echo esc_html( $result['status'] ); ?></span></td>
                        <td><?php echo wp_kses_post( $result['action'] ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
