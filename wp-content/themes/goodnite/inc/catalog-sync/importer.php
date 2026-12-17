<?php
/**
 * WordPress + WooCommerce + ACF/SCF catalog importer for Goodnite products.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Save an ACF/SCF field (or fallback meta + field-key reference when ACF is inactive).
 *
 * @param int    $post_id    Product post ID.
 * @param string $field_key  ACF field key (e.g. field_pdp_tagline).
 * @param string $field_name ACF field name (e.g. product_tagline).
 * @param mixed  $value      Field value.
 */
function goodnite_catalog_save_acf_value( int $post_id, string $field_key, string $field_name, mixed $value ): void {
	if ( function_exists( 'update_field' ) ) {
		update_field( $field_key, $value, $post_id );
		return;
	}
	update_post_meta( $post_id, $field_name, $value );
	update_post_meta( $post_id, '_' . $field_name, $field_key );
}

/**
 * Save an ACF/SCF repeater field cleanly while preserving subfields like media IDs.
 *
 * @param int                 $post_id    Product post ID.
 * @param string              $field_key  Repeater field key.
 * @param string              $field_name Repeater field name.
 * @param array<int, array>   $rows       Repeater rows keyed by subfield name.
 * @param array<string,string> $sub_keys  Subfield name => field key map (used if ACF inactive).
 */
function goodnite_catalog_save_acf_repeater( int $post_id, string $field_key, string $field_name, array $rows, array $sub_keys ): void {
	if ( function_exists( 'update_field' ) ) {
		update_field( $field_key, array_values( $rows ), $post_id );
		return;
	}

	$old_count = (int) get_post_meta( $post_id, $field_name, true );
	$new_count = count( $rows );
	update_post_meta( $post_id, $field_name, $new_count );
	update_post_meta( $post_id, '_' . $field_name, $field_key );

	foreach ( array_values( $rows ) as $i => $row ) {
		foreach ( $sub_keys as $sub_name => $sub_key ) {
			$meta_key = "{$field_name}_{$i}_{$sub_name}";
			update_post_meta( $post_id, $meta_key, $row[ $sub_name ] ?? '' );
			update_post_meta( $post_id, '_' . $meta_key, $sub_key );
		}
	}

	for ( $i = $new_count; $i < $old_count; $i++ ) {
		foreach ( array_keys( $sub_keys ) as $sub_name ) {
			$meta_key = "{$field_name}_{$i}_{$sub_name}";
			delete_post_meta( $post_id, $meta_key );
			delete_post_meta( $post_id, '_' . $meta_key );
		}
	}
}

/**
 * Find an existing WooCommerce variable product by slug (`Product ID`), meta `_gn_product_id`, or SKU.
 *
 * @param string $slug Product ID / slug.
 * @param string $sku  Optional parent SKU.
 * @return int Product post ID or 0 if not found.
 */
function goodnite_catalog_find_existing_product( string $slug, string $sku = '' ): int {
	$by_slug = get_posts(
		array(
			'post_type'      => 'product',
			'name'           => $slug,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $by_slug ) ) {
		return (int) $by_slug[0];
	}

	$by_meta = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_gn_product_id',
			'meta_value'     => $slug,
		)
	);
	if ( ! empty( $by_meta ) ) {
		return (int) $by_meta[0];
	}

	if ( '' !== $sku && function_exists( 'wc_get_product_id_by_sku' ) ) {
		$sku_id = (int) wc_get_product_id_by_sku( $sku );
		if ( $sku_id > 0 && 'product' === get_post_type( $sku_id ) ) {
			return $sku_id;
		}
	}

	return 0;
}

/**
 * Resolve or create a WooCommerce product_cat term matching the Goodnite collection.
 *
 * @param array{slug:string,name:string} $collection Normalized collection info.
 * @return int|null Term ID.
 */
function goodnite_catalog_resolve_category_term( array $collection ): ?int {
	$slug = $collection['slug'];
	$name = $collection['name'];

	$candidates = array( $slug, $slug . '-collection', $slug . '-series' );
	foreach ( $candidates as $cand ) {
		$term = get_term_by( 'slug', $cand, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			return (int) $term->term_id;
		}
	}

	$by_name = get_term_by( 'name', $name, 'product_cat' );
	if ( $by_name instanceof WP_Term ) {
		return (int) $by_name->term_id;
	}

	$inserted = wp_insert_term(
		$name,
		'product_cat',
		array( 'slug' => $slug )
	);
	if ( is_wp_error( $inserted ) ) {
		if ( isset( $inserted->error_data['term_exists'] ) ) {
			return (int) $inserted->error_data['term_exists'];
		}
		return null;
	}

	return (int) ( $inserted['term_id'] ?? 0 ) ?: null;
}

