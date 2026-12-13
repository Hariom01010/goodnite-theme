<?php
/**
 * Search index generator and query resolver.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Compile the global search index for products, collections, technologies and pages.
 *
 * @param bool $include_thumbnails Whether to include thumbnail URLs (omitted in header modal JSON).
 * @return array
 */
function goodnite_search_index( bool $include_thumbnails = true ): array {
	static $cache = array();
	$cache_key    = $include_thumbnails ? 'full' : 'compact';
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$index = array();

	// 1. Products.
	if ( function_exists( 'goodnite_get_collections' ) ) {
		$all_col = goodnite_get_collections();
		$raw_products = $all_col['all']['products'] ?? array();
		$seen = array();
		foreach ( $raw_products as $product ) {
			if ( isset( $seen[ $product['name'] ] ) ) {
				continue;
			}
			$seen[ $product['name'] ] = true;
			$index[] = array(
				'id'          => 'product-' . strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '-', $product['name'] ) ),
				'type'        => 'product',
				'title'       => $product['name'],
				'url'         => $product['url'],
				'description' => $product['collection'] . ' · ' . $product['descriptor'] . ' · ₹' . number_format( (int) $product['price'] ),
				'keywords'    => array( $product['collection'], $product['descriptor'], $product['comfort'], $product['material'], 'mattress', 'sleep', 'comfort' ),
				'aliases'     => array(),
				'thumbnail'   => goodnite_asset_url( 'images/' . $product['image'] ),
				'status'      => 'published',
			);
		}
	} else {
		foreach ( goodnite_product_cards() as $product ) {
			$index[] = array(
				'id'          => 'product-' . strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '-', $product['name'] ) ),
				'type'        => 'product',
				'title'       => $product['name'],
				'url'         => $product['url'],
				'description' => $product['collection'] . ' · ' . $product['technology'] . ' · ' . $product['price'],
				'keywords'    => array( $product['collection'], $product['technology'], 'mattress', 'sleep', 'comfort' ),
				'aliases'     => array(),
				'thumbnail'   => goodnite_asset_url( 'images/' . $product['image'] ),
				'status'      => 'published',
			);
		}
	}

	// 2. Collections.
	$index[] = array(
		'id'          => 'collection-all',
		'type'        => 'collection',
		'title'       => 'All Mattresses',
		'url'         => '/mattresses',
		'description' => 'The Complete Goodnite Collection',
		'keywords'    => array( 'All Mattresses', 'The Goodnite Collection', 'Shop All', 'Dreamer', 'Love', 'Signature' ),
		'aliases'     => array( 'Mattresses' ),
		'thumbnail'   => goodnite_asset_url( 'images/collection-hero-desktop-v2.webp' ),
		'status'      => 'published',
	);

	foreach ( goodnite_collection_cards() as $collection ) {
		$index[] = array(
			'id'          => 'collection-' . $collection['id'],
			'type'        => 'collection',
			'title'       => $collection['title'],
			'url'         => $collection['url'],
			'description' => $collection['subtitle'],
			'keywords'    => array( $collection['title'], $collection['subtitle'], 'mattresses', 'series' ),
			'aliases'     => array(),
			'thumbnail'   => goodnite_asset_url( 'images/' . $collection['image'] ),
			'status'      => 'published',
		);
	}

	// 3. Technologies.
	$technologies = array(
		array(
			'title'       => 'IceSleep™',
			'description' => 'Cooling fabric technology for active heat dissipation',
			'keywords'    => array( 'cooling', 'cool', 'fabric', 'icesleep', 'temperature' ),
			'image'       => 'goodnite-technology-fabric-v2.webp',
		),
		array(
			'title'       => 'StatFree®',
			'description' => 'Anti-static carbon-thread yarn technology',
			'keywords'    => array( 'anti-static', 'static', 'fabric', 'statfree', 'stress' ),
			'image'       => 'goodnite-technology-fabric-v2.webp',
		),
		array(
			'title'       => 'Double Posture Coil® (DPC®)',
			'description' => 'Dual-stage posture-focused coil support system',
			'keywords'    => array( 'dpc', 'coil', 'spring', 'posture', 'support', 'back' ),
			'image'       => 'goodnite-technology-coil-v2.webp',
		),
		array(
			'title'       => 'Pocketed Spring',
			'description' => 'Independently responsive springs with motion isolation',
			'keywords'    => array( 'pocket spring', 'pocketed', 'springs', 'motion isolation', 'coil' ),
			'image'       => 'goodnite-technology-coil-v2.webp',
		),
		array(
			'title'       => 'Natural Latex',
			'description' => 'Naturally breathable and contouring comfort core',
			'keywords'    => array( 'latex', 'natural', 'organic', 'breathable', 'comfort' ),
			'image'       => 'goodnite-technology-material-v2.webp',
		),
		array(
			'title'       => 'Memory Foam',
			'description' => 'Adaptive pressure-relieving body contouring foam',
			'keywords'    => array( 'memory foam', 'foam', 'pressure relief', 'contouring' ),
			'image'       => 'goodnite-technology-material-v2.webp',
		),
	);

	foreach ( $technologies as $tech ) {
		$index[] = array(
			'id'          => 'tech-' . strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '-', $tech['title'] ) ),
			'type'        => 'technology',
			'title'       => $tech['title'],
			'url'         => '/#technology-heading',
			'description' => $tech['description'],
			'keywords'    => $tech['keywords'],
			'aliases'     => array(),
			'thumbnail'   => goodnite_asset_url( 'images/' . $tech['image'] ),
			'status'      => 'published',
		);
	}

	// 4. Key Editorial & B2B Pages.
	$hospitality_url = function_exists( 'goodnite_get_page_url_by_template' )
		? goodnite_get_page_url_by_template( 'page-templates/template-hospitality.php', '/hospitality' )
		: goodnite_url( '/hospitality' );
	$our_story_url   = function_exists( 'goodnite_get_page_url_by_template' )
		? goodnite_get_page_url_by_template( 'page-templates/template-our-story.php', '/our-story' )
		: goodnite_url( '/our-story' );

	$index[] = array(
		'id'          => 'page-hospitality',
		'type'        => 'page',
		'title'       => 'Hospitality',
		'url'         => $hospitality_url,
		'description' => 'Hospitality mattress solutions, hotel projects, and B2B room essentials',
		'keywords'    => array( 'hospitality', 'hotel', 'hotels', 'resorts', 'b2b', 'enquiry', 'royal kingdom', 'crown jewel', 'signature et', 'dual comfort', 'posture coil', 'pillows', 'projects' ),
		'aliases'     => array( 'Hotels', 'Hospitality Solutions' ),
		'thumbnail'   => goodnite_asset_url( 'images/goodnite-hospitality-desktop.webp' ),
		'status'      => 'published',
	);

	$index[] = array(
		'id'          => 'page-our-story',
		'type'        => 'page',
		'title'       => 'Our Story',
		'url'         => $our_story_url,
		'description' => 'Since 1989: Goodnite heritage, Malaysian manufacturing, awards, and sleep innovation',
		'keywords'    => array( 'our story', 'about', 'heritage', 'legacy', '1989', 'malaysia', 'awards', 'milestones', 'manufacturing', 'factory', 'india' ),
		'aliases'     => array( 'About Us', 'Heritage', 'Brand Story' ),
		'thumbnail'   => goodnite_asset_url( 'images/story-hero-human.webp' ),
		'status'      => 'published',
	);

	if ( ! $include_thumbnails ) {
		foreach ( $index as &$entry ) {
			unset( $entry['thumbnail'] );
		}
		unset( $entry );
	}

	$cache[ $cache_key ] = $index;
	return $index;
}

