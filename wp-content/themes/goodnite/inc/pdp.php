<?php
/**
 * Goodnite Single Product (PDP) helpers and data loader.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'gn_money' ) ) {
	/**
	 * Format Indian Rupee currency with standard comma separators.
	 *
	 * @param int $amount Amount in INR.
	 * @return string Formatted amount with rupee symbol.
	 */
	function gn_money( int $amount ): string {
		$digits = (string) $amount;
		if ( strlen( $digits ) <= 3 ) {
			return '₹' . $digits;
		}
		$tail = substr( $digits, -3 );
		$head = substr( $digits, 0, -3 );
		return '₹' . preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', $head ) . ',' . $tail;
	}
}

if ( ! function_exists( 'gn_variant_label' ) ) {
	/**
	 * Human-readable label for a mattress variant.
	 *
	 * @param array $variant Mattress variant item.
	 * @return string Formatted label.
	 */
	function gn_variant_label( array $variant ): string {
		return ( $variant['category'] ?? '' ) . ' — ' . ( $variant['length_in'] ?? '' ) . ' × ' . ( $variant['width_in'] ?? '' ) . ' in';
	}
}

if ( ! function_exists( 'gn_reference_price' ) ) {
	/**
	 * Reference price lookup.
	 *
	 * @param array $variant Variant data.
	 * @param bool  $with_pillow_top Pillow top flag.
	 * @return int Price in INR.
	 */
	function gn_reference_price( array $variant, bool $with_pillow_top ): int {
		return (int) ( $variant[ $with_pillow_top ? 'reference_with_pt_inr' : 'reference_without_pt_inr' ] ?? 0 );
	}
}

if ( ! function_exists( 'gn_display_price' ) ) {
	/**
	 * Display price calculator.
	 *
	 * @param array  $product         Product array.
	 * @param string $variant_id      Variant identifier.
	 * @param bool   $with_pillow_top Pillow top flag.
	 * @param array  $options         Optional extended variation attributes (height, firmness, colour).
	 * @return int|null Computed price or null if unavailable.
	 */
	function gn_display_price( array $product, string $variant_id, bool $with_pillow_top, array $options = array() ): ?int {
		if ( ! isset( $product['variants'][ $variant_id ] ) ) {
			return null;
		}
		if ( ! empty( $product['variation_prices'] ) ) {
			$defaults = $product['default_options'] ?? array();
			$pt_key   = $with_pillow_top ? 'with' : 'without';
			$height   = (string) ( $options['height'] ?? ( $defaults['height'] ?? '' ) );
			$firmness = (string) ( $options['firmness'] ?? ( $defaults['firmness'] ?? '' ) );
			$colour   = (string) ( $options['colour'] ?? ( $defaults['colour'] ?? '' ) );
			$full_key = $variant_id . '|' . $height . '|' . $pt_key . '|' . $firmness . '|' . $colour;
			if ( isset( $product['variation_prices'][ $full_key ] ) ) {
				return (int) $product['variation_prices'][ $full_key ];
			}
		}
		if ( empty( $product['variant_prices_approved'] ) ) {
			return gn_reference_price( $product['variants'][ $variant_id ], $with_pillow_top );
		}
		$key    = $variant_id . ':' . ( $with_pillow_top ? 'with' : 'without' );
		$amount = $product['approved_prices_inr'][ $key ] ?? null;
		return is_int( $amount ) && $amount > 0 ? $amount : null;
	}
}