/**
 * Infer a clean material filter bucket ('Foam', 'Hybrid', 'Latex', 'Spring') for Collection filtering.
 *
 * @param array $bundle Parsed product bundle.
 * @return string
 */
function goodnite_catalog_infer_material_bucket( array $bundle ): string {
	$haystack = strtolower(
		$bundle['card_technology'] . ' ' . $bundle['mattress_material'] . ' ' . $bundle['description']
	);
	if ( false !== strpos( $haystack, 'hybrid' ) ) {
		return 'Hybrid';
	}
	if ( false !== strpos( $haystack, 'spring' ) || false !== strpos( $haystack, 'coil' ) ) {
		return 'Spring';
	}
	if ( false !== strpos( $haystack, 'latex' ) ) {
		return 'Latex';
	}
	return 'Foam';
}

/**
 * Resolve an attachment ID from either an ID, full URL, or attachment filename.
 *
 * @param string $ref Media reference from optional spreadsheet column.
 * @return int Attachment ID or 0.
 */
function goodnite_catalog_resolve_media_id( string $ref ): int {
	$ref = trim( $ref );
	if ( '' === $ref ) {
		return 0;
	}
	if ( ctype_digit( $ref ) ) {
		return 'attachment' === get_post_type( (int) $ref ) ? (int) $ref : 0;
	}
	if ( 0 === strpos( $ref, 'http://' ) || 0 === strpos( $ref, 'https://' ) ) {
		$id = attachment_url_to_postid( $ref );
		if ( $id > 0 ) {
			return $id;
		}
	}
	$basename = wp_basename( $ref );
	if ( '' !== $basename ) {
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				's'              => pathinfo( $basename, PATHINFO_FILENAME ),
			)
		);
		if ( ! empty( $found ) ) {
			return (int) $found[0];
		}
	}
	return 0;
}

/**
 * Import or update only the parent WooCommerce variable product, attributes, and ACF/SCF fields.
 *
 * @param array<string, mixed> $bundle  Parsed product bundle from schema.php.
 * @param array<string, mixed> $options Import flags: update_existing, coming_soon_status, preserve_media, prune_variations.
 * @return array{ok:bool,action:string,is_new:bool,post_id:int,name:string,attr_keys:array<int,string>,message:string}
 */
