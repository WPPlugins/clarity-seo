<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Generate dynamic sitemap.xml
function clarity_seo_generate_sitemap() {
    if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
        return;
    }

    $request_uri  = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
    $request_path = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
    $sitemap_path = (string) wp_parse_url( home_url( '/sitemap.xml' ), PHP_URL_PATH );

    if ( '' === $sitemap_path || $request_path !== $sitemap_path ) {
        return;
    }

    status_header( 200 );
    header( 'Content-Type: application/xml; charset=UTF-8' );
    echo '<?xml version="1.0" encoding="UTF-8"?' . ">\n";
    ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
        xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
    <?php

    // === Posts & Pages ===
    $post_types = get_post_types( [ 'public' => true ], 'names' );
    unset( $post_types['attachment'] );

    $pages = get_posts( [
        'post_type'      => array_values( $post_types ),
        'post_status'    => 'publish',
        'numberposts'    => (int) apply_filters( 'clarity_seo_sitemap_limit', 2000 ),
        'orderby'        => 'modified',
        'order'          => 'DESC',
    ] );

    foreach ( $pages as $page ) {
        // Skip noindexed posts
        if ( get_post_meta( $page->ID, '_clarity_seo_noindex', true ) ) {
            continue;
        }

        $permalink   = get_permalink( $page->ID );
        $lastmod     = get_the_modified_date( 'c', $page->ID );
        $priority    = ( $page->ID == get_option( 'page_on_front' ) ) ? '1.0' : ( $page->post_type === 'product' ? '0.7' : '0.8' );
        $changefreq  = ( $page->post_type === 'post' ) ? 'daily' : ( $page->post_type === 'product' ? 'weekly' : 'monthly' );

        $og_image = get_post_meta( $page->ID, '_clarity_seo_og_image', true );
        if ( ! $og_image && has_post_thumbnail( $page->ID ) ) {
            $og_image = wp_get_attachment_url( get_post_thumbnail_id( $page->ID ) );
        }
        ?>
    <url>
        <loc><?php echo esc_url( $permalink ); ?></loc>
        <lastmod><?php echo esc_attr( $lastmod ); ?></lastmod>
        <changefreq><?php echo esc_attr( $changefreq ); ?></changefreq>
        <priority><?php echo esc_attr( $priority ); ?></priority>
        <?php if ( $og_image ) : ?>
        <image:image>
            <image:loc><?php echo esc_url( $og_image ); ?></image:loc>
            <image:title><?php echo esc_attr( get_the_title( $page->ID ) ); ?></image:title>
        </image:image>
        <?php endif; ?>
        <?php if ( has_block( 'video', $page->post_content ) && $og_image ) : ?>
        <video:video>
            <video:thumbnail_loc><?php echo esc_url( $og_image ); ?></video:thumbnail_loc>
            <video:title><?php echo esc_attr( get_the_title( $page->ID ) ); ?></video:title>
            <video:description><?php echo esc_attr( wp_trim_words( $page->post_excerpt, 20 ) ); ?></video:description>
        </video:video>
        <?php endif; ?>
        <?php if ( $page->post_type === 'post' ) : ?>
        <news:news>
            <news:publication>
                <news:name><?php echo esc_html( get_bloginfo( 'name' ) ); ?></news:name>
                <news:language><?php echo esc_attr( substr( get_locale(), 0, 2 ) ); ?></news:language>
            </news:publication>
            <news:publication_date><?php echo esc_attr( $lastmod ); ?></news:publication_date>
            <news:title><?php echo esc_attr( get_the_title( $page->ID ) ); ?></news:title>
        </news:news>
        <?php endif; ?>
    </url>
        <?php
    }

    // === Taxonomy Terms (categories, tags, etc.) ===
    $taxonomies = get_taxonomies( [ 'public' => true ], 'names' );

    foreach ( $taxonomies as $taxonomy ) {
        $terms = get_terms( [
            'taxonomy'   => $taxonomy,
            'hide_empty' => true,
        ] );

        if ( empty( $terms ) || is_wp_error( $terms ) ) {
            continue;
        }

        foreach ( $terms as $term ) {
            $permalink = get_term_link( $term );
            if ( is_wp_error( $permalink ) ) {
                continue;
            }

            // Get latest modified post in this term — NO tax_query → no warning!
            $object_ids = get_objects_in_term( $term->term_id, $taxonomy );
            if ( empty( $object_ids ) || is_wp_error( $object_ids ) ) {
                $lastmod = gmdate( 'c' );
            } else {
                $latest = get_posts( [
                    'post_type'              => 'any',
                    'post_status'            => 'publish',
                    'include'                => $object_ids,
                    'posts_per_page'         => 1,
                    'orderby'                => 'modified',
                    'order'                  => 'DESC',
                    'no_found_rows'          => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ] );
                $lastmod = ! empty( $latest ) ? get_the_modified_date( 'c', $latest[0] ) : gmdate( 'c' );
            }
            ?>
    <url>
        <loc><?php echo esc_url( $permalink ); ?></loc>
        <lastmod><?php echo esc_attr( $lastmod ); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
            <?php
        }
    }
    ?>
</urlset>
    <?php
    exit;
}
add_action( 'init', 'clarity_seo_generate_sitemap' );

// Virtual robots.txt — explicitly welcomes AI search crawlers (2.8.7+)
function clarity_seo_generate_robots_txt( $output, $public ) {
    if ( ! $public ) {
        return $output;
    }
    $output .= "User-agent: *\n";
    $output .= "Allow: /\n";
    $output .= "Sitemap: " . esc_url( home_url( '/sitemap.xml' ) ) . "\n";
    $output .= "\n# AI search crawlers — welcomed by Clarity SEO\n";
    $ai_bots = array(
        'GPTBot',          // OpenAI
        'ChatGPT-User',    // ChatGPT browsing
        'OAI-SearchBot',   // OpenAI SearchGPT
        'Claude-Web',      // Anthropic
        'ClaudeBot',       // Anthropic
        'anthropic-ai',    // Anthropic legacy
        'PerplexityBot',   // Perplexity
        'Perplexity-User', // Perplexity browsing
        'Google-Extended', // Google AI training
        'Applebot-Extended', // Apple Intelligence
        'Bytespider',      // ByteDance (Doubao)
        'CCBot',           // Common Crawl (used by many LLMs)
    );
    $allow_ai = apply_filters( 'clarity_seo_allow_ai_crawlers', true );
    foreach ( $ai_bots as $bot ) {
        $output .= "User-agent: {$bot}\n";
        $output .= ( $allow_ai ? "Allow: /\n\n" : "Disallow: /\n\n" );
    }
    // Inform AI crawlers about the structured llms.txt summary
    $output .= "# llms.txt — site summary for AI crawlers (https://llmstxt.org/)\n";
    $output .= "# Discover at: " . esc_url( home_url( '/llms.txt' ) ) . "\n";
    return $output;
}
add_filter( 'robots_txt', 'clarity_seo_generate_robots_txt', 10, 2 );