if ( ! function_exists( 'gn_validate_purchase' ) ) {
	/**
	 * Purchase validation.
	 *
	 * @param array  $product Product array.
	 * @param string $variant_id Variant ID.
	 * @param bool   $with_pillow_top Pillow top flag.
	 * @return array Validation result and optional line item.
	 */
	function gn_validate_purchase( array $product, string $variant_id, bool $with_pillow_top ): array {
		if ( ! isset( $product['variants'][ $variant_id ] ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'Please select an available mattress size.', 'goodnite' ),
			);
		}
		$key      = $variant_id . ':' . ( $with_pillow_top ? 'with' : 'without' );
		$approved = $product['approved_prices_inr'][ $key ] ?? null;
		if ( empty( $product['variant_prices_approved'] ) || ! is_int( $approved ) || $approved <= 0 ) {
			return array(
				'ok'    => false,
				'error' => __( 'Pricing is not yet available for online checkout. Please contact Goodnite for assistance.', 'goodnite' ),
			);
		}
		return array(
			'ok'        => true,
			'line_item' => array(
				'product_id'      => $product['id'],
				'product_name'    => $product['name'],
				'variant_id'      => $variant_id,
				'length_in'       => $product['variants'][ $variant_id ]['length_in'],
				'width_in'        => $product['variants'][ $variant_id ]['width_in'],
				'with_pillow_top' => $with_pillow_top,
				'price_inr'       => $approved,
			),
		);
	}
}

if ( ! function_exists( 'gn_json_for_script' ) ) {
	/**
	 * Safe JSON encoder for inline script blocks.
	 *
	 * @param mixed $value Value to encode.
	 * @return string JSON string.
	 */
	function gn_json_for_script( $value ): string {
		return (string) json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
	}
}

/**
 * Extract WooCommerce variation matrix (sizes, heights, firmness, colour, pillow top, and prices).
 *
 * @param WC_Product $wc_product WooCommerce product object.
 * @return array<string, mixed>|null Structured variation data or null when no priced variations exist.
 */
function goodnite_extract_wc_variations( WC_Product $wc_product ): ?array {
	if ( ! $wc_product->is_type( 'variable' ) ) {
		return null;
	}

	$child_ids = $wc_product->get_children();
	if ( empty( $child_ids ) ) {
		return null;
	}

	$dim_unit       = get_option( 'woocommerce_dimension_unit', 'cm' );
	$variants       = array();
	$approved       = array();
	$var_prices     = array();
	$heights        = array();
	$pillow_tops    = array();
	$firmness_opts  = array();
	$colours        = array();
	$default_combo  = null;
	$min_price      = null;

	foreach ( $child_ids as $cid ) {
		$v = wc_get_product( (int) $cid );
		if ( ! $v instanceof WC_Product_Variation || 'publish' !== $v->get_status() ) {
			continue;
		}

		$raw_price = $v->get_regular_price() ?: $v->get_price();
		$price_int = is_numeric( $raw_price ) ? (int) round( (float) $raw_price ) : 0;
		$attrs     = $v->get_attributes();

		$bed_type  = trim( (string) ( $attrs['bed-type'] ?? ( $attrs['pa_bed-type'] ?? '' ) ) );
		$dimension = trim( (string) ( $attrs['dimension'] ?? ( $attrs['pa_dimension'] ?? '' ) ) );
		$height    = trim( (string) ( $attrs['height'] ?? ( $attrs['pa_height'] ?? '' ) ) );
		$pt_raw    = trim( (string) ( $attrs['pillow-top'] ?? ( $attrs['pa_pillow-top'] ?? 'Without Pillow Top' ) ) );
		$firmness  = trim( (string) ( $attrs['firmness-option'] ?? ( $attrs['pa_firmness-option'] ?? '' ) ) );
		$colour    = trim( (string) ( $attrs['colour'] ?? ( $attrs['pa_colour'] ?? '' ) ) );

		$len_in = (float) get_post_meta( (int) $cid, '_gn_length_in', true );
		$wid_in = (float) get_post_meta( (int) $cid, '_gn_width_in', true );

		if ( ( $len_in <= 0 || $wid_in <= 0 ) && preg_match( '/(\d+(?:\.\d+)?)\s*[x×]\s*(\d+(?:\.\d+)?)/i', $dimension, $dm ) ) {
			$len_in = (float) $dm[1];
			$wid_in = (float) $dm[2];
		}
		if ( $len_in <= 0 && '' !== $v->get_length() ) {
			$len_in = ( 'in' === $dim_unit ) ? (float) $v->get_length() : round( (float) $v->get_length() / 2.54, 1 );
		}
		if ( $wid_in <= 0 && '' !== $v->get_width() ) {
			$wid_in = ( 'in' === $dim_unit ) ? (float) $v->get_width() : round( (float) $v->get_width() / 2.54, 1 );
		}

		$len_num = ( floor( $len_in ) === $len_in ) ? (int) $len_in : $len_in;
		$wid_num = ( floor( $wid_in ) === $wid_in ) ? (int) $wid_in : $wid_in;
		$size_id = (string) ( get_post_meta( (int) $cid, '_gn_size_id', true ) ?: ( ( $len_num > 0 && $wid_num > 0 ) ? ( $len_num . 'x' . $wid_num ) : sanitize_title( $dimension ?: (string) $cid ) ) );

		if ( ! isset( $variants[ $size_id ] ) ) {
			$variants[ $size_id ] = array(
				'id'                       => $size_id,
				'length_in'                => $len_num,
				'width_in'                 => $wid_num,
				'category'                 => $bed_type ?: 'Standard',
				'reference_without_pt_inr' => 0,
				'reference_with_pt_inr'    => 0,
			);
		}

		$is_with_pt = ( false !== stripos( $pt_raw, 'with pillow' ) && false === stripos( $pt_raw, 'without' ) );
		$pt_key     = $is_with_pt ? 'with' : 'without';

		if ( '' !== $height && ! in_array( $height, $heights, true ) ) {
			$heights[] = $height;
		}
		if ( ! in_array( $pt_key, $pillow_tops, true ) ) {
			$pillow_tops[] = $pt_key;
		}
		if ( '' !== $firmness && ! in_array( $firmness, $firmness_opts, true ) ) {
			$firmness_opts[] = $firmness;
		}
		if ( '' !== $colour && ! in_array( $colour, $colours, true ) ) {
			$colours[] = $colour;
		}

		if ( $price_int > 0 ) {
			$full_key                = $size_id . '|' . $height . '|' . $pt_key . '|' . $firmness . '|' . $colour;
			$var_prices[ $full_key ] = $price_int;

			$legacy_key = $size_id . ':' . $pt_key;
			if ( ! isset( $approved[ $legacy_key ] ) || $price_int < $approved[ $legacy_key ] ) {
				$approved[ $legacy_key ] = $price_int;
			}
			$ref_col = $is_with_pt ? 'reference_with_pt_inr' : 'reference_without_pt_inr';
			if ( 0 === $variants[ $size_id ][ $ref_col ] || $price_int < $variants[ $size_id ][ $ref_col ] ) {
				$variants[ $size_id ][ $ref_col ] = $price_int;
			}

			if ( null === $min_price || $price_int < $min_price ) {
				$min_price     = $price_int;
				$default_combo = array(
					'variant'  => $size_id,
					'height'   => $height,
					'pillow'   => $pt_key,
					'firmness' => $firmness,
					'colour'   => $colour,
				);
			}
		}
	}

	if ( empty( $var_prices ) || empty( $variants ) ) {
		return null;
	}

	// Sort heights naturally by numeric inches (e.g. 5 in, 6 in, 8 in, 10 in, 12 in).
	usort(
		$heights,
		static function ( string $a, string $b ): int {
			$na = preg_match( '/(\d+(?:\.\d+)?)/', $a, $ma ) ? (float) $ma[1] : 0.0;
			$nb = preg_match( '/(\d+(?:\.\d+)?)/', $b, $mb ) ? (float) $mb[1] : 0.0;
			return $na <=> $nb;
		}
	);

	return array(
		'variants'                => $variants,
		'default_variant'         => $default_combo['variant'] ?? (string) array_key_first( $variants ),
		'approved_prices_inr'     => $approved,
		'variation_prices'        => $var_prices,
		'variant_prices_approved' => true,
		'option_sets'             => array(
			'heights'          => $heights,
			'pillow_tops'      => $pillow_tops,
			'firmness_options' => $firmness_opts,
			'colours'          => $colours,
		),
		'default_options'         => array(
			'height'   => $default_combo['height'] ?? ( $heights[0] ?? '' ),
			'pillow'   => $default_combo['pillow'] ?? ( $pillow_tops[0] ?? 'without' ),
			'firmness' => $default_combo['firmness'] ?? ( $firmness_opts[0] ?? '' ),
			'colour'   => $default_combo['colour'] ?? ( $colours[0] ?? '' ),
		),
	);
}