/**
 * Normalize search strings for accurate matching.
 *
 * @param string $value Query or text token.
 * @return string
 */
function goodnite_search_normalize( string $value ): string {
	$value = strtolower( trim( $value ) );
	$value = (string) preg_replace( '/[®™]+/u', '', $value );
	$value = (string) preg_replace( '/\s+/', ' ', $value );
	return trim( $value );
}

/**
 * Filter and score search results from the index.
 *
 * @param string $query User search term.
 * @param string $type Optional type filter ('all', 'product', 'collection', 'technology', 'article').
 * @return array Ranked results.
 */
function goodnite_search_results( string $query, string $type = 'all' ): array {
	$needle = goodnite_search_normalize( $query );
	if ( '' === $needle ) {
		return array();
	}

	$terms   = preg_split( '/\s+/', $needle, -1, PREG_SPLIT_NO_EMPTY ) ?: array();
	$results = array();

	foreach ( goodnite_search_index() as $item ) {
		if ( 'all' !== $type && $item['type'] !== $type ) {
			continue;
		}

		$title    = goodnite_search_normalize( $item['title'] );
		$haystack = goodnite_search_normalize(
			implode( ' ', array_merge( array( $item['description'] ), $item['keywords'], $item['aliases'] ) )
		);

		$score = 0;
		if ( $title === $needle ) {
			$score = 1000;
		} elseif ( 0 === strpos( $title, $needle ) ) {
			$score = 850;
		} elseif ( false !== strpos( $title, $needle ) ) {
			$score = 700;
		} elseif ( false !== strpos( $haystack, $needle ) ) {
			$score = 450;
		} else {
			foreach ( $terms as $term ) {
				if ( strlen( $term ) > 1 && ( false !== strpos( $title, $term ) || false !== strpos( $haystack, $term ) ) ) {
					$score += 100;
				}
			}
		}

		if ( $score > 0 ) {
			$item['_score'] = $score;
			$results[]      = $item;
		}
	}

	usort(
		$results,
		static function ( array $a, array $b ): int {
			return ( $b['_score'] <=> $a['_score'] ) ?: strcmp( $a['title'], $b['title'] );
		}
	);

	foreach ( $results as &$item ) {
		unset( $item['_score'] );
	}

	return $results;
}
