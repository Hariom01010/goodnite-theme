<?php
/**
 * WooCommerce + ACF/SCF catalog exporter to Goodnite Client Spreadsheet format (.xlsx / .csv).
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extract an ACF field with fallback to raw post meta.
 *
 * @param int    $post_id    Post ID.
 * @param string $field_name ACF field name.
 * @return mixed
 */
function goodnite_catalog_get_acf( int $post_id, string $field_name ): mixed {
	if ( function_exists( 'get_field' ) ) {
		return get_field( $field_name, $post_id );
	}
	return get_post_meta( $post_id, $field_name, true );
}

/**
 * Format a numeric dimension cleanly (e.g. 72.0 -> "72", 72.5 -> "72.5").
 *
 * @param float $val Numeric value.
 * @return string
 */
function goodnite_catalog_fmt_dim( float $val ): string {
	if ( $val <= 0 ) {
		return '';
	}
	return ( floor( $val ) === $val ) ? (string) (int) $val : (string) round( $val, 2 );
}

/**
 * Export WooCommerce products into 2D rows matching the 79-column "Product Data" format.
 *
 * @param array{collection?:string,status?:string} $filters Optional filters.
 * @return array<int, array<int, string>> Rows including header row at index 0.
 */
function goodnite_catalog_export_rows( array $filters = array() ): array {
	$headers = goodnite_catalog_columns();
	$rows    = array( $headers );

	if ( ! function_exists( 'wc_get_products' ) ) {
		return $rows;
	}

	$status_filter = $filters['status'] ?? 'any';
	$wc_statuses   = ( 'any' === $status_filter )
		? array( 'publish', 'draft', 'pending', 'private' )
		: array( sanitize_key( (string) $status_filter ) );

	$args = array(
		'status'  => $wc_statuses,
		'limit'   => -1,
		'orderby' => 'menu_order title',
		'order'   => 'ASC',
	);

	$col_filter = trim( (string) ( $filters['collection'] ?? '' ) );
	if ( '' !== $col_filter && 'all' !== $col_filter ) {
		$args['category'] = array( sanitize_title( $col_filter ) );
	}

	$wc_products = wc_get_products( $args );
	$dim_unit    = get_option( 'woocommerce_dimension_unit', 'cm' );

	foreach ( (array) $wc_products as $wc_product ) {
		if ( ! $wc_product instanceof WC_Product || $wc_product->is_type( 'variation' ) ) {
			continue;
		}

		$post_id = $wc_product->get_id();
		$slug    = (string) ( get_post_meta( $post_id, '_gn_product_id', true ) ?: $wc_product->get_slug() );
		$name    = $wc_product->get_name();
		$sku     = $wc_product->get_sku();

		// Collection label.
		$col_label = (string) get_post_meta( $post_id, '_gn_collection_label', true );
		if ( '' === $col_label ) {
			$terms     = get_the_terms( $post_id, 'product_cat' );
			$col_label = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
		}

		// Status label.
		$raw_status = (string) get_post_meta( $post_id, '_gn_catalog_status', true );
		if ( '' === $raw_status ) {
			$raw_status = ( 'publish' === $wc_product->get_status() ) ? 'In catalogue' : 'Coming Soon';
		}

		$page_title = (string) ( get_post_meta( $post_id, '_gn_page_title', true ) ?: ( $name . ' Mattress | Goodnite India' ) );
		$breadcrumb = (string) ( get_post_meta( $post_id, '_gn_breadcrumb', true ) ?: ( 'Home / Mattresses / ' . ( $col_label ?: 'Collection' ) . ' / ' . $name ) );

		// Feature pills (4 columns).
		$pills     = (array) goodnite_catalog_get_acf( $post_id, 'pdp_feature_pills' );
		$pill_vals = array( '', '', '', '' );
		for ( $i = 0; $i < 4; $i++ ) {
			if ( ! empty( $pills[ $i ]['pill_label'] ) ) {
				$pill_vals[ $i ] = (string) $pills[ $i ]['pill_label'];
			}
		}

		// Comfort feel.
		$comfort_notes = trim( (string) goodnite_catalog_get_acf( $post_id, 'comfort_feel_notes' ) );
		$comfort_pos   = goodnite_catalog_get_acf( $post_id, 'comfort_feel_position' );
		$comfort_feel  = '' !== $comfort_notes
			? $comfort_notes
			: goodnite_catalog_comfort_label( is_numeric( $comfort_pos ) ? (int) $comfort_pos : 2 );

		// Spec materials & cover.
		$spec_mat  = (string) goodnite_catalog_get_acf( $post_id, 'spec_materials' );
		$materials = goodnite_catalog_extract_materials_text( $spec_mat );
		$care      = goodnite_catalog_html_to_lines( (string) goodnite_catalog_get_acf( $post_id, 'care_instructions' ) );
		$shipping  = goodnite_catalog_html_to_lines( (string) goodnite_catalog_get_acf( $post_id, 'shipping_return_policy' ) );

		// Construction layers (10 pairs).
		$layers      = (array) goodnite_catalog_get_acf( $post_id, 'construction_layers' );
		$layer_cells = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$layer_cells[] = (string) ( $layers[ $i ]['layer_title'] ?? '' );
			$layer_cells[] = (string) ( $layers[ $i ]['layer_description'] ?? '' );
		}

		// Tech cards (6 pairs).
		$techs      = (array) goodnite_catalog_get_acf( $post_id, 'technologies_list' );
		$tech_cells = array();
		for ( $i = 0; $i < 6; $i++ ) {
			$tech_cells[] = (string) ( $techs[ $i ]['tech_name'] ?? '' );
			$tech_cells[] = (string) ( $techs[ $i ]['tech_tagline'] ?? '' );
		}

		// Recommended products.
		$recs      = goodnite_catalog_get_acf( $post_id, 'recommended_products' );
		$rec_names = array();
		if ( is_array( $recs ) ) {
			foreach ( $recs as $rec ) {
				$rid = is_object( $rec ) ? (int) $rec->ID : (int) $rec;
				if ( $rid > 0 ) {
					$rec_names[] = get_the_title( $rid );
				}
			}
		}
		$rec_text = ! empty( $rec_names ) ? implode( ', ', $rec_names ) : (string) get_post_meta( $post_id, '_gn_recommended_names', true );

		// FAQs (5 pairs).
		$faqs      = (array) goodnite_catalog_get_acf( $post_id, 'product_faqs' );
		$faq_cells = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$faq_cells[] = (string) ( $faqs[ $i ]['faq_question'] ?? '' );
			$faq_cells[] = (string) ( $faqs[ $i ]['faq_answer'] ?? '' );
		}

		$rate_wo = (float) ( goodnite_catalog_get_acf( $post_id, 'rate_without_pt' ) ?: 12.55 );
		$rate_w  = (float) ( goodnite_catalog_get_acf( $post_id, 'rate_with_pt' ) ?: 13.26 );

		$avail_heights = (string) get_post_meta( $post_id, '_gn_available_heights', true );
		$tax_note      = (string) get_post_meta( $post_id, '_gn_tax_note', true );
		$card_line     = (string) get_post_meta( $post_id, '_gn_card_line', true );
		$card_tech     = (string) get_post_meta( $post_id, '_gn_card_technology', true );
		$tagline       = (string) goodnite_catalog_get_acf( $post_id, 'product_tagline' );
		$short_desc    = wp_strip_all_tags( $wc_product->get_short_description() );
		$full_desc     = wp_strip_all_tags( $wc_product->get_description() );
		$notes         = (string) get_post_meta( $post_id, '_gn_import_notes', true );

		// Collect variation rows (or single base row for simple/unpopulated variable product).
		$var_entries = array();
		if ( $wc_product->is_type( 'variable' ) ) {
			$child_ids = $wc_product->get_children();
			$min_price = null;
			$h_labels  = array();
			foreach ( $child_ids as $cid ) {
				$v = wc_get_product( (int) $cid );
				if ( ! $v instanceof WC_Product_Variation ) {
					continue;
				}
				$attrs     = $v->get_attributes();
				$bed_type  = (string) ( $attrs['bed-type'] ?? '' );
				$dimension = (string) ( $attrs['dimension'] ?? '' );
				$height_lb = (string) ( $attrs['height'] ?? '' );
				$pt        = (string) ( $attrs['pillow-top'] ?? 'Without Pillow Top' );
				$firmness  = (string) ( $attrs['firmness-option'] ?? '' );
				$colour    = (string) ( $attrs['colour'] ?? '' );

				$len_in = (float) get_post_meta( (int) $cid, '_gn_length_in', true );
				$wid_in = (float) get_post_meta( (int) $cid, '_gn_width_in', true );
				$ht_in  = (float) get_post_meta( (int) $cid, '_gn_height_in', true );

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
				if ( $ht_in <= 0 && preg_match( '/(\d+(?:\.\d+)?)/', $height_lb, $hm ) ) {
					$ht_in = (float) $hm[1];
				}

				$len_s   = goodnite_catalog_fmt_dim( $len_in );
				$wid_s   = goodnite_catalog_fmt_dim( $wid_in );
				$ht_s    = goodnite_catalog_fmt_dim( $ht_in );
				$size_id = (string) ( get_post_meta( (int) $cid, '_gn_size_id', true ) ?: ( ( '' !== $len_s && '' !== $wid_s ) ? ( $len_s . 'x' . $wid_s ) : '' ) );
				$price_s = (string) ( $v->get_regular_price() ?: $v->get_price() );
				$p_num   = goodnite_catalog_parse_number( $price_s );

				if ( null !== $p_num && ( null === $min_price || $p_num < $min_price ) ) {
					$min_price = $p_num;
				}
				if ( '' !== $height_lb && ! in_array( $height_lb, $h_labels, true ) ) {
					$h_labels[] = $height_lb;
				}

				$is_pt   = ( false !== stripos( $pt, 'with pillow' ) && false === stripos( $pt, 'without' ) );
				$sq_rate = (string) ( $is_pt ? $rate_w : $rate_wo );

				$var_entries[] = array(
					'sku'        => $v->get_sku() ?: $sku,
					'firmness'   => $firmness,
					'colour'     => $colour,
					'size_id'    => $size_id,
					'bed_type'   => $bed_type,
					'length'     => $len_s,
					'width'      => $wid_s,
					'height_in'  => $ht_s,
					'height'     => $height_lb,
					'pillow_top' => $pt,
					'price'      => $price_s,
					'sq_rate'    => $sq_rate,
				);
			}
			$starting_price = null !== $min_price ? (string) $min_price : '';
			if ( '' === $avail_heights && ! empty( $h_labels ) ) {
				$avail_heights = implode( '; ', $h_labels );
			}
		} else {
			$starting_price = (string) ( $wc_product->get_regular_price() ?: $wc_product->get_price() );
			$var_entries[]  = array(
				'sku'        => $sku,
				'firmness'   => '',
				'colour'     => '',
				'size_id'    => '',
				'bed_type'   => '',
				'length'     => '',
				'width'      => '',
				'height_in'  => '',
				'height'     => '',
				'pillow_top' => 'Without Pillow Top',
				'price'      => $starting_price,
				'sq_rate'    => (string) $rate_wo,
			);
		}

		foreach ( $var_entries as $ve ) {
			$row = array_merge(
				array(
					$name,
					$slug,
					(string) $ve['sku'],
					$col_label,
					$raw_status,
					$page_title,
					$breadcrumb,
					$pill_vals[0],
					$pill_vals[1],
					$pill_vals[2],
					$pill_vals[3],
					$comfort_feel,
					(string) $ve['firmness'],
					(string) $ve['colour'],
					(string) $ve['size_id'],
					(string) $ve['bed_type'],
					(string) $ve['length'],
					(string) $ve['width'],
					(string) $ve['height_in'],
					(string) $ve['height'],
					(string) $ve['pillow_top'],
					$avail_heights,
					(string) $ve['price'],
					(string) $starting_price,
					$tax_note,
					(string) $ve['sq_rate'],
					$materials['mattress_material'],
					$materials['cover_material'],
					$care,
					$shipping,
				),
				$layer_cells,
				$tech_cells,
				array(
					$card_line,
					$card_tech,
					$rec_text,
					$tagline,
					$short_desc,
					$full_desc,
				),
				$faq_cells,
				array( $notes )
			);

			$rows[] = $row;
		}
	}

	return $rows;
}

