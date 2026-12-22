<?php
/**
 * Plugin Name: CBC SEO Schema & GEO
 * Description: Structured data for search and generative engine visibility: Organization/WebSite entity graph, Article fallback when no SEO plugin is active, FAQPage via [cbc_faq] shortcode.
 * Version: 1.0.0
 * Author: Cristo Rey C. Magdadaro
 * License: GPL2+
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

function cbc_seo_schema_org_graph() {
	$org = array(
		'@type'       => array( 'Organization', 'GovernmentOrganization' ),
		'@id'         => home_url( '/#organization' ),
		'name'        => get_bloginfo( 'name' ),
		'url'         => home_url( '/' ),
		'description' => get_bloginfo( 'description' ),
		'sameAs'      => apply_filters( 'cbc_seo_organization_sameas', array() ),
	);

	$icon = get_site_icon_url( 512 );
	if ( $icon ) {
		$org['logo'] = $icon;
	}

	$website = array(
		'@type'     => 'WebSite',
		'@id'       => home_url( '/#website' ),
		'name'      => get_bloginfo( 'name' ),
		'url'       => home_url( '/' ),
		'publisher' => array( '@id' => home_url( '/#organization' ) ),
	);

	$graph = apply_filters( 'cbc_seo_schema_graph', array( $org, $website ) );

	return '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ) ) . '</script>';
}
add_action( 'wp_head', 'cbc_seo_schema_org_graph', 1 );

function cbc_seo_schema_article() {
	if ( defined( 'WPSEO_VERSION' ) || ! is_singular( 'post' ) ) {
		return;
	}

	$id = get_the_ID();
	$article = array(
		'@type'            => 'Article',
		'@id'              => get_permalink( $id ) . '#article',
		'headline'         => wp_strip_all_tags( get_the_title( $id ) ),
		'datePublished'    => get_the_date( 'c', $id ),
		'dateModified'     => get_the_modified_date( 'c', $id ),
		'author'           => array( '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), '@id' => home_url( '/#organization' ) ),
		'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink( $id ) ),
	);

	$thumb = get_the_post_thumbnail_url( $id, 'large' );
	if ( $thumb ) {
		$article['image'] = $thumb;
	}

	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array( $article ) ) ) . '</script>';
}
add_action( 'wp_head', 'cbc_seo_schema_article', 1 );

add_shortcode( 'cbc_faq', function ( $atts = [], $content = '', $tag = '' ) {
	$normalized = array();
	foreach ( (array) $atts as $key => $value ) {
		$normalized[ strtolower( (string) $key ) ] = $value;
	}

	$items = array();
	foreach ( $normalized as $key => $value ) {
		if ( preg_match( '/^q(\d+)$/', $key, $m ) ) {
			$question = sanitize_text_field( $value );
			if ( $question === '' ) {
				continue;
			}
			$answer = isset( $normalized[ 'a' . $m[1] ] ) ? $normalized[ 'a' . $m[1] ] : '';
			$items[] = array( 'q' => $question, 'a' => wp_kses_post( $answer ) );
		}
	}

	if ( ! $items ) {
		return '';
	}

	$out     = '<div class="cbc-faq">';
	$entities = array();
	foreach ( $items as $i => $item ) {
		$out .= '<details class="cbc-faq__item"><summary class="cbc-faq__q">' . esc_html( $item['q'] ) . '</summary><div class="cbc-faq__a">' . wp_kses_post( $item['a'] ) . '</div></details>';
		$entities[] = array(
			'@type'           => 'Question',
			'name'            => $item['q'],
			'acceptedAnswer'  => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $item['a'] ) ),
		);
	}
	$out .= '</div>';
	$out .= '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities ) ) . '</script>';

	return $out;
} );