function goodnite_catalog_import_parent( array $bundle, array $options = array() ): array {
	if ( ! class_exists( 'WC_Product_Variable' ) || ! class_exists( 'WC_Product_Variation' ) ) {
		return array(
			'ok'        => false,
			'action'    => 'error',
			'is_new'    => false,
			'post_id'   => 0,
			'name'      => (string) ( $bundle['name'] ?? '' ),
			'attr_keys' => array(),
			'message'   => 'WooCommerce must be active to import products.',
		);
	}

	$opts = wp_parse_args(
		$options,
		array(
			'update_existing'    => true,
			'coming_soon_status' => 'draft',
			'preserve_media'     => true,
			'prune_variations'   => true,
		)
	);

	$slug        = (string) $bundle['slug'];
	$existing_id = goodnite_catalog_find_existing_product( $slug, (string) ( $bundle['sku'] ?? '' ) );

	if ( $existing_id > 0 && empty( $opts['update_existing'] ) ) {
		return array(
			'ok'        => true,
			'action'    => 'skipped',
			'is_new'    => false,
			'post_id'   => $existing_id,
			'name'      => (string) $bundle['name'],
			'attr_keys' => array(),
			'message'   => 'Skipped existing product (Update Existing disabled).',
		);
	}

	$is_new     = ( 0 === $existing_id );
	$wc_product = $is_new ? new WC_Product_Variable() : wc_get_product( $existing_id );
	if ( ! $wc_product || ! method_exists( $wc_product, 'set_attributes' ) ) {
		$wc_product = new WC_Product_Variable( $existing_id ?: 0 );
	}

	// Status mapping ("Coming Soon" -> draft by default, "In catalogue" -> publish).
	$status_norm = strtolower( trim( (string) $bundle['status_raw'] ) );
	$is_coming   = ( false !== strpos( $status_norm, 'coming' ) || 'draft' === $status_norm );
	$wp_status   = $is_coming
		? ( 'publish' === $opts['coming_soon_status'] ? 'publish' : 'draft' )
		: 'publish';

	$wc_product->set_name( sanitize_text_field( (string) $bundle['name'] ) );
	$wc_product->set_slug( $slug );
	$wc_product->set_status( $wp_status );
	$wc_product->set_catalog_visibility( 'visible' );
	if ( '' !== trim( (string) $bundle['short_description'] ) ) {
		$wc_product->set_short_description( wp_kses_post( (string) $bundle['short_description'] ) );
	}
	if ( '' !== trim( (string) $bundle['description'] ) ) {
		$wc_product->set_description( wp_kses_post( (string) $bundle['description'] ) );
	}
	if ( '' !== trim( (string) $bundle['sku'] ) ) {
		try {
			$wc_product->set_sku( sanitize_text_field( (string) $bundle['sku'] ) );
		} catch ( WC_Data_Exception $e ) {
			// Ignore duplicate SKU exception safely if already set.
		}
	}

	// Category assignment.
	$cat_id = goodnite_catalog_resolve_category_term( $bundle['collection'] );
	if ( $cat_id ) {
		$wc_product->set_category_ids( array( $cat_id ) );
	}

	// Build WooCommerce Product Attributes.
	$distinct   = $bundle['distinct_options'] ?? array();
	$attributes = array();
	$attr_keys  = array();
	$position   = 0;

	$variation_attr_defs = array(
		'Bed Type'        => $distinct['bed_type'] ?? array(),
		'Dimension'       => $distinct['dimension'] ?? array(),
		'Height'          => $distinct['height'] ?? array(),
		'Pillow Top'      => $distinct['pillow_top'] ?? array(),
		'Firmness Option' => $distinct['firmness'] ?? array(),
		'Colour'          => $distinct['colour'] ?? array(),
	);

	foreach ( $variation_attr_defs as $attr_name => $options_list ) {
		$options_list = array_values( array_filter( array_map( 'strval', (array) $options_list ), static fn( string $v ): bool => '' !== trim( $v ) ) );
		if ( empty( $options_list ) ) {
			continue;
		}
		$slug_key = sanitize_title( $attr_name );
		$attr     = new WC_Product_Attribute();
		$attr->set_id( 0 );
		$attr->set_name( $attr_name );
		$attr->set_options( $options_list );
		$attr->set_position( $position++ );
		$attr->set_visible( true );
		$attr->set_variation( true );
		$attributes[ $slug_key ] = $attr;
		$attr_keys[]             = $slug_key;
	}

	// Add non-variation filter attributes used by Collection page (Comfort, Material, Size).
	$info_attrs = array(
		'Comfort'  => array( (string) $bundle['comfort_label'] ),
		'Material' => array( goodnite_catalog_infer_material_bucket( $bundle ) ),
		'Size'     => $distinct['bed_type'] ?? array(),
	);
	foreach ( $info_attrs as $tax_suffix => $vals ) {
		$vals = array_values( array_filter( $vals, static fn( string $v ): bool => '' !== trim( $v ) ) );
		if ( empty( $vals ) ) {
			continue;
		}
		$taxonomy = 'pa_' . sanitize_title( $tax_suffix );
		$attr     = new WC_Product_Attribute();
		if ( taxonomy_exists( $taxonomy ) ) {
			$term_ids = array();
			foreach ( $vals as $term_name ) {
				$term = get_term_by( 'name', $term_name, $taxonomy );
				if ( ! $term ) {
					$created = wp_insert_term( $term_name, $taxonomy );
					if ( ! is_wp_error( $created ) && ! empty( $created['term_id'] ) ) {
						$term_ids[] = (int) $created['term_id'];
					}
				} else {
					$term_ids[] = (int) $term->term_id;
				}
			}
			$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$attr->set_name( $taxonomy );
			$attr->set_options( $term_ids );
		} else {
			$attr->set_id( 0 );
			$attr->set_name( $tax_suffix );
			$attr->set_options( $vals );
		}
		$attr->set_position( $position++ );
		$attr->set_visible( false );
		$attr->set_variation( false );
		$attributes[ sanitize_title( $attr->get_name() ) ] = $attr;
	}

	$wc_product->set_attributes( $attributes );

	// Optional image references if columns were explicitly provided.
	if ( ! empty( $bundle['featured_image'] ) ) {
		$img_id = goodnite_catalog_resolve_media_id( (string) $bundle['featured_image'] );
		if ( $img_id > 0 ) {
			$wc_product->set_image_id( $img_id );
		}
	}
	if ( ! empty( $bundle['gallery_images'] ) ) {
		$gal_ids = array();
		foreach ( array_map( 'trim', explode( ',', (string) $bundle['gallery_images'] ) ) as $gref ) {
			$gid = goodnite_catalog_resolve_media_id( $gref );
			if ( $gid > 0 ) {
				$gal_ids[] = $gid;
			}
		}
		if ( ! empty( $gal_ids ) ) {
			$wc_product->set_gallery_image_ids( $gal_ids );
		}
	}

	$post_id = $wc_product->save();
	if ( ! $post_id ) {
		return array(
			'ok'        => false,
			'action'    => 'error',
			'is_new'    => $is_new,
			'post_id'   => 0,
			'name'      => (string) $bundle['name'],
			'attr_keys' => array(),
			'message'   => 'WooCommerce failed to save product record.',
		);
	}

	// Ensure Goodnite PDP page template is attached so single product renders PDP.
	update_post_meta( $post_id, '_wp_page_template', 'page-templates/template-product.php' );

	// Store Goodnite round-trip catalog metadata.
	update_post_meta( $post_id, '_gn_product_id', $slug );
	update_post_meta( $post_id, '_gn_catalog_status', sanitize_text_field( (string) $bundle['status_raw'] ) );
	update_post_meta( $post_id, '_gn_collection_label', sanitize_text_field( (string) $bundle['collection_raw'] ) );
	update_post_meta( $post_id, '_gn_page_title', sanitize_text_field( (string) $bundle['page_title'] ) );
	update_post_meta( $post_id, '_gn_breadcrumb', sanitize_text_field( (string) $bundle['breadcrumb'] ) );
	update_post_meta( $post_id, '_gn_available_heights', sanitize_text_field( (string) $bundle['available_heights'] ) );
	update_post_meta( $post_id, '_gn_tax_note', sanitize_text_field( (string) $bundle['tax_note'] ) );
	update_post_meta( $post_id, '_gn_card_line', sanitize_text_field( (string) $bundle['card_line'] ) );
	update_post_meta( $post_id, '_gn_card_technology', sanitize_text_field( (string) $bundle['card_technology'] ) );
	update_post_meta( $post_id, '_gn_recommended_names', sanitize_text_field( (string) $bundle['recommended_raw'] ) );
	update_post_meta( $post_id, '_gn_import_notes', sanitize_textarea_field( (string) $bundle['notes'] ) );

	// ACF / SCF PDP fields.
	if ( '' !== trim( (string) $bundle['tagline'] ) ) {
		goodnite_catalog_save_acf_value( $post_id, 'field_pdp_tagline', 'product_tagline', sanitize_text_field( (string) $bundle['tagline'] ) );
	}
	goodnite_catalog_save_acf_value( $post_id, 'field_pdp_comfort_pos', 'comfort_feel_position', (int) $bundle['comfort_pos'] );
	goodnite_catalog_save_acf_value( $post_id, 'field_pdp_comfort_notes', 'comfort_feel_notes', sanitize_text_field( (string) $bundle['comfort_label'] ) );

	// Preserve existing Feature Pill icons while updating labels/presets.
	$existing_pills = function_exists( 'get_field' ) ? (array) get_field( 'pdp_feature_pills', $post_id ) : array();
	$pill_icon_map  = array();
	foreach ( $existing_pills as $idx => $ep ) {
		if ( ! empty( $ep['pill_label'] ) && ! empty( $ep['pill_icon'] ) ) {
			$icon_id = is_array( $ep['pill_icon'] ) ? (int) ( $ep['pill_icon']['ID'] ?? 0 ) : (int) $ep['pill_icon'];
			if ( $icon_id > 0 ) {
				$pill_icon_map[ strtolower( trim( (string) $ep['pill_label'] ) ) ] = $icon_id;
				$pill_icon_map[ 'slot_' . $idx ]                                  = $icon_id;
			}
		}
	}
	$pill_rows = array();
	foreach ( (array) $bundle['feature_pills'] as $idx => $pill ) {
		$key     = strtolower( trim( (string) $pill['label'] ) );
		$icon_id = ! empty( $opts['preserve_media'] ) ? ( $pill_icon_map[ $key ] ?? ( $pill_icon_map[ 'slot_' . $idx ] ?? '' ) ) : '';
		$pill_rows[] = array(
			'pill_preset' => $pill['preset'],
			'pill_icon'   => $icon_id,
			'pill_label'  => sanitize_text_field( (string) $pill['label'] ),
		);
	}
	if ( ! empty( $pill_rows ) ) {
		goodnite_catalog_save_acf_repeater(
			$post_id,
			'field_pdp_feature_pills',
			'pdp_feature_pills',
			$pill_rows,
			array(
				'pill_preset' => 'field_pdp_pill_preset',
				'pill_icon'   => 'field_pdp_pill_icon',
				'pill_label'  => 'field_pdp_pill_label',
			)
		);
	}

	// Construction layers.
	if ( ! empty( $bundle['construction_image'] ) ) {
		$c_img = goodnite_catalog_resolve_media_id( (string) $bundle['construction_image'] );
		if ( $c_img > 0 ) {
			goodnite_catalog_save_acf_value( $post_id, 'field_pdp_const_img', 'construction_image', $c_img );
		}
	}
	if ( ! empty( $bundle['layers'] ) ) {
		$layer_rows = array();
		foreach ( $bundle['layers'] as $layer ) {
			$layer_rows[] = array(
				'layer_step'        => sanitize_text_field( (string) $layer['step'] ),
				'layer_title'       => sanitize_text_field( (string) $layer['title'] ),
				'layer_description' => sanitize_textarea_field( (string) $layer['description'] ),
			);
		}
		goodnite_catalog_save_acf_repeater(
			$post_id,
			'field_pdp_const_layers',
			'construction_layers',
			$layer_rows,
			array(
				'layer_step'        => 'field_pdp_layer_step',
				'layer_title'       => 'field_pdp_layer_title',
				'layer_description' => 'field_pdp_layer_desc',
			)
		);
	}

	// Technologies repeater (preserve existing video & poster attachments by name or slot).
	$existing_techs = function_exists( 'get_field' ) ? (array) get_field( 'technologies_list', $post_id ) : array();
	$tech_media_map = array();
	foreach ( $existing_techs as $idx => $et ) {
		$vid_id = ! empty( $et['tech_video'] ) ? ( is_array( $et['tech_video'] ) ? (int) ( $et['tech_video']['ID'] ?? 0 ) : $et['tech_video'] ) : '';
		$pos_id = ! empty( $et['tech_poster'] ) ? ( is_array( $et['tech_poster'] ) ? (int) ( $et['tech_poster']['ID'] ?? 0 ) : $et['tech_poster'] ) : '';
		$media  = array(
			'video'  => $vid_id,
			'poster' => $pos_id,
		);
		if ( ! empty( $et['tech_name'] ) ) {
			$tech_media_map[ strtolower( trim( (string) $et['tech_name'] ) ) ] = $media;
		}
		$tech_media_map[ 'slot_' . $idx ] = $media;
	}
	if ( ! empty( $bundle['technologies'] ) ) {
		$tech_rows = array();
		foreach ( $bundle['technologies'] as $idx => $tech ) {
			$tkey  = strtolower( trim( (string) $tech['name'] ) );
			$saved = ! empty( $opts['preserve_media'] ) ? ( $tech_media_map[ $tkey ] ?? ( $tech_media_map[ 'slot_' . $idx ] ?? array() ) ) : array();
			$tech_rows[] = array(
				'tech_name'    => sanitize_text_field( (string) $tech['name'] ),
				'tech_tagline' => sanitize_text_field( (string) $tech['tagline'] ),
				'tech_video'   => $saved['video'] ?? '',
				'tech_poster'  => $saved['poster'] ?? '',
			);
		}
		goodnite_catalog_save_acf_repeater(
			$post_id,
			'field_pdp_tech_list',
			'technologies_list',
			$tech_rows,
			array(
				'tech_name'    => 'field_pdp_tech_name',
				'tech_tagline' => 'field_pdp_tech_tagline',
				'tech_video'   => 'field_pdp_tech_video',
				'tech_poster'  => 'field_pdp_tech_poster',
			)
		);
	}

	// Specifications, Care, Shipping (skip overwriting if placeholder "Needs confirmation").
	if ( '' !== trim( (string) $bundle['materials_html'] ) ) {
		goodnite_catalog_save_acf_value( $post_id, 'field_pdp_spec_mat', 'spec_materials', wp_kses_post( (string) $bundle['materials_html'] ) );
	}
	if ( '' !== trim( (string) $bundle['care_html'] ) ) {
		goodnite_catalog_save_acf_value( $post_id, 'field_pdp_care', 'care_instructions', wp_kses_post( (string) $bundle['care_html'] ) );
	}
	if ( '' !== trim( (string) $bundle['shipping_html'] ) ) {
		goodnite_catalog_save_acf_value( $post_id, 'field_pdp_shipping', 'shipping_return_policy', wp_kses_post( (string) $bundle['shipping_html'] ) );
	}

	// Custom rates.
	goodnite_catalog_save_acf_value( $post_id, 'field_pdp_rate_wopt', 'rate_without_pt', (float) $bundle['rate_without_pt'] );
	goodnite_catalog_save_acf_value( $post_id, 'field_pdp_rate_wpt', 'rate_with_pt', (float) $bundle['rate_with_pt'] );

	// FAQs.
	if ( ! empty( $bundle['faqs'] ) ) {
		$faq_rows = array();
		foreach ( $bundle['faqs'] as $faq ) {
			$faq_rows[] = array(
				'faq_question' => sanitize_text_field( (string) $faq['question'] ),
				'faq_answer'   => sanitize_textarea_field( (string) $faq['answer'] ),
			);
		}
		goodnite_catalog_save_acf_repeater(
			$post_id,
			'field_pdp_faqs',
			'product_faqs',
			$faq_rows,
			array(
				'faq_question' => 'field_pdp_faq_q',
				'faq_answer'   => 'field_pdp_faq_a',
			)
		);
	}

	return array(
		'ok'        => true,
		'action'    => $is_new ? 'created' : 'updated',
		'is_new'    => $is_new,
		'post_id'   => $post_id,
		'name'      => (string) $bundle['name'],
		'attr_keys' => $attr_keys,
		'message'   => sprintf( 'Saved parent "%s".', $bundle['name'] ),
	);
}

