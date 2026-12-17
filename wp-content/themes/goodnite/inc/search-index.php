<?php
/**
 * Search index generator and query resolver (backed by live WP/WooCommerce data + transient cache).
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GOODNITE_SEARCH_INDEX_TRANSIENT', 'goodnite_search_index_v2' );

/**
 * Flush cached search index transient whenever catalog, taxonomy, or pages change.
 */
function goodnite_flush_search_index_cache(): void {
	delete_transient( GOODNITE_SEARCH_INDEX_TRANSIENT );
}
add_action( 'save_post', 'goodnite_flush_search_index_cache' );
add_action( 'delete_post', 'goodnite_flush_search_index_cache' );
add_action( 'created_product_cat', 'goodnite_flush_search_index_cache' );
add_action( 'edited_product_cat', 'goodnite_flush_search_index_cache' );
add_action( 'delete_product_cat', 'goodnite_flush_search_index_cache' );
add_action( 'woocommerce_update_product', 'goodnite_flush_search_index_cache' );
add_action( 'woocommerce_new_product', 'goodnite_flush_search_index_cache' );

/**
 * Trim plain text cleanly to a concise snippet for search descriptions.
 *
 * @param string $raw   Raw text or HTML.
 * @param int    $words Max word count.
 * @return string
 */
function goodnite_search_snippet( string $raw, int $words = 22 ): string {
	$clean = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $raw ) ) ) ?? '' );
	if ( '' === $clean ) {
		return '';
	}
	return wp_trim_words( $clean, $words, '…' );
}

/**
 * Extract rich text summary from a published page, checking common ACF hero fields if post_content is empty.
 *
 * @param WP_Post $page WordPress page object.
 * @return array{description:string,keywords:array<int,string>}
 */
function goodnite_search_page_text( WP_Post $page ): array {
	$pieces = array();
	if ( '' !== trim( (string) $page->post_excerpt ) ) {
		$pieces[] = (string) $page->post_excerpt;
	}
	if ( '' !== trim( (string) $page->post_content ) ) {
		$pieces[] = (string) $page->post_content;
	}

	if ( function_exists( 'get_field' ) ) {
		foreach (
			array(
				'contact_hero_description',
				'contact_form_intro',
				'hosp_hero_desc',
				'hosp_hero_description',
				'story_hero_description',
				'policy_intro',
				'policy_subtitle',
			) as $meta_key
		) {
			$val = get_field( $meta_key, $page->ID );
			if ( is_string( $val ) && '' !== trim( $val ) ) {
				$pieces[] = $val;
			}
		}
	}

	$combined = trim( implode( ' ', $pieces ) );
	$snippet  = goodnite_search_snippet( $combined, 24 );
	$kw       = array_values(
		array_unique(
			array_filter(
				preg_split( '/[\s,;|\/]+/', strtolower( wp_strip_all_tags( $combined ) ) ) ?: array(),
				static fn( string $w ): bool => strlen( $w ) >= 3
			)
		)
	);

	return array(
		'description' => $snippet,
		'keywords'    => array_slice( $kw, 0, 35 ),
	);
}

/**
 * Compile the global search index for products, collections, technologies, pages, policies, and articles.
 *
 * @return array<int, array<string, mixed>>
 */
function goodnite_search_index(): array {
	static $memory_index = null;
	if ( null !== $memory_index ) {
		return $memory_index;
	}

	$cached = get_transient( GOODNITE_SEARCH_INDEX_TRANSIENT );
	if ( is_array( $cached ) && ! empty( $cached ) ) {
		$memory_index = $cached;
		return $memory_index;
	}

	$index       = array();
	$tech_bucket = array();

	// 1. Products (live WooCommerce products first, static fallback only when WC is empty/inactive).
	$wc_products = function_exists( 'wc_get_products' )
		? wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => -1,
			)
		)
		: array();

	if ( ! empty( $wc_products ) && is_array( $wc_products ) ) {
		foreach ( $wc_products as $wc_prod ) {
			if ( ! $wc_prod instanceof WC_Product || $wc_prod->is_type( 'variation' ) ) {
				continue;
			}

			$pid      = $wc_prod->get_id();
			$name     = $wc_prod->get_name();
			$terms    = get_the_terms( $pid, 'product_cat' );
			$col_name = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'Mattresses';

			$card_tech = trim( (string) get_post_meta( $pid, '_gn_card_technology', true ) );
			$comfort   = function_exists( 'get_field' ) ? trim( (string) get_field( 'comfort_feel_notes', $pid ) ) : '';
			if ( '' === $comfort ) {
				$comfort = $wc_prod->get_attribute( 'pa_comfort' );
			}
			$tagline = function_exists( 'get_field' ) ? trim( (string) get_field( 'product_tagline', $pid ) ) : '';

			$raw_price = $wc_prod->is_type( 'variable' )
				? $wc_prod->get_variation_price( 'min', true )
				: $wc_prod->get_price();
			$price_num = is_numeric( $raw_price ) ? (int) round( (float) $raw_price ) : 0;
			$price_str = '';
			if ( $price_num > 0 ) {
				$price_str = function_exists( 'gn_money' ) ? gn_money( $price_num ) : ( '₹' . number_format( $price_num ) );
			}

			$desc_parts = array_filter(
				array(
					$col_name,
					$card_tech,
					'' !== $price_str ? 'Starting from ' . $price_str : '',
				)
			);

			$keywords = array(
				$col_name,
				$card_tech,
				$comfort,
				$tagline,
				$wc_prod->get_attribute( 'bed-type' ),
				$wc_prod->get_attribute( 'height' ),
				$wc_prod->get_attribute( 'pa_material' ),
				$wc_prod->get_attribute( 'pa_size' ),
				'mattress',
				'mattresses',
			);

			if ( function_exists( 'get_field' ) ) {
				$layers = get_field( 'construction_layers', $pid );
				if ( is_array( $layers ) ) {
					foreach ( $layers as $layer ) {
						if ( ! empty( $layer['layer_title'] ) ) {
							$keywords[] = (string) $layer['layer_title'];
						}
					}
				}
				$spec_mat = (string) get_field( 'spec_materials', $pid );
				if ( '' !== $spec_mat ) {
					$keywords[] = wp_strip_all_tags( $spec_mat );
				}

				$prod_techs = get_field( 'technologies_list', $pid );
				if ( is_array( $prod_techs ) ) {
					foreach ( $prod_techs as $pt ) {
						$tname = trim( (string) ( $pt['tech_name'] ?? '' ) );
						if ( '' === $tname ) {
							continue;
						}
						$keywords[] = $tname;
						$tkey       = goodnite_search_normalize( $tname );
						if ( '' !== $tkey && ! isset( $tech_bucket[ $tkey ] ) ) {
							$poster = '';
							if ( ! empty( $pt['tech_poster'] ) ) {
								if ( is_array( $pt['tech_poster'] ) && ! empty( $pt['tech_poster']['url'] ) ) {
									$poster = (string) $pt['tech_poster']['url'];
								} elseif ( is_numeric( $pt['tech_poster'] ) ) {
									$poster = wp_get_attachment_image_url( (int) $pt['tech_poster'], 'medium' ) ?: '';
								}
							}
							$tech_bucket[ $tkey ] = array(
								'title'       => $tname,
								'description' => trim( (string) ( $pt['tech_tagline'] ?? '' ) ) ?: 'Engineered Goodnite sleep technology',
								'keywords'    => array( $tname, $col_name, $name, 'technology', 'sleep' ),
								'thumbnail'   => $poster ?: goodnite_asset_url( 'images/goodnite-technology-fabric-v2.png' ),
							);
						}
					}
				}
			}

			$img_id    = $wc_prod->get_image_id();
			$thumb_url = $img_id ? ( wp_get_attachment_image_url( $img_id, 'medium' ) ?: '' ) : '';
			if ( '' === $thumb_url ) {
				$thumb_url = goodnite_asset_url( 'images/goodnite-product-01.webp' );
			}

			$index[] = array(
				'id'          => 'product-' . $pid,
				'type'        => 'product',
				'title'       => $name,
				'url'         => get_permalink( $pid ),
				'description' => implode( ' · ', $desc_parts ),
				'keywords'    => array_values( array_unique( array_filter( array_map( 'strval', $keywords ) ) ) ),
				'aliases'     => array(),
				'thumbnail'   => $thumb_url,
				'status'      => 'published',
			);
		}
	} elseif ( function_exists( 'goodnite_product_cards' ) ) {
		foreach ( goodnite_product_cards() as $product ) {
			$index[] = array(
				'id'          => 'product-' . sanitize_title( (string) $product['name'] ),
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

	// 2. Collections (All Mattresses hub + live WooCommerce product_cat terms).
	$index[] = array(
		'id'          => 'collection-all',
		'type'        => 'collection',
		'title'       => 'All Mattresses',
		'url'         => goodnite_url( '/mattresses' ),
		'description' => 'The Complete Goodnite Collection',
		'keywords'    => array( 'All Mattresses', 'The Goodnite Collection', 'Shop All', 'Dreamer', 'Love', 'Signature' ),
		'aliases'     => array( 'Mattresses', 'Shop' ),
		'thumbnail'   => goodnite_asset_url( 'images/collection-hero-desktop-v2.png' ),
		'status'      => 'published',
	);

	$cat_terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
		)
	);

	$collection_fallbacks = array(
		'dreamer'   => 'images/goodnite-collection-dreamer.webp',
		'love'      => 'images/goodnite-collection-love.webp',
		'signature' => 'images/goodnite-collection-signature.webp',
	);

	if ( ! is_wp_error( $cat_terms ) && ! empty( $cat_terms ) ) {
		$added_cat = false;
		foreach ( $cat_terms as $term ) {
			if ( ! $term instanceof WP_Term || 'uncategorized' === $term->slug ) {
				continue;
			}
			$added_cat = true;
			$thumb_id  = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$thumb_url = $thumb_id ? ( wp_get_attachment_image_url( $thumb_id, 'medium' ) ?: '' ) : '';
			if ( '' === $thumb_url ) {
				$fallback_rel = $collection_fallbacks[ $term->slug ] ?? 'images/goodnite-collection-dreamer.webp';
				$thumb_url    = goodnite_asset_url( $fallback_rel );
			}
			$term_desc = goodnite_search_snippet( (string) $term->description, 20 );
			if ( '' === $term_desc ) {
				$term_desc = sprintf( 'Explore the %s mattress collection', $term->name );
			}
			$index[] = array(
				'id'          => 'collection-' . $term->slug,
				'type'        => 'collection',
				'title'       => $term->name,
				'url'         => goodnite_url( '/mattresses/' . $term->slug ),
				'description' => $term_desc,
				'keywords'    => array( $term->name, $term->slug, $term_desc, 'mattresses', 'collection', 'series' ),
				'aliases'     => array(),
				'thumbnail'   => $thumb_url,
				'status'      => 'published',
			);
		}
		if ( ! $added_cat && function_exists( 'goodnite_collection_cards' ) ) {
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
		}
	} elseif ( function_exists( 'goodnite_collection_cards' ) ) {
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
	}

	// 3. Technologies (homepage SCF pillars + product technologies, with core technology defaults if empty).
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id > 0 && function_exists( 'get_field' ) ) {
		$home_techs = get_field( 'tech_cards', $front_id );
		if ( is_array( $home_techs ) ) {
			foreach ( $home_techs as $ht ) {
				$ht_title = trim( (string) ( $ht['title'] ?? '' ) );
				if ( '' === $ht_title ) {
					continue;
				}
				$tkey = goodnite_search_normalize( $ht_title );
				if ( '' !== $tkey && ! isset( $tech_bucket[ $tkey ] ) ) {
					$tech_bucket[ $tkey ] = array(
						'title'       => $ht_title,
						'description' => goodnite_search_snippet( (string) ( $ht['description'] ?? '' ), 20 ) ?: 'Goodnite sleep technology',
						'keywords'    => array( $ht_title, (string) ( $ht['subtitle'] ?? '' ), 'technology', 'sleep' ),
						'thumbnail'   => goodnite_resolve_image_url( $ht['image'] ?? null, 'images/goodnite-technology-fabric-v2.png' ),
					);
				}
			}
		}
	}

	if ( empty( $tech_bucket ) ) {
		$fallback_techs = array(
			array(
				'title'       => 'IceSleep™',
				'description' => 'Cooling fabric technology for active heat dissipation',
				'keywords'    => array( 'cooling', 'cool', 'fabric', 'icesleep', 'temperature' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-fabric-v2.png' ),
			),
			array(
				'title'       => 'StatFree®',
				'description' => 'Anti-static carbon-thread yarn technology',
				'keywords'    => array( 'anti-static', 'static', 'fabric', 'statfree', 'stress' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-fabric-v2.png' ),
			),
			array(
				'title'       => 'Double Posture Coil® (DPC®)',
				'description' => 'Dual-stage posture-focused coil support system',
				'keywords'    => array( 'dpc', 'coil', 'spring', 'posture', 'support', 'back' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-coil-v2.png' ),
			),
			array(
				'title'       => 'Pocketed Spring',
				'description' => 'Independently responsive springs with motion isolation',
				'keywords'    => array( 'pocket spring', 'pocketed', 'springs', 'motion isolation', 'coil' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-coil-v2.png' ),
			),
			array(
				'title'       => 'Natural Latex',
				'description' => 'Naturally breathable and contouring comfort core',
				'keywords'    => array( 'latex', 'natural', 'organic', 'breathable', 'comfort' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-material-v2.png' ),
			),
			array(
				'title'       => 'Memory Foam',
				'description' => 'Adaptive pressure-relieving body contouring foam',
				'keywords'    => array( 'memory foam', 'foam', 'pressure relief', 'contouring' ),
				'thumbnail'   => goodnite_asset_url( 'images/goodnite-technology-material-v2.png' ),
			),
		);
		foreach ( $fallback_techs as $ft ) {
			$tech_bucket[ goodnite_search_normalize( $ft['title'] ) ] = $ft;
		}
	}

	foreach ( $tech_bucket as $tech ) {
		$index[] = array(
			'id'          => 'tech-' . sanitize_title( (string) $tech['title'] ),
			'type'        => 'technology',
			'title'       => $tech['title'],
			'url'         => goodnite_url( '/#technology-heading' ),
			'description' => $tech['description'],
			'keywords'    => $tech['keywords'],
			'aliases'     => array(),
			'thumbnail'   => $tech['thumbnail'],
			'status'      => 'published',
		);
	}

	// 4. Published Pages & Policies (Hospitality, Our Story, Contact, Sleep Finder, Privacy, Terms, Warranty, etc.).
	$skip_page_ids = array_filter(
		array(
			$front_id,
			function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' ) : 0,
			function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'checkout' ) : 0,
			function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'myaccount' ) : 0,
			function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0,
		)
	);
	$skip_slugs   = array( 'cart', 'checkout', 'my-account', 'sample-page', 'shop', 'home', 'homepage' );
	$policy_slugs = array(
		'privacy',
		'privacy-policy',
		'terms',
		'terms-conditions',
		'terms-and-conditions',
		'shipping',
		'shipping-delivery',
		'shipping-and-delivery',
		'returns',
		'returns-refunds',
		'refund-policy',
		'warranty',
	);

	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);

	$indexed_page_slugs = array();
	foreach ( $pages as $page ) {
		if ( ! $page instanceof WP_Post ) {
			continue;
		}
		if ( in_array( (int) $page->ID, $skip_page_ids, true ) || in_array( $page->post_name, $skip_slugs, true ) ) {
			continue;
		}

		$template  = (string) get_page_template_slug( $page->ID );
		$is_policy = in_array( $template, array( 'page-templates/template-policy.php', 'page-policy.php' ), true )
			|| in_array( $page->post_name, $policy_slugs, true );

		$page_text = goodnite_search_page_text( $page );
		$thumb     = get_the_post_thumbnail_url( $page->ID, 'medium' ) ?: '';
		$desc      = $page_text['description'] ?: sprintf( '%s — Goodnite India', $page->post_title );

		$indexed_page_slugs[] = $page->post_name;
		$index[]              = array(
			'id'          => ( $is_policy ? 'policy-' : 'page-' ) . $page->ID,
			'type'        => $is_policy ? 'policy' : 'page',
			'title'       => $page->post_title,
			'url'         => get_permalink( $page->ID ),
			'description' => $desc,
			'keywords'    => array_values( array_unique( array_merge( array( $page->post_title, $page->post_name ), $page_text['keywords'] ) ) ),
			'aliases'     => array(),
			'thumbnail'   => $thumb,
			'status'      => 'published',
		);
	}

	// Ensure key custom-routed pages remain searchable even if not yet created as WP Pages.
	if ( ! in_array( 'hospitality', $indexed_page_slugs, true ) ) {
		$index[] = array(
			'id'          => 'page-hospitality',
			'type'        => 'page',
			'title'       => 'Hospitality',
			'url'         => goodnite_url( '/hospitality' ),
			'description' => 'Hospitality mattress solutions, hotel projects, and B2B room essentials',
			'keywords'    => array( 'hospitality', 'hotel', 'hotels', 'resorts', 'b2b', 'enquiry', 'projects' ),
			'aliases'     => array( 'Hotels', 'Hospitality Solutions' ),
			'thumbnail'   => goodnite_asset_url( 'images/goodnite-hospitality-desktop.webp' ),
			'status'      => 'published',
		);
	}
	if ( ! in_array( 'our-story', $indexed_page_slugs, true ) ) {
		$index[] = array(
			'id'          => 'page-our-story',
			'type'        => 'page',
			'title'       => 'Our Story',
			'url'         => goodnite_url( '/our-story' ),
			'description' => 'Since 1989: Goodnite heritage, Malaysian manufacturing, awards, and sleep innovation',
			'keywords'    => array( 'our story', 'about', 'heritage', 'legacy', '1989', 'malaysia', 'awards', 'factory' ),
			'aliases'     => array( 'About Us', 'Heritage', 'Brand Story' ),
			'thumbnail'   => goodnite_asset_url( 'images/story-hero-human.png' ),
			'status'      => 'published',
		);
	}

	// 5. Published Articles / Blog Posts.
	$articles = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	foreach ( $articles as $article ) {
		if ( ! $article instanceof WP_Post ) {
			continue;
		}
		$kw   = array( $article->post_title, 'article', 'blog', 'sleep' );
		$cats = get_the_category( $article->ID );
		foreach ( $cats as $c ) {
			$kw[] = $c->name;
		}
		$tags = get_the_tags( $article->ID );
		if ( is_array( $tags ) ) {
			foreach ( $tags as $t ) {
				$kw[] = $t->name;
			}
		}
		$raw_body = '' !== trim( (string) $article->post_excerpt ) ? (string) $article->post_excerpt : (string) $article->post_content;
		$index[]  = array(
			'id'          => 'article-' . $article->ID,
			'type'        => 'article',
			'title'       => $article->post_title,
			'url'         => get_permalink( $article->ID ),
			'description' => goodnite_search_snippet( $raw_body, 22 ) ?: 'Read article on Goodnite India',
			'keywords'    => array_values( array_unique( array_filter( $kw ) ) ),
			'aliases'     => array(),
			'thumbnail'   => get_the_post_thumbnail_url( $article->ID, 'medium' ) ?: '',
			'status'      => 'published',
		);
	}

	set_transient( GOODNITE_SEARCH_INDEX_TRANSIENT, $index, 12 * HOUR_IN_SECONDS );
	$memory_index = $index;

	return $memory_index;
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
 * @param string $type  Optional type filter ('all', 'product', 'collection', 'technology', 'page', 'policy', 'article').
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
		if ( 'all' !== $type && ( $item['type'] ?? '' ) !== $type ) {
			continue;
		}

		$title    = goodnite_search_normalize( (string) ( $item['title'] ?? '' ) );
		$haystack = goodnite_search_normalize(
			implode(
				' ',
				array_merge(
					array( (string) ( $item['description'] ?? '' ) ),
					(array) ( $item['keywords'] ?? array() ),
					(array) ( $item['aliases'] ?? array() )
				)
			)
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
			return ( $b['_score'] <=> $a['_score'] ) ?: strcmp( (string) $a['title'], (string) $b['title'] );
		}
	);

	foreach ( $results as &$item ) {
		unset( $item['_score'] );
	}

	return $results;
}