/**
 * Build starter template workbook sheets (Product Data example + Column Field Guide).
 *
 * @return array<int, array<string, mixed>>
 */
function goodnite_catalog_template_sheets(): array {
	$headers = goodnite_catalog_columns();

	$base_row = array_fill( 0, count( $headers ), '' );
	$idx      = array_flip( $headers );

	$sample_1                                          = $base_row;
	$sample_1[ $idx['Product Name'] ]                  = 'Sample Mattress';
	$sample_1[ $idx['Product ID'] ]                    = 'sample-mattress';
	$sample_1[ $idx['Product SKU'] ]                   = 'GN-SAMPLE-72x36-6';
	$sample_1[ $idx['Collection'] ]                    = 'Dreamer Series';
	$sample_1[ $idx['Status'] ]                        = 'In catalogue';
	$sample_1[ $idx['Page Title'] ]                    = 'Sample Mattress | Goodnite India';
	$sample_1[ $idx['Breadcrumb'] ]                    = 'Home / Mattresses / Dreamer Collection / Sample Mattress';
	$sample_1[ $idx['Feature Pill 1'] ]                = 'Core Support';
	$sample_1[ $idx['Feature Pill 2'] ]                = 'Natural Freshness';
	$sample_1[ $idx['Feature Pill 3'] ]                = 'Quilted Finish';
	$sample_1[ $idx['Feature Pill 4'] ]                = 'Responsive Comfort';
	$sample_1[ $idx['Comfort Feel'] ]                  = 'Medium';
	$sample_1[ $idx['Firmness Option'] ]               = '';
	$sample_1[ $idx['Colour'] ]                        = 'Charcoal & Grey';
	$sample_1[ $idx['Size ID'] ]                       = '72x36';
	$sample_1[ $idx['Bed Type'] ]                      = 'Single';
	$sample_1[ $idx['Length (in)'] ]                   = '72';
	$sample_1[ $idx['Width (in)'] ]                    = '36';
	$sample_1[ $idx['Height (in)'] ]                   = '6';
	$sample_1[ $idx['Height'] ]                        = '6 in (15 cm)';
	$sample_1[ $idx['Pillow Top'] ]                    = 'Without Pillow Top';
	$sample_1[ $idx['Available Heights'] ]             = '6 in (15 cm); 8 in (20 cm)';
	$sample_1[ $idx['Price (INR)'] ]                   = '15990';
	$sample_1[ $idx['Starting Price (INR)'] ]          = '15990';
	$sample_1[ $idx['Tax Note'] ]                      = 'Inclusive all taxes';
	$sample_1[ $idx['Custom Size Rate per sq. inch (INR)'] ] = '12.55';
	$sample_1[ $idx['Mattress Material'] ]             = "CloudFlex HR Soft Foam\nSupportCore HR Foam";
	$sample_1[ $idx['Cover Material'] ]                = 'Bamboo Charcoal Knitted Fabric';
	$sample_1[ $idx['Care Instructions'] ]             = "Use a mattress protector.\nDo not fold or bend.";
	$sample_1[ $idx['Shipping and Return Policy'] ]    = 'Made-to-order mattresses are dispatched after quality checks.';
	$sample_1[ $idx['Layer 1 Title'] ]                 = 'Bamboo Charcoal Fabric';
	$sample_1[ $idx['Layer 1 Description'] ]           = 'Breathable knitted sleep surface for lasting freshness.';
	$sample_1[ $idx['Layer 2 Title'] ]                 = 'SupportCore HR Foam';
	$sample_1[ $idx['Layer 2 Description'] ]           = 'Dependable orthopedic foundation for spinal alignment.';
	$sample_1[ $idx['Tech Card 1 Title'] ]             = 'Bamboo Charcoal';
	$sample_1[ $idx['Tech Card 1 Text'] ]              = 'Natural freshness, woven into comfort.';
	$sample_1[ $idx['Product Card Line'] ]             = 'Thoughtfully engineered comfort.';
	$sample_1[ $idx['Product Card Technology'] ]       = 'SupportCore Foam';
	$sample_1[ $idx['Recommended Products'] ]          = 'Kayler, Dream Maker';
	$sample_1[ $idx['Tagline (not on page)'] ]         = 'BALANCED COMFORT FOR EVERY NIGHT';
	$sample_1[ $idx['Short Description (not on page)'] ] = 'A breathable mattress crafted for everyday support.';
	$sample_1[ $idx['Description (not on page)'] ]     = 'Full overview description used in WooCommerce product catalog.';
	$sample_1[ $idx['FAQ 1 Question'] ]                = 'Can I order a custom size?';
	$sample_1[ $idx['FAQ 1 Answer'] ]                  = 'Yes, enter your custom dimensions in the Custom Size calculator on the product page.';

	$sample_2                              = $sample_1;
	$sample_2[ $idx['Product SKU'] ]       = 'GN-SAMPLE-78x60-8';
	$sample_2[ $idx['Size ID'] ]           = '78x60';
	$sample_2[ $idx['Bed Type'] ]          = 'Queen';
	$sample_2[ $idx['Length (in)'] ]       = '78';
	$sample_2[ $idx['Width (in)'] ]        = '60';
	$sample_2[ $idx['Height (in)'] ]       = '8';
	$sample_2[ $idx['Height'] ]            = '8 in (20 cm)';
	$sample_2[ $idx['Pillow Top'] ]        = 'With Pillow Top';
	$sample_2[ $idx['Price (INR)'] ]       = '29490';
	$sample_2[ $idx['Custom Size Rate per sq. inch (INR)'] ] = '13.26';

	$guide_rows = array(
		array( 'Column Name', 'Required?', 'What To Enter', 'Example' ),
		array( 'Product Name', 'Yes', 'Display name of the mattress on the website.', 'Kayler' ),
		array( 'Product ID', 'Recommended', 'Unique URL slug in lowercase with hyphens (never rename once live).', 'kayler' ),
		array( 'Product SKU', 'Optional', 'Unique SKU per variation row (leave blank if not assigned yet).', 'GN-KAY-72x30-5' ),
		array( 'Collection', 'Yes', 'Series / Collection category name.', 'Dreamer Series' ),
		array( 'Status', 'Yes', '"In catalogue" (published live) or "Coming Soon" (saved as Draft).', 'In catalogue' ),
		array( 'Comfort Feel', 'Yes', 'One of: Extra Firm, Firm, Medium, Plush, Extra Plush.', 'Medium' ),
		array( 'Firmness Option', 'Optional', 'Only needed if mattress offers Dual/Multiple Firmness choices.', 'Firm' ),
		array( 'Colour', 'Optional', 'Only needed if customer can choose a fabric colour.', 'Charcoal & Grey' ),
		array( 'Bed Type', 'Yes', 'Standard bed size group.', 'Queen' ),
		array( 'Length (in)', 'Yes', 'Mattress length in inches (numbers only).', '78' ),
		array( 'Width (in)', 'Yes', 'Mattress width in inches (numbers only).', '60' ),
		array( 'Height (in)', 'Yes', 'Thickness in inches (numbers only).', '6' ),
		array( 'Height', 'Recommended', 'Customer-facing thickness label.', '6 in (15 cm)' ),
		array( 'Pillow Top', 'Yes', '"Without Pillow Top" or "With Pillow Top".', 'Without Pillow Top' ),
		array( 'Price (INR)', 'Yes', 'Final variation price in INR (numbers only, no rupee symbol needed).', '24990' ),
		array( 'Custom Size Rate per sq. inch (INR)', 'Recommended', 'Per-sq-inch estimate rate for custom size calculator.', '12.55' ),
		array( 'Layer 1..10 Title / Description', 'Optional', 'Layers inside the mattress construction diagram.', 'CloudFlex HR Soft Foam' ),
		array( 'Tech Card 1..6 Title / Text', 'Optional', 'Technology highlight cards shown on PDP.', 'Bamboo Charcoal' ),
		array( 'FAQ 1..5 Question / Answer', 'Optional', 'Frequently Asked Questions shown at bottom of PDP.', 'Can I order a custom size?' ),
		array( 'Notes on Images & Videos', 'Info', 'Product photos and technology videos are managed inside WordPress Media Library and are safely preserved when you re-import price/content sheets.', '' ),
	);

	return array(
		array(
			'name'         => 'Product Data',
			'rows'         => array( $headers, $sample_1, $sample_2 ),
			'numeric_cols' => goodnite_catalog_numeric_column_indices(),
		),
		array(
			'name'         => 'Field Guide',
			'rows'         => $guide_rows,
			'numeric_cols' => array(),
		),
	);
}