/**
 * Build an existing variation key -> post ID map for a variable product.
 *
 * @param int $post_id Parent product post ID.
 * @return array<string, int>
 */
function goodnite_catalog_existing_variations_map( int $post_id ): array {
	global $wpdb;

	$existing_by_key = array();
	$rows            = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT p.ID, pm.meta_value AS vkey
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_gn_variation_key')
			 WHERE p.post_parent = %d AND p.post_type = 'product_variation'",
			$post_id
		)
	);

	foreach ( (array) $rows as $row ) {
		$vid  = (int) $row->ID;
		$vkey = trim( (string) ( $row->vkey ?? '' ) );
		if ( '' !== $vkey ) {
			$existing_by_key[ $vkey ] = $vid;
		} else {
			$v_obj = wc_get_product( $vid );
			if ( $v_obj instanceof WC_Product_Variation ) {
				$va           = $v_obj->get_attributes();
				$fallback_key = strtolower(
					implode(
						'|',
						array(
							(string) get_post_meta( $vid, '_gn_size_id', true ),
							(string) ( $va['bed-type'] ?? '' ),
							(string) ( $va['height'] ?? '' ),
							(string) ( $va['pillow-top'] ?? 'Without Pillow Top' ),
							(string) ( $va['firmness-option'] ?? '' ),
							(string) ( $va['colour'] ?? '' ),
						)
					)
				);
				$existing_by_key[ $fallback_key ] = $vid;
			}
		}
	}

	return $existing_by_key;
}

