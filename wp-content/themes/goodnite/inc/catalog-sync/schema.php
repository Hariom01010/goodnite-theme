<?php
/**
 * Goodnite Catalog Import/Export spreadsheet schema, normalizers, and bundle builder.
 *
 * Maps the 79-column client "Product Data" format to structured Goodnite/WooCommerce
 * product bundles (and back) without requiring ACF meta internals or AI.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exact 79 columns matching the client "Product Data" spreadsheet.
 *
 * @return array<int, string>
 */
function goodnite_catalog_columns(): array {
	$cols = array(
		'Product Name',
		'Product ID',
		'Product SKU',
		'Collection',
		'Status',
		'Page Title',
		'Breadcrumb',
		'Feature Pill 1',
		'Feature Pill 2',
		'Feature Pill 3',
		'Feature Pill 4',
		'Comfort Feel',
		'Firmness Option',
		'Colour',
		'Size ID',
		'Bed Type',
		'Length (in)',
		'Width (in)',
		'Height (in)',
		'Height',
		'Pillow Top',
		'Available Heights',
		'Price (INR)',
		'Starting Price (INR)',
		'Tax Note',
		'Custom Size Rate per sq. inch (INR)',
		'Mattress Material',
		'Cover Material',
		'Care Instructions',
		'Shipping and Return Policy',
	);

	for ( $i = 1; $i <= 10; $i++ ) {
		$cols[] = "Layer {$i} Title";
		$cols[] = "Layer {$i} Description";
	}
	for ( $i = 1; $i <= 6; $i++ ) {
		$cols[] = "Tech Card {$i} Title";
		$cols[] = "Tech Card {$i} Text";
	}

	$cols[] = 'Product Card Line';
	$cols[] = 'Product Card Technology';
	$cols[] = 'Recommended Products';
	$cols[] = 'Tagline (not on page)';
	$cols[] = 'Short Description (not on page)';
	$cols[] = 'Description (not on page)';

	for ( $i = 1; $i <= 5; $i++ ) {
		$cols[] = "FAQ {$i} Question";
		$cols[] = "FAQ {$i} Answer";
	}

	$cols[] = 'Notes';

	return $cols;
}

/**
 * Zero-based indices of columns that hold numeric values in XLSX exports.
 *
 * @return array<int, int>
 */
function goodnite_catalog_numeric_column_indices(): array {
	return array( 16, 17, 18, 22, 23, 25 );
}

/**
 * Check whether a text cell is a spreadsheet placeholder (e.g. "Needs confirmation").
 *
 * @param string $value Raw cell text.
 * @return bool
 */
function goodnite_catalog_is_placeholder( string $value ): bool {
	$norm = strtolower( trim( $value ) );
	return in_array( $norm, array( 'needs confirmation', 'tbd', 'to be confirmed', 'n/a', 'pending' ), true );
}

/**
 * Parse a price or numeric field, stripping currency symbols and commas.
 *
 * @param string $raw Raw input.
 * @return float|null Parsed number or null if empty/invalid.
 */
function goodnite_catalog_parse_number( string $raw ): ?float {
	$clean = trim( str_replace( array( '₹', 'INR', 'Rs.', 'Rs', ',', ' ' ), '', $raw ) );
	if ( '' === $clean || ! is_numeric( $clean ) ) {
		return null;
	}
	return (float) $clean;
}

/**
 * Create a clean URL slug without relying on WordPress runtime when testing in CLI.
 *
 * @param string $text Raw label or ID.
 * @return string Lowercase hyphenated slug.
 */
function goodnite_catalog_slugify( string $text ): string {
	$text = strtolower( trim( $text ) );
	$text = preg_replace( '/[^a-z0-9]+/', '-', $text ) ?? '';
	return trim( $text, '-' );
}

/**
 * Map a Collection label (e.g. "Dreamer Series") to canonical category slug + display label.
 *
 * @param string $raw_collection Raw spreadsheet collection value.
 * @return array{slug:string,name:string}
 */
