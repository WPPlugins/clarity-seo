<?php
/**
 * Breadcrumbs with Schema.org markup
 *
 * @package Clarity_SEO
 * @since 1.3.0
 * @updated 2.4.0 - Added category support, schema markup, archive support
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Breadcrumbs shortcode
 *
 * @return string Breadcrumb HTML.
 */
function clarity_seo_breadcrumbs_shortcode() {
    $items  = array();
    $output = '';

    // Home
    $items[] = array(
        'url'  => home_url( '/' ),
        'name' => __( 'Home', 'clarity-seo' ),
    );

    if ( is_singular() ) {
        global $post;

        // Post type with category
        if ( 'post' === $post->post_type ) {
            $categories = get_the_category( $post->ID );
            if ( ! empty( $categories ) ) {
                $cat     = $categories[0];
                $parents = get_ancestors( $cat->term_id, 'category' );
                foreach ( array_reverse( $parents ) as $parent_id ) {
                    $parent  = get_category( $parent_id );
                    $items[] = array(
                        'url'  => get_category_link( $parent_id ),
                        'name' => $parent->name,
                    );
                }
                $items[] = array(
                    'url'  => get_category_link( $cat->term_id ),
                    'name' => $cat->name,
                );
            }
        }

        // Page ancestors
        if ( 'page' === $post->post_type ) {
            $ancestors = get_ancestors( $post->ID, 'page', 'post_type' );
            foreach ( array_reverse( $ancestors ) as $anc_id ) {
                $items[] = array(
                    'url'  => get_permalink( $anc_id ),
                    'name' => get_the_title( $anc_id ),
                );
            }
        }

        // Current page
        $items[] = array(
            'url'  => '',
            'name' => get_the_title(),
        );

    } elseif ( is_category() || is_tag() || is_tax() ) {
        $term    = get_queried_object();
        $items[] = array(
            'url'  => '',
            'name' => $term->name,
        );

    } elseif ( is_search() ) {
        $items[] = array(
            'url'  => '',
            /* translators: %s: search query */
            'name' => sprintf( __( 'Search: %s', 'clarity-seo' ), get_search_query() ),
        );

    } elseif ( is_archive() ) {
        $items[] = array(
            'url'  => '',
            'name' => get_the_archive_title(),
        );
    }

    // Build HTML with schema
    $output .= '<nav aria-label="breadcrumb" class="clarity-breadcrumbs">';
    $output .= '<ol class="breadcrumb" itemscope itemtype="https://schema.org/BreadcrumbList">';

    foreach ( $items as $position => $item ) {
        $pos     = $position + 1;
        $is_last = ( $pos === count( $items ) );

        $output .= '<li class="breadcrumb-item' . ( $is_last ? ' active' : '' ) . '" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">';

        if ( ! $is_last && $item['url'] ) {
            $output .= '<a href="' . esc_url( $item['url'] ) . '" itemprop="item"><span itemprop="name">' . esc_html( $item['name'] ) . '</span></a>';
        } else {
            $output .= '<span itemprop="name">' . esc_html( $item['name'] ) . '</span>';
        }

        $output .= '<meta itemprop="position" content="' . esc_attr( $pos ) . '">';
        $output .= '</li>';
    }

    $output .= '</ol></nav>';

    return $output;
}
add_shortcode( 'clarity_seo_breadcrumbs', 'clarity_seo_breadcrumbs_shortcode' );
