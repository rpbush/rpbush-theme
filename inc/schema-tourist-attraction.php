<?php
/**
 * TouristAttraction JSON-LD output for day-trip-guide register posts.
 *
 * Rank Math does not ship a TouristAttraction schema in the free tier, so this
 * include emits a second <script type="application/ld+json"> block in <head>
 * with the TouristAttraction shape. Google's rich-results validator handles
 * multi-schema pages (Article + TouristAttraction) without issue.
 *
 * Trigger: post-meta `rank_math_rich_snippet` is literally "TouristAttraction"
 * AND post-meta `_blog_pipeline_register` is "day-trip-guide".
 *
 * Required post-meta:
 *   _blog_pipeline_geo_lat       float, Germany bbox [47.0, 55.0]
 *   _blog_pipeline_geo_lng       float, Germany bbox [5.5, 15.5]
 *                                (Alsace stops use [47.0, 49.5] × [7.0, 8.5],
 *                                a slight cross-border extension is allowed)
 *
 * Optional post-meta (each omitted from JSON-LD if empty):
 *   _blog_pipeline_address_street     street address line
 *   _blog_pipeline_address_locality   city / town
 *   _blog_pipeline_address_postal     postal code
 *   _blog_pipeline_address_region     state / region
 *   _blog_pipeline_address_country    ISO 3166-1 alpha-2 (defaults to "DE")
 *
 * Schema spec: https://schema.org/TouristAttraction
 * SEO-auditor F26 requirements documented in
 * `/opt/homelab-agents/rpbush/agents/rpbush-seo-auditor.md`.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_head', function () {
    if ( ! is_singular( 'post' ) ) {
        return;
    }

    $post_id = get_the_ID();
    if ( ! $post_id ) {
        return;
    }

    $snippet  = (string) get_post_meta( $post_id, 'rank_math_rich_snippet', true );
    $register = (string) get_post_meta( $post_id, '_blog_pipeline_register', true );

    if ( 'TouristAttraction' !== $snippet || 'day-trip-guide' !== $register ) {
        return;
    }

    $lat_raw = (string) get_post_meta( $post_id, '_blog_pipeline_geo_lat', true );
    $lng_raw = (string) get_post_meta( $post_id, '_blog_pipeline_geo_lng', true );
    if ( '' === $lat_raw || '' === $lng_raw ) {
        return;
    }
    $lat = (float) $lat_raw;
    $lng = (float) $lng_raw;

    $description = (string) get_post_meta( $post_id, 'rank_math_description', true );
    if ( '' === $description ) {
        $description = wp_strip_all_tags( get_the_excerpt( $post_id ) );
    }

    $image_url = '';
    $thumb_id  = (int) get_post_thumbnail_id( $post_id );
    if ( $thumb_id ) {
        $image_src = wp_get_attachment_image_src( $thumb_id, 'full' );
        if ( $image_src && ! empty( $image_src[0] ) ) {
            $image_url = $image_src[0];
        }
    }

    $address = array( '@type' => 'PostalAddress' );
    $street  = (string) get_post_meta( $post_id, '_blog_pipeline_address_street', true );
    $loc     = (string) get_post_meta( $post_id, '_blog_pipeline_address_locality', true );
    $postal  = (string) get_post_meta( $post_id, '_blog_pipeline_address_postal', true );
    $region  = (string) get_post_meta( $post_id, '_blog_pipeline_address_region', true );
    $country = (string) get_post_meta( $post_id, '_blog_pipeline_address_country', true );

    if ( '' !== $street )  { $address['streetAddress']   = $street; }
    if ( '' !== $loc )     { $address['addressLocality'] = $loc; }
    if ( '' !== $postal )  { $address['postalCode']      = $postal; }
    if ( '' !== $region )  { $address['addressRegion']   = $region; }
    $address['addressCountry'] = '' !== $country ? strtoupper( $country ) : 'DE';

    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'TouristAttraction',
        'name'        => wp_strip_all_tags( get_the_title( $post_id ) ),
        'description' => $description,
        'url'         => get_permalink( $post_id ),
        'geo'         => array(
            '@type'     => 'GeoCoordinates',
            'latitude'  => $lat,
            'longitude' => $lng,
        ),
        'address'     => $address,
    );

    if ( '' !== $image_url ) {
        $schema['image'] = $image_url;
    }

    $json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    if ( false === $json ) {
        return;
    }

    echo "\n" . '<script type="application/ld+json" data-source="rpbush-tourist-attraction">' . $json . '</script>' . "\n";
}, 11 );