function goodnite_catalog_normalize_collection( string $raw_collection ): array {
	$name = trim( $raw_collection );
	if ( '' === $name ) {
		return array(
			'slug' => 'uncategorized',
			'name' => 'Mattresses',
		);
	}

	$base = preg_replace( '/\s+(series|collection)$/i', '', $name ) ?? $name;
	$slug = goodnite_catalog_slugify( $base );
	if ( '' === $slug ) {
		$slug = goodnite_catalog_slugify( $name );
	}

	return array(
		'slug' => $slug,
		'name' => $name,
	);
}

/**
 * Map a Comfort Feel label to the 0..4 scale position used by ACF field comfort_feel_position.
 *
 * @param string $label Comfort label.
 * @return int Scale index 0..4 (defaults to 2 = Medium).
 */
function goodnite_catalog_comfort_position( string $label ): int {
	$norm = strtolower( trim( $label ) );
	$map  = array(
		'extra firm'  => 0,
		'firm'        => 1,
		'medium'      => 2,
		'plush'       => 3,
		'extra plush' => 4,
	);
	return $map[ $norm ] ?? 2;
}

/**
 * Map comfort position index back to canonical label.
 *
 * @param int $pos Position 0..4.
 * @return string
 */
function goodnite_catalog_comfort_label( int $pos ): string {
	$labels = array( 'Extra Firm', 'Firm', 'Medium', 'Plush', 'Extra Plush' );
	return $labels[ $pos ] ?? 'Medium';
}

/**
 * Guess ACF pill_preset slug from human-readable feature pill label.
 *
 * @param string $label Feature pill text.
 * @return string Preset slug matching group_goodnite_product_pdp.json choices.
 */
function goodnite_catalog_pill_preset( string $label ): string {
	$norm = strtolower( trim( $label ) );
	if ( false !== strpos( $norm, 'core support' ) || false !== strpos( $norm, 'support foundation' ) ) {
		return 'core-support';
	}
	if ( false !== strpos( $norm, 'fresh' ) || false !== strpos( $norm, 'moisture' ) || false !== strpos( $norm, 'anti-static' ) ) {
		return 'natural-freshness';
	}
	if ( false !== strpos( $norm, 'quilt' ) || false !== strpos( $norm, 'sculpted' ) || false !== strpos( $norm, 'plush first' ) ) {
		return 'quilted-finish';
	}
	if ( false !== strpos( $norm, 'responsive' ) || false !== strpos( $norm, 'comfort' ) || false !== strpos( $norm, 'spring' ) ) {
		return 'responsive-comfort';
	}
	return 'custom';
}

/**
 * Convert plain newline/bullet text from "Mattress Material" and "Cover Material" into PDP spec HTML.
 *
 * @param string $mattress_material Raw Mattress Material cell.
 * @param string $cover_material    Raw Cover Material cell.
 * @return string Clean HTML for spec_materials WYSIWYG field.
 */
function goodnite_catalog_format_materials_html( string $mattress_material, string $cover_material ): string {
	$parts = array();

	$build_list = static function ( string $heading, string $raw ): string {
		$raw = trim( $raw );
		if ( '' === $raw || goodnite_catalog_is_placeholder( $raw ) ) {
			return '';
		}
		// If already contains HTML tags, keep cleanly scoped.
		if ( false !== strpos( $raw, '<li' ) || false !== strpos( $raw, '<p' ) ) {
			return '<p><strong>' . htmlspecialchars( $heading, ENT_QUOTES, 'UTF-8' ) . ':</strong></p>' . $raw;
		}
		$lines = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
		$items = array();
		foreach ( $lines as $line ) {
			$line = trim( ltrim( trim( $line ), '-•*' ) );
			if ( '' !== $line ) {
				$items[] = '<li>' . htmlspecialchars( $line, ENT_QUOTES, 'UTF-8' ) . '</li>';
			}
		}
		if ( empty( $items ) ) {
			return '';
		}
		return '<p><strong>' . htmlspecialchars( $heading, ENT_QUOTES, 'UTF-8' ) . ':</strong></p><ul>' . implode( '', $items ) . '</ul>';
	};

	$m_html = $build_list( 'Mattress Material', $mattress_material );
	$c_html = $build_list( 'Cover Material', $cover_material );
	if ( '' !== $m_html ) {
		$parts[] = $m_html;
	}
	if ( '' !== $c_html ) {
		$parts[] = $c_html;
	}

	return implode( '', $parts );
}