/**
 * Upsert a slice (batch) of WooCommerce variations for a parent variable product.
 *
 * Keeping batches small (e.g. 20 variations per HTTP request) prevents PHP/LiteSpeed timeouts on shared cPanel hosts.
 *
 * @param int                  $post_id   Parent product ID.
 * @param array<string, mixed> $bundle    Parsed product bundle.
 * @param int                  $offset    Zero-based variation start offset.
 * @param int                  $limit     Maximum variations to save (-1 for all).
 * @param array<int, string>   $attr_keys Variation attribute keys present on parent.
 * @return array{ok:bool,saved:int,seen_ids:array<int,int>,next_offset:int,total:int}
 */
function goodnite_catalog_import_variations_batch( int $post_id, array $bundle, int $offset = 0, int $limit = 20, array $attr_keys = array() ): array {
	if ( function_exists( 'wc_set_time_limit' ) ) {
		wc_set_time_limit( 0 );
	} elseif ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 );
	}

	$all_vars = array_values( (array) ( $bundle['variations'] ?? array() ) );
	$total    = count( $all_vars );
	$slice    = ( $limit > 0 ) ? array_slice( $all_vars, $offset, $limit, true ) : $all_vars;

	if ( empty( $attr_keys ) ) {
		$wc_parent = wc_get_product( $post_id );
		if ( $wc_parent instanceof WC_Product ) {
			foreach ( $wc_parent->get_attributes() as $k => $attr ) {
				if ( is_object( $attr ) && method_exists( $attr, 'get_variation' ) && $attr->get_variation() ) {
					$attr_keys[] = (string) $k;
				}
			}
		}
	}
	$attr_lookup     = array_flip( $attr_keys );
	$existing_by_key = goodnite_catalog_existing_variations_map( $post_id );
	$dim_unit        = get_option( 'woocommerce_dimension_unit', 'cm' );
	$unit_mult       = ( 'in' === $dim_unit ) ? 1.0 : 2.54;
	$seen_ids        = array();
	$saved_vars      = 0;

	if ( function_exists( 'wp_defer_term_counting' ) ) {
		wp_defer_term_counting( true );
	}

	foreach ( $slice as $menu_order => $v ) {
		$vkey      = (string) $v['key'];
		$var_id    = $existing_by_key[ $vkey ] ?? 0;
		$variation = $var_id > 0 ? wc_get_product( $var_id ) : new WC_Product_Variation();
		if ( ! $variation instanceof WC_Product_Variation ) {
			$variation = new WC_Product_Variation();
		}

		$var_attrs = array();
		if ( isset( $attr_lookup['bed-type'] ) ) {
			$var_attrs['bed-type'] = (string) $v['bed_type'];
		}
		if ( isset( $attr_lookup['dimension'] ) ) {
			$var_attrs['dimension'] = (string) $v['dimension'];
		}
		if ( isset( $attr_lookup['height'] ) ) {
			$var_attrs['height'] = (string) $v['height'];
		}
		if ( isset( $attr_lookup['pillow-top'] ) ) {
			$var_attrs['pillow-top'] = (string) $v['pillow_top'];
		}
		if ( isset( $attr_lookup['firmness-option'] ) ) {
			$var_attrs['firmness-option'] = (string) $v['firmness'];
		}
		if ( isset( $attr_lookup['colour'] ) ) {
			$var_attrs['colour'] = (string) $v['colour'];
		}

		$variation->set_parent_id( $post_id );
		$variation->set_status( 'publish' );
		$variation->set_menu_order( (int) $menu_order );
		$variation->set_attributes( $var_attrs );
		$variation->set_regular_price( (string) $v['price'] );
		$variation->set_price( (string) $v['price'] );
		$variation->set_stock_status( 'instock' );

		if ( $v['length_in'] > 0 ) {
			$variation->set_length( (string) round( $v['length_in'] * $unit_mult, 2 ) );
		}
		if ( $v['width_in'] > 0 ) {
			$variation->set_width( (string) round( $v['width_in'] * $unit_mult, 2 ) );
		}
		if ( $v['height_in'] > 0 ) {
			$variation->set_height( (string) round( $v['height_in'] * $unit_mult, 2 ) );
		}
		if ( '' !== trim( (string) $v['sku'] ) ) {
			try {
				$variation->set_sku( sanitize_text_field( (string) $v['sku'] ) );
			} catch ( WC_Data_Exception $e ) {
				// Avoid fatal error if duplicate SKU exists elsewhere.
			}
		}

		$saved_id = $variation->save();
		if ( $saved_id > 0 ) {
			$seen_ids[] = $saved_id;
			++$saved_vars;
			update_post_meta( $saved_id, '_gn_variation_key', $vkey );
			update_post_meta( $saved_id, '_gn_size_id', (string) $v['size_id'] );
			update_post_meta( $saved_id, '_gn_length_in', (string) $v['length_in'] );
			update_post_meta( $saved_id, '_gn_width_in', (string) $v['width_in'] );
			update_post_meta( $saved_id, '_gn_height_in', (string) $v['height_in'] );
		}
	}

	if ( function_exists( 'wp_defer_term_counting' ) ) {
		wp_defer_term_counting( false );
	}

	$next_offset = $limit > 0 ? min( $total, $offset + $limit ) : $total;

	return array(
		'ok'          => true,
		'saved'       => $saved_vars,
		'seen_ids'    => $seen_ids,
		'next_offset' => $next_offset,
		'total'       => $total,
	);
}

