<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
// Local SEO: Output LocalBusiness schema if type selected, multi-location via repeater in settings (simplified)
add_action('wp_head', 'clarity_seo_local_business', 1);
function clarity_seo_local_business() {
    if (get_post_meta(get_the_ID(), '_clarity_seo_type', true) === 'LocalBusiness') {
        $local_address = get_option('clarity_seo_local_address', '');
        $local_geo = get_option('clarity_seo_local_geo', '');
        $geo_array = $local_geo ? explode(',', $local_geo) : [];
        ?>
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "LocalBusiness",
            "name": "<?php bloginfo('name'); ?>",
            "address": {
                "@type": "PostalAddress",
                "streetAddress": "<?php echo esc_attr($local_address); ?>"
            }<?php if (!empty($geo_array)) { ?>,
            "geo": {
                "@type": "GeoCoordinates",
                "latitude": "<?php echo esc_attr(trim($geo_array[0])); ?>",
                "longitude": "<?php echo esc_attr(trim($geo_array[1])); ?>"
            }<?php } ?>
        }
        </script>
        <?php
    }
}
// For multi-location: Assume array in options, but for simplicity, single for now. Expand if needed.
?>