/**
 * Split PDP spec_materials HTML back into plain newline Mattress Material & Cover Material fields.
 *
 * @param string $html Raw spec_materials WYSIWYG HTML.
 * @return array{mattress_material:string,cover_material:string}
 */
function goodnite_catalog_extract_materials_text( string $html ): array {
	$html = trim( $html );
	if ( '' === $html ) {
		return array(
			'mattress_material' => '',
			'cover_material'    => '',
		);
	}

	$sections = preg_split( '/<p>\s*<strong>\s*(Cover Material|Mattress Material)\s*:?\s*<\/strong>\s*<\/p>/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( false === $sections || count( $sections ) < 2 ) {
		return array(
			'mattress_material' => goodnite_catalog_html_to_lines( $html ),
			'cover_material'    => '',
		);
	}

	$mattress = '';
	$cover    = '';
	$count    = count( $sections );
	for ( $i = 1; $i < $count - 1; $i += 2 ) {
		$label = strtolower( trim( $sections[ $i ] ) );
		$body  = goodnite_catalog_html_to_lines( $sections[ $i + 1 ] );
		if ( false !== strpos( $label, 'cover' ) ) {
			$cover = $body;
		} else {
			$mattress = $body;
		}
	}

	return array(
		'mattress_material' => $mattress,
		'cover_material'    => $cover,
	);
}

/**
 * Convert simple WYSIWYG HTML (<p>, <li>, <br>) into readable multi-line plain text for spreadsheet export.
 *
 * @param string $html Raw HTML.
 * @return string Plain lines.
 */
function goodnite_catalog_html_to_lines( string $html ): string {
	$html = trim( $html );
	if ( '' === $html ) {
		return '';
	}
	$text = preg_replace( '/<\s*(?:br|\/p|\/li|\/div|\/h[1-6])\s*\/?>/i', "\n", $html ) ?? $html;
	$text = preg_replace( '/<\s*li[^>]*>/i', '', $text ) ?? $text;
	$text = strip_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$lines = array_values(
		array_filter(
			array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ?: array() ),
			static fn( string $l ): bool => '' !== $l
		)
	);
	return implode( "\n", $lines );
}

/**
 * Convert multiline spreadsheet copy into safe HTML paragraphs/list for WYSIWYG fields.
 *
 * @param string $raw Raw text cell.
 * @return string HTML or empty string.
 */
function goodnite_catalog_text_to_html( string $raw ): string {
	$raw = trim( $raw );
	if ( '' === $raw || goodnite_catalog_is_placeholder( $raw ) ) {
		return '';
	}
	if ( false !== strpos( $raw, '<p' ) || false !== strpos( $raw, '<ul' ) || false !== strpos( $raw, '<li' ) ) {
		return $raw;
	}
	$lines = array_values(
		array_filter(
			array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ?: array() ),
			static fn( string $l ): bool => '' !== $l
		)
	);
	if ( count( $lines ) > 1 ) {
		$items = array_map(
			static fn( string $l ): string => '<li>' . htmlspecialchars( ltrim( $l, '-•* ' ), ENT_QUOTES, 'UTF-8' ) . '</li>',
			$lines
		);
		return '<ul>' . implode( '', $items ) . '</ul>';
	}
	return '<p>' . htmlspecialchars( $lines[0] ?? $raw, ENT_QUOTES, 'UTF-8' ) . '</p>';
}

/**
 * Parse spreadsheet rows into normalized product bundles + variation matrices + validation report.
 *
 * @param array<int, array<int, string>> $rows Raw 2D rows including header at index 0.
 * @return array{
 *   ok:bool,
 *   error?:string,
 *   products?:array<int, array<string, mixed>>,
 *   summary?:array<string, mixed>,
 *   warnings?:array<int, string>
 * }
 */