/**
 * Prune stale variations and sync variable product cache after all variation batches complete.
 *
 * @param int                  $post_id    Parent product post ID.
 * @param array<string, mixed> $bundle     Product bundle.
 * @param array<int, int>      $seen_ids   Variation IDs saved during this import.
 * @param bool                 $is_new     Whether parent was newly created.
 * @param int                  $total_saved Total variations saved.
 * @param array<string, mixed> $options    Import options.
 * @return array{ok:bool,action:string,post_id:int,name:string,variations_saved:int,variations_pruned:int,message:string}
 */
function goodnite_catalog_sync_imported_product( int $post_id, array $bundle, array $seen_ids, bool $is_new, int $total_saved, array $options = array() ): array {
	global $wpdb;

	$opts   = wp_parse_args( $options, array( 'prune_variations' => true ) );
	$pruned = 0;

	if ( ! empty( $opts['prune_variations'] ) ) {
		$existing_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_parent = %d AND post_type = 'product_variation'",
				$post_id
			)
		);
		$seen_lookup = array_flip( array_map( 'intval', $seen_ids ) );
		foreach ( (array) $existing_ids as $old_vid ) {
			if ( ! isset( $seen_lookup[ (int) $old_vid ] ) ) {
				$old_obj = wc_get_product( (int) $old_vid );
				if ( $old_obj ) {
					$old_obj->delete( true );
					++$pruned;
				}
			}
		}
	}

	WC_Product_Variable::sync( $post_id );
	wc_delete_product_transients( $post_id );

	return array(
		'ok'                => true,
		'action'            => $is_new ? 'created' : 'updated',
		'post_id'           => $post_id,
		'name'              => (string) $bundle['name'],
		'variations_saved'  => $total_saved,
		'variations_pruned' => $pruned,
		'message'           => sprintf(
			'%s "%s" (%d variations%s).',
			$is_new ? 'Created' : 'Updated',
			$bundle['name'],
			$total_saved,
			$pruned > 0 ? ", removed {$pruned} old" : ''
		),
	);
}

