<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function clarity_seo_breadcrumbs_shortcode() {
    $output = '<nav aria-label="breadcrumb"><ol class="breadcrumb">';

    // Home
    $output .= '<li class="breadcrumb-item"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'clarity-seo' ) . '</a></li>';

    if ( is_singular() ) {
        global $post;
        $ancestors = get_ancestors( $post->ID, 'page', 'post_type' );

        foreach ( array_reverse( $ancestors ) as $anc_id ) {
            $output .= '<li class="breadcrumb-item"><a href="' . esc_url( get_permalink( $anc_id ) ) . '">' . esc_html( get_the_title( $anc_id ) ) . '</a></li>';
        }

        // Current page (active)
        $output .= '<li class="breadcrumb-item active" aria-current="page">' . esc_html( get_the_title() ) . '</li>';
    }

    $output .= '</ol></nav>';

    return $output;
}
add_shortcode( 'clarity_seo_breadcrumbs', 'clarity_seo_breadcrumbs_shortcode' );