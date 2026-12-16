<?php
/**
 * Local SEO: LocalBusiness schema
 *
 * @package Clarity_SEO
 * @since 2.0.0
 * @updated 2.4.0 - Use wp_json_encode for safe output
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_head', 'clarity_seo_local_business', 1 );

/**
 * Output LocalBusiness schema if type is selected
 */
function clarity_seo_local_business() {
    if ( ! is_singular() ) {
        return;
    }

    $post_id = get_the_ID();
    if ( get_post_meta( $post_id, '_clarity_seo_type', true ) !== 'LocalBusiness' ) {
        return;
    }

    $local_address = get_option( 'clarity_seo_local_address', '' );
    $local_geo     = get_option( 'clarity_seo_local_geo', '' );
    $geo_array     = $local_geo ? array_map( 'trim', explode( ',', $local_geo ) ) : array();

    $data = array(
        '@context' => 'https://schema.org',
        '@type'    => 'LocalBusiness',
        'name'     => get_bloginfo( 'name' ),
        'url'      => home_url( '/' ),
    );

    if ( $local_address ) {
        $data['address'] = array(
            '@type'         => 'PostalAddress',
            'streetAddress' => $local_address,
        );
    }

    if ( count( $geo_array ) === 2 ) {
        $data['geo'] = array(
            '@type'     => 'GeoCoordinates',
            'latitude'  => $geo_array[0],
            'longitude' => $geo_array[1],
        );
    }

    $phone = get_option( 'clarity_seo_contact_phone', '' );
    if ( $phone ) {
        $data['telephone'] = $phone;
    }

    echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
}