/**
 * Import one full product bundle synchronously (convenience wrapper).
 *
 * @param array<string, mixed> $bundle  Parsed product bundle from schema.php.
 * @param array<string, mixed> $options Import flags.
 * @return array{ok:bool,action:string,post_id:int,name:string,variations_saved:int,variations_pruned:int,message:string}
 */
function goodnite_catalog_import_product( array $bundle, array $options = array() ): array {
	$parent = goodnite_catalog_import_parent( $bundle, $options );
	if ( empty( $parent['ok'] ) || 'skipped' === $parent['action'] ) {
		return array(
			'ok'                => (bool) ( $parent['ok'] ?? false ),
			'action'            => (string) ( $parent['action'] ?? 'error' ),
			'post_id'           => (int) ( $parent['post_id'] ?? 0 ),
			'name'              => (string) ( $parent['name'] ?? '' ),
			'variations_saved'  => 0,
			'variations_pruned' => 0,
			'message'           => (string) ( $parent['message'] ?? '' ),
		);
	}

	$batch = goodnite_catalog_import_variations_batch(
		(int) $parent['post_id'],
		$bundle,
		0,
		-1,
		(array) ( $parent['attr_keys'] ?? array() )
	);

	return goodnite_catalog_sync_imported_product(
		(int) $parent['post_id'],
		$bundle,
		(array) ( $batch['seen_ids'] ?? array() ),
		! empty( $parent['is_new'] ),
		(int) ( $batch['saved'] ?? 0 ),
		$options
	);
}