/**
 * Get product configuration data array, enriched with SCF custom fields
 * and falling back to the reference prototype dataset.
 *
 * @param int|null $post_id Product post ID if in loop.
 * @return array Product data structure.
 */
function goodnite_get_product_data( ?int $post_id = null ): array {
	$data_file = get_template_directory() . '/inc/data/kayler.php';
	$product   = file_exists( $data_file ) ? require $data_file : array();

	$product['option_sets']     = $product['option_sets'] ?? array(
		'heights'          => array(),
		'pillow_tops'      => array( 'without', 'with' ),
		'firmness_options' => array(),
		'colours'          => array(),
	);
	$product['default_options'] = $product['default_options'] ?? array(
		'height'   => '',
		'pillow'   => 'without',
		'firmness' => '',
		'colour'   => '',
	);
	$product['variation_prices'] = $product['variation_prices'] ?? array();
	$product['tax_note']         = $product['tax_note'] ?? 'Inclusive all taxes';

	if ( ! $post_id ) {
		$post_id = get_the_ID() ?: get_queried_object_id();
	}

	if ( $post_id && ( 'product' === get_post_type( $post_id ) || is_singular( 'product' ) || is_page() ) ) {
		// 1. Native WooCommerce Product Extraction.
		$wc_product = function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
		if ( $wc_product ) {
			$product['id']   = (string) $wc_product->get_id();
			$product['name'] = $wc_product->get_name();

			$short_desc = $wc_product->get_short_description();
			if ( ! empty( $short_desc ) ) {
				$product['intro'] = wp_strip_all_tags( $short_desc );
			}

			// Gallery images.
			$image_id    = $wc_product->get_image_id();
			$gallery_ids = $wc_product->get_gallery_image_ids();
			if ( $image_id || ! empty( $gallery_ids ) ) {
				$new_gallery = array();
				if ( $image_id ) {
					$alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
					$new_gallery[] = array(
						'src'      => wp_get_attachment_image_url( $image_id, 'full' ) ?: '',
						'alt'      => $alt ? (string) $alt : $wc_product->get_name(),
						'label'    => 'Full mattress view',
						'approved' => true,
						'is_full'  => true,
					);
				}
				foreach ( $gallery_ids as $idx => $gid ) {
					$alt = get_post_meta( $gid, '_wp_attachment_image_alt', true );
					$new_gallery[] = array(
						'src'      => wp_get_attachment_image_url( $gid, 'full' ) ?: '',
						'alt'      => $alt ? (string) $alt : $wc_product->get_name(),
						'label'    => 'View ' . ( $idx + 2 ),
						'approved' => true,
						'is_full'  => true,
					);
				}
				if ( ! empty( $new_gallery ) ) {
					$product['gallery'] = $new_gallery;
				}
			}

			// Collection category.
			$terms = get_the_terms( $post_id, 'product_cat' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$product['collection']     = $terms[0]->name;
				$term_link                 = get_term_link( $terms[0] );
				if ( ! is_wp_error( $term_link ) ) {
					$product['collection_url'] = $term_link;
				}
			}

			if ( $wc_product->is_purchasable() ) {
				$product['cart_connected'] = true;
			}

			// Extract live WooCommerce variations and pricing when available.
			$wc_var_data = goodnite_extract_wc_variations( $wc_product );
			if ( null !== $wc_var_data ) {
				$product['variants']                = $wc_var_data['variants'];
				$product['default_variant']         = $wc_var_data['default_variant'];
				$product['approved_prices_inr']     = $wc_var_data['approved_prices_inr'];
				$product['variation_prices']        = $wc_var_data['variation_prices'];
				$product['variant_prices_approved'] = true;
				$product['option_sets']             = $wc_var_data['option_sets'];
				$product['default_options']         = $wc_var_data['default_options'];
			}

			$raw_tax_note = trim( (string) get_post_meta( $post_id, '_gn_tax_note', true ) );
			if ( '' !== $raw_tax_note && ! in_array( strtolower( $raw_tax_note ), array( 'needs confirmation', 'tbd', 'n/a' ), true ) ) {
				$product['tax_note'] = $raw_tax_note;
			}
		}

		// 2. Secure Custom Fields (SCF) Dynamic Enrichment.
		if ( function_exists( 'get_field' ) ) {
			// Overview / Tagline.
			$tagline = get_field( 'product_tagline', $post_id );
			if ( ! empty( $tagline ) ) {
				$product['intro'] = (string) $tagline;
			}

			// Comfort Feel.
			$comfort_pos = get_field( 'comfort_feel_position', $post_id );
			if ( null !== $comfort_pos && '' !== $comfort_pos ) {
				$product['comfort']['position'] = (int) $comfort_pos;
			}
			$comfort_notes = get_field( 'comfort_feel_notes', $post_id );
			if ( ! empty( $comfort_notes ) ) {
				$product['comfort']['notes'] = (string) $comfort_notes;
			}

			// Feature Pills repeater.
			$pills = get_field( 'pdp_feature_pills', $post_id );
			if ( ! empty( $pills ) && is_array( $pills ) ) {
				$preset_icons = array(
					'core-support'       => 'PDP Icons/Core Support.png',
					'natural-freshness'  => 'PDP Icons/Natural Freshness.png',
					'quilted-finish'     => 'PDP Icons/Quilted Finish.png',
					'responsive-comfort' => 'PDP Icons/Responsive Comfort.png',
				);
				$parsed_pills = array();
				foreach ( $pills as $pill ) {
					$label  = ! empty( $pill['pill_label'] ) ? (string) $pill['pill_label'] : '';
					$preset = ! empty( $pill['pill_preset'] ) ? (string) $pill['pill_preset'] : 'core-support';
					$icon   = '';
					if ( ! empty( $pill['pill_icon'] ) ) {
						if ( is_array( $pill['pill_icon'] ) && ! empty( $pill['pill_icon']['url'] ) ) {
							$icon = $pill['pill_icon']['url'];
						} elseif ( is_numeric( $pill['pill_icon'] ) ) {
							$icon = wp_get_attachment_image_url( (int) $pill['pill_icon'], 'thumbnail' ) ?: '';
						} elseif ( is_string( $pill['pill_icon'] ) ) {
							$icon = $pill['pill_icon'];
						}
					}
					if ( empty( $icon ) && isset( $preset_icons[ $preset ] ) ) {
						$icon = $preset_icons[ $preset ];
					}
					if ( $label ) {
						$parsed_pills[] = array(
							'icon'   => $icon,
							'preset' => $preset,
							'label'  => $label,
						);
					}
				}
				if ( ! empty( $parsed_pills ) ) {
					$product['feature_pills'] = $parsed_pills;
				}
			}

			// Construction Section.
			$const_title = get_field( 'construction_title', $post_id );
			if ( ! empty( $const_title ) ) {
				$product['construction']['title'] = (string) $const_title;
			}
			$const_img = get_field( 'construction_image', $post_id );
			if ( ! empty( $const_img ) ) {
				if ( is_array( $const_img ) && ! empty( $const_img['url'] ) ) {
					$product['construction']['image'] = $const_img['url'];
				} elseif ( is_numeric( $const_img ) ) {
					$product['construction']['image'] = wp_get_attachment_image_url( (int) $const_img, 'full' ) ?: $product['construction']['image'];
				} elseif ( is_string( $const_img ) ) {
					$product['construction']['image'] = $const_img;
				}
			}
			$const_layers = get_field( 'construction_layers', $post_id );
			if ( ! empty( $const_layers ) && is_array( $const_layers ) ) {
				$parsed_layers = array();
				foreach ( $const_layers as $layer ) {
					$step  = ! empty( $layer['layer_step'] ) ? (string) $layer['layer_step'] : '';
					$title = ! empty( $layer['layer_title'] ) ? (string) $layer['layer_title'] : '';
					$desc  = ! empty( $layer['layer_description'] ) ? (string) $layer['layer_description'] : '';
					if ( $title ) {
						$parsed_layers[] = array(
							'step'        => $step,
							'title'       => $title,
							'description' => $desc,
						);
					}
				}
				if ( ! empty( $parsed_layers ) ) {
					$product['construction']['layers'] = $parsed_layers;
				}
			}

			// Technologies Section.
			$tech_title = get_field( 'tech_section_title', $post_id );
			if ( ! empty( $tech_title ) ) {
				$product['tech_section_title'] = (string) $tech_title;
			}
			$tech_list = get_field( 'technologies_list', $post_id );
			if ( ! empty( $tech_list ) && is_array( $tech_list ) ) {
				$parsed_tech = array();
				foreach ( $tech_list as $tech ) {
					$tech_name = ! empty( $tech['tech_name'] ) ? (string) $tech['tech_name'] : '';
					$video_url = '';
					if ( ! empty( $tech['tech_video'] ) ) {
						if ( is_array( $tech['tech_video'] ) && ! empty( $tech['tech_video']['url'] ) ) {
							$video_url = $tech['tech_video']['url'];
						} elseif ( is_string( $tech['tech_video'] ) ) {
							$video_url = $tech['tech_video'];
						} elseif ( is_numeric( $tech['tech_video'] ) ) {
							$video_url = wp_get_attachment_url( (int) $tech['tech_video'] ) ?: '';
						}
					}
					$poster_url = '';
					if ( ! empty( $tech['tech_poster'] ) ) {
						if ( is_array( $tech['tech_poster'] ) && ! empty( $tech['tech_poster']['url'] ) ) {
							$poster_url = $tech['tech_poster']['url'];
						} elseif ( is_string( $tech['tech_poster'] ) ) {
							$poster_url = $tech['tech_poster'];
						} elseif ( is_numeric( $tech['tech_poster'] ) ) {
							$poster_url = wp_get_attachment_image_url( (int) $tech['tech_poster'], 'full' ) ?: '';
						}
					}
					if ( $tech_name ) {
						$parsed_tech[] = array(
							'name'    => $tech_name,
							'tagline' => ! empty( $tech['tech_tagline'] ) ? (string) $tech['tech_tagline'] : '',
							'video'   => $video_url,
							'poster'  => $poster_url,
							'has_tm'  => in_array( $tech_name, array( 'CloudFlex', 'SupportCore' ), true ),
						);
					}
				}
				if ( ! empty( $parsed_tech ) ) {
					$product['technologies'] = $parsed_tech;
				}
			}

			// Specifications, Care, and Shipping accordions.
			$spec_mat = get_field( 'spec_materials', $post_id );
			if ( ! empty( $spec_mat ) ) {
				$product['specs']['materials'] = (string) $spec_mat;
			}
			$care_inst = get_field( 'care_instructions', $post_id );
			if ( ! empty( $care_inst ) ) {
				$product['specs']['care'] = (string) $care_inst;
			}
			$shipping = get_field( 'shipping_return_policy', $post_id );
			if ( ! empty( $shipping ) ) {
				$product['specs']['shipping'] = (string) $shipping;
			}

			// Custom Size calculator parameters.
			$rate_wopt = get_field( 'rate_without_pt', $post_id );
			if ( null !== $rate_wopt && '' !== $rate_wopt ) {
				$product['custom']['rate_without_pt'] = (float) $rate_wopt;
			}
			$rate_wpt = get_field( 'rate_with_pt', $post_id );
			if ( null !== $rate_wpt && '' !== $rate_wpt ) {
				$product['custom']['rate_with_pt'] = (float) $rate_wpt;
			}
			$max_dim = get_field( 'preview_max_dimension', $post_id );
			if ( null !== $max_dim && '' !== $max_dim ) {
				$product['custom']['preview_max_dimension_in'] = (int) $max_dim;
			}
			$pillow_top = get_field( 'pillow_top_explanation', $post_id );
			if ( ! empty( $pillow_top ) ) {
				$product['pillow_top_explanation'] = (string) $pillow_top;
			}

			// Product FAQs.
			$faqs = get_field( 'product_faqs', $post_id );
			if ( ! empty( $faqs ) && is_array( $faqs ) ) {
				$parsed_faqs = array();
				foreach ( $faqs as $faq ) {
					$q = ! empty( $faq['faq_question'] ) ? (string) $faq['faq_question'] : '';
					$a = ! empty( $faq['faq_answer'] ) ? (string) $faq['faq_answer'] : '';
					if ( $q && $a ) {
						$parsed_faqs[] = array(
							'question' => $q,
							'answer'   => $a,
						);
					}
				}
				if ( ! empty( $parsed_faqs ) ) {
					$product['faqs'] = $parsed_faqs;
				}
			}

			// Recommended Mattresses.
			$recs = get_field( 'recommended_products', $post_id );
			if ( ! empty( $recs ) && is_array( $recs ) ) {
				$parsed_recs = array();
				foreach ( $recs as $rec ) {
					$rec_id = is_object( $rec ) ? $rec->ID : (int) $rec;
					if ( $rec_id ) {
						$rec_post = get_post( $rec_id );
						if ( $rec_post ) {
							$terms    = get_the_terms( $rec_id, 'product_cat' );
							$col_name = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'Collection';
							$thumb_id = get_post_thumbnail_id( $rec_id );
							$img_url  = $thumb_id ? ( wp_get_attachment_image_url( $thumb_id, 'large' ) ?: '' ) : '';
							$rec_wc   = function_exists( 'wc_get_product' ) ? wc_get_product( $rec_id ) : null;
							$rec_tech = trim( (string) get_post_meta( $rec_id, '_gn_card_technology', true ) );
							$rec_p    = '';
							if ( $rec_wc ) {
								$raw_rp = $rec_wc->is_type( 'variable' ) ? $rec_wc->get_variation_price( 'min', true ) : $rec_wc->get_price();
								if ( is_numeric( $raw_rp ) && (float) $raw_rp > 0 ) {
									$rec_p = gn_money( (int) round( (float) $raw_rp ) );
								}
							}
							$parsed_recs[] = array(
								'name'       => get_the_title( $rec_id ),
								'collection' => $col_name,
								'technology' => $rec_tech,
								'price'      => $rec_p,
								'url'        => get_permalink( $rec_id ),
								'image'      => $img_url,
								'alt'        => get_the_title( $rec_id ),
								'is_url'     => true,
							);
						}
					}
				}
				if ( ! empty( $parsed_recs ) ) {
					$product['recommendations'] = $parsed_recs;
				}
			}
		}
	}

	return $product;
}

/**
 * Get contact phone/whatsapp settings.
 *
 * @return array
 */
function goodnite_get_contact_data(): array {
	$contact_file = get_template_directory() . '/inc/data/contact.php';
	if ( file_exists( $contact_file ) ) {
		return require $contact_file;
	}
	return array(
		'whatsapp' => null,
		'phone'    => null,
	);
}