function goodnite_catalog_parse_rows( array $rows ): array {
	if ( count( $rows ) < 2 ) {
		return array(
			'ok'    => false,
			'error' => 'Spreadsheet must include a header row and at least one product data row.',
		);
	}

	$header_row = $rows[0];
	$col_map    = array();
	foreach ( $header_row as $idx => $title ) {
		$key = strtolower( preg_replace( '/\s+/', ' ', trim( (string) $title ) ) ?? '' );
		if ( '' !== $key && ! isset( $col_map[ $key ] ) ) {
			$col_map[ $key ] = $idx;
		}
	}

	$required = array( 'product name', 'bed type', 'length (in)', 'width (in)', 'price (inr)' );
	$missing  = array();
	foreach ( $required as $req ) {
		if ( ! isset( $col_map[ $req ] ) ) {
			$missing[] = $req;
		}
	}
	if ( ! empty( $missing ) ) {
		return array(
			'ok'    => false,
			'error' => 'Missing required columns: ' . implode( ', ', $missing ) . '. Please download and follow the Goodnite template.',
		);
	}

	$cell = static function ( array $row, string $col_name ) use ( $col_map ): string {
		$k = strtolower( preg_replace( '/\s+/', ' ', trim( $col_name ) ) ?? '' );
		if ( ! isset( $col_map[ $k ] ) ) {
			return '';
		}
		return trim( (string) ( $row[ $col_map[ $k ] ] ?? '' ) );
	};

	$grouped  = array();
	$warnings = array();
	$skipped  = 0;

	$row_count = count( $rows );
	for ( $r = 1; $r < $row_count; $r++ ) {
		$row        = $rows[ $r ];
		$excel_row  = $r + 1;
		$prod_name  = $cell( $row, 'Product Name' );
		$prod_id    = $cell( $row, 'Product ID' );
		$slug       = '' !== $prod_id ? goodnite_catalog_slugify( $prod_id ) : goodnite_catalog_slugify( $prod_name );

		if ( '' === $slug ) {
			++$skipped;
			continue;
		}

		if ( ! isset( $grouped[ $slug ] ) ) {
			$grouped[ $slug ] = array(
				'slug'               => $slug,
				'name'               => $prod_name ?: ucwords( str_replace( '-', ' ', $slug ) ),
				'sku'                => $cell( $row, 'Product SKU' ),
				'collection_raw'     => $cell( $row, 'Collection' ),
				'collection'         => goodnite_catalog_normalize_collection( $cell( $row, 'Collection' ) ),
				'status_raw'         => $cell( $row, 'Status' ) ?: 'In catalogue',
				'page_title'         => $cell( $row, 'Page Title' ),
				'breadcrumb'         => $cell( $row, 'Breadcrumb' ),
				'feature_pills'      => array(),
				'comfort_label'      => $cell( $row, 'Comfort Feel' ) ?: 'Medium',
				'comfort_pos'        => goodnite_catalog_comfort_position( $cell( $row, 'Comfort Feel' ) ),
				'available_heights'  => $cell( $row, 'Available Heights' ),
				'starting_price_raw' => $cell( $row, 'Starting Price (INR)' ),
				'tax_note'           => $cell( $row, 'Tax Note' ),
				'mattress_material'  => $cell( $row, 'Mattress Material' ),
				'cover_material'     => $cell( $row, 'Cover Material' ),
				'care_raw'           => $cell( $row, 'Care Instructions' ),
				'shipping_raw'       => $cell( $row, 'Shipping and Return Policy' ),
				'layers'             => array(),
				'technologies'       => array(),
				'card_line'          => $cell( $row, 'Product Card Line' ),
				'card_technology'    => $cell( $row, 'Product Card Technology' ),
				'recommended_raw'    => $cell( $row, 'Recommended Products' ),
				'tagline'            => $cell( $row, 'Tagline (not on page)' ),
				'short_description'  => $cell( $row, 'Short Description (not on page)' ),
				'description'        => $cell( $row, 'Description (not on page)' ),
				'faqs'               => array(),
				'notes'              => $cell( $row, 'Notes' ),
				'featured_image'     => $cell( $row, 'Featured Image' ),
				'gallery_images'     => $cell( $row, 'Gallery Images' ),
				'construction_image' => $cell( $row, 'Construction Image' ),
				'rates_without_pt'   => array(),
				'rates_with_pt'      => array(),
				'variations'         => array(),
				'placeholders'       => array(),
				'source_rows'        => 0,
			);

			for ( $p = 1; $p <= 4; $p++ ) {
				$pill = $cell( $row, "Feature Pill {$p}" );
				if ( '' !== $pill && ! goodnite_catalog_is_placeholder( $pill ) ) {
					$grouped[ $slug ]['feature_pills'][] = array(
						'preset' => goodnite_catalog_pill_preset( $pill ),
						'label'  => $pill,
					);
				}
			}

			for ( $l = 1; $l <= 10; $l++ ) {
				$l_title = $cell( $row, "Layer {$l} Title" );
				$l_desc  = $cell( $row, "Layer {$l} Description" );
				if ( '' !== $l_title ) {
					$grouped[ $slug ]['layers'][] = array(
						'step'        => $l . '.',
						'title'       => $l_title,
						'description' => $l_desc,
					);
				}
			}

			for ( $t = 1; $t <= 6; $t++ ) {
				$t_name = $cell( $row, "Tech Card {$t} Title" );
				$t_text = $cell( $row, "Tech Card {$t} Text" );
				if ( '' !== $t_name ) {
					$grouped[ $slug ]['technologies'][] = array(
						'name'    => $t_name,
						'tagline' => $t_text,
					);
				}
			}

			for ( $f = 1; $f <= 5; $f++ ) {
				$q = $cell( $row, "FAQ {$f} Question" );
				$a = $cell( $row, "FAQ {$f} Answer" );
				if ( '' !== $q && '' !== $a ) {
					$grouped[ $slug ]['faqs'][] = array(
						'question' => $q,
						'answer'   => $a,
					);
				}
			}

			foreach (
				array(
					'Tax Note'                   => $grouped[ $slug ]['tax_note'],
					'Care Instructions'          => $grouped[ $slug ]['care_raw'],
					'Shipping and Return Policy' => $grouped[ $slug ]['shipping_raw'],
					'Recommended Products'       => $grouped[ $slug ]['recommended_raw'],
				) as $fname => $fval
			) {
				if ( goodnite_catalog_is_placeholder( $fval ) ) {
					$grouped[ $slug ]['placeholders'][] = $fname;
				}
			}
		}

		++$grouped[ $slug ]['source_rows'];

		// Build variation entry for this row.
		$bed_type  = $cell( $row, 'Bed Type' );
		$len       = goodnite_catalog_parse_number( $cell( $row, 'Length (in)' ) );
		$wid       = goodnite_catalog_parse_number( $cell( $row, 'Width (in)' ) );
		$ht_num    = goodnite_catalog_parse_number( $cell( $row, 'Height (in)' ) );
		$ht_label  = $cell( $row, 'Height' );
		$pt        = $cell( $row, 'Pillow Top' ) ?: 'Without Pillow Top';
		$firmness  = $cell( $row, 'Firmness Option' );
		$colour    = $cell( $row, 'Colour' );
		$size_id   = $cell( $row, 'Size ID' );
		$price     = goodnite_catalog_parse_number( $cell( $row, 'Price (INR)' ) );
		$var_sku   = $cell( $row, 'Product SKU' );
		$sq_rate   = goodnite_catalog_parse_number( $cell( $row, 'Custom Size Rate per sq. inch (INR)' ) );

		if ( null === $len || null === $wid || '' === $bed_type ) {
			$warnings[] = "Row {$excel_row} ({$grouped[ $slug ]['name']}): skipped due to missing Bed Type or Length/Width.";
			continue;
		}
		if ( null === $price || $price <= 0 ) {
			$warnings[] = "Row {$excel_row} ({$grouped[ $slug ]['name']} {$bed_type} {$len}x{$wid}): missing or zero Price (INR).";
			continue;
		}

		$len_str = ( floor( $len ) === $len ) ? (string) (int) $len : (string) $len;
		$wid_str = ( floor( $wid ) === $wid ) ? (string) (int) $wid : (string) $wid;
		if ( '' === $size_id ) {
			$size_id = $len_str . 'x' . $wid_str;
		}
		$dim_label = $len_str . ' × ' . $wid_str . ' in';

		$ht_str = '';
		if ( null !== $ht_num ) {
			$ht_str = ( floor( $ht_num ) === $ht_num ) ? (string) (int) $ht_num : (string) $ht_num;
		}
		if ( '' === $ht_label && '' !== $ht_str ) {
			$ht_label = $ht_str . ' in';
		}

		if ( null !== $sq_rate && $sq_rate > 0 ) {
			if ( false !== stripos( $pt, 'with pillow' ) && false === stripos( $pt, 'without' ) ) {
				$grouped[ $slug ]['rates_with_pt'][] = $sq_rate;
			} else {
				$grouped[ $slug ]['rates_without_pt'][] = $sq_rate;
			}
		}

		$vkey = strtolower(
			implode(
				'|',
				array(
					$size_id,
					$bed_type,
					$ht_str ?: $ht_label,
					$pt,
					$firmness,
					$colour,
				)
			)
		);

		$grouped[ $slug ]['variations'][ $vkey ] = array(
			'key'        => $vkey,
			'sku'        => ( '' !== $var_sku && $var_sku !== $grouped[ $slug ]['sku'] ) ? $var_sku : '',
			'size_id'    => $size_id,
			'bed_type'   => $bed_type,
			'dimension'  => $dim_label,
			'length_in'  => (float) $len,
			'width_in'   => (float) $wid,
			'height_in'  => null !== $ht_num ? (float) $ht_num : 0.0,
			'height'     => $ht_label,
			'pillow_top' => $pt,
			'firmness'   => $firmness,
			'colour'     => $colour,
			'price'      => (float) $price,
		);
	}

	if ( empty( $grouped ) ) {
		return array(
			'ok'    => false,
			'error' => 'No valid product rows could be parsed from the spreadsheet.',
		);
	}

	$products         = array();
	$total_variations = 0;

	foreach ( $grouped as $slug => $prod ) {
		$variations = array_values( $prod['variations'] );
		$total_variations += count( $variations );

		// Derive product-level custom rates cleanly.
		$rate_without = ! empty( $prod['rates_without_pt'] ) ? (float) min( $prod['rates_without_pt'] ) : 12.55;
		$rate_with    = ! empty( $prod['rates_with_pt'] ) ? (float) max( $prod['rates_with_pt'] ) : ( ! empty( $prod['rates_without_pt'] ) ? (float) max( $prod['rates_without_pt'] ) : 13.26 );
		if ( $rate_with <= $rate_without && empty( $prod['rates_with_pt'] ) ) {
			$rate_with = 13.26;
		}

		// Inspect which multi-value attributes actually exist on this product.
		$distinct = array(
			'bed_type'   => array(),
			'dimension'  => array(),
			'height'     => array(),
			'pillow_top' => array(),
			'firmness'   => array(),
			'colour'     => array(),
		);
		$min_price = null;

		foreach ( $variations as $v ) {
			foreach ( $distinct as $k => &$bucket ) {
				if ( '' !== (string) $v[ $k ] && ! in_array( $v[ $k ], $bucket, true ) ) {
					$bucket[] = $v[ $k ];
				}
			}
			unset( $bucket );
			if ( null === $min_price || $v['price'] < $min_price ) {
				$min_price = $v['price'];
			}
		}

		$prod['variations']       = $variations;
		$prod['variation_count']  = count( $variations );
		$prod['distinct_options'] = $distinct;
		$prod['rate_without_pt']  = $rate_without;
		$prod['rate_with_pt']     = $rate_with;
		$prod['starting_price']   = $min_price ?? ( goodnite_catalog_parse_number( $prod['starting_price_raw'] ) ?? 0.0 );
		$prod['materials_html']   = goodnite_catalog_format_materials_html( $prod['mattress_material'], $prod['cover_material'] );
		$prod['care_html']        = goodnite_catalog_text_to_html( $prod['care_raw'] );
		$prod['shipping_html']    = goodnite_catalog_text_to_html( $prod['shipping_raw'] );

		if ( ! empty( $prod['placeholders'] ) ) {
			$warnings[] = $prod['name'] . ': fields marked "Needs confirmation" (' . implode( ', ', $prod['placeholders'] ) . ') will preserve existing site copy or use theme defaults.';
		}

		$products[] = $prod;
	}

	return array(
		'ok'       => true,
		'products' => $products,
		'warnings' => $warnings,
		'summary'  => array(
			'product_count'    => count( $products ),
			'variation_count'  => $total_variations,
			'skipped_rows'     => $skipped,
			'warning_count'    => count( $warnings ),
		),
	);
}