/**
 * Second pass: link Recommended Products relationship field once all products exist.
 *
 * @param array<int, int> $post_ids Imported product IDs.
 * @return int Number of products whose recommendations were linked.
 */
function goodnite_catalog_resolve_recommendations( array $post_ids ): int {
	$linked = 0;
	foreach ( $post_ids as $pid ) {
		$raw = trim( (string) get_post_meta( (int) $pid, '_gn_recommended_names', true ) );
		if ( '' === $raw || goodnite_catalog_is_placeholder( $raw ) ) {
			continue;
		}
		$tokens  = array_filter( array_map( 'trim', preg_split( '/[,;|]+/', $raw ) ?: array() ) );
		$rec_ids = array();
		foreach ( $tokens as $tok ) {
			$target_id = goodnite_catalog_find_existing_product( goodnite_catalog_slugify( $tok ) );
			if ( ! $target_id ) {
				$by_title = get_posts(
					array(
						'post_type'      => 'product',
						'title'          => $tok,
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				if ( ! empty( $by_title ) ) {
					$target_id = (int) $by_title[0];
				}
			}
			if ( $target_id > 0 && $target_id !== (int) $pid && ! in_array( $target_id, $rec_ids, true ) ) {
				$rec_ids[] = $target_id;
			}
		}
		if ( ! empty( $rec_ids ) ) {
			goodnite_catalog_save_acf_value( (int) $pid, 'field_pdp_rec_prods', 'recommended_products', $rec_ids );
			++$linked;
		}
	}
	return $linked;
}
