<?php
/**
 * Script and style enqueuing.
 * Modular, clean, production-level architecture.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue styles and scripts for front-end.
 */
function goodnite_enqueue_assets(): void {
	$css_file = get_template_directory() . '/assets/css/theme.css';
	$js_file  = get_template_directory() . '/assets/js/theme.js';
	$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : '1.2.0';
	$js_ver   = file_exists( $js_file ) ? (string) filemtime( $js_file ) : '1.2.0';

	// 1. Primary theme stylesheet (Globals, Reset, Header, Navigation, Footer).
	wp_enqueue_style(
		'goodnite-theme',
		get_template_directory_uri() . '/assets/css/theme.css',
		array(),
		$css_ver
	);

	// Primary modular JavaScript.
	wp_enqueue_script(
		'goodnite-theme',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		$js_ver,
		true
	);
	wp_script_add_data( 'goodnite-theme', 'strategy', 'defer' );

	$is_hospitality = function_exists( 'goodnite_is_hospitality_page' ) && goodnite_is_hospitality_page();
	$is_our_story   = function_exists( 'goodnite_is_our_story_page' ) && goodnite_is_our_story_page();

	// 2. Homepage & Inner Shared Stylesheet (Consolidated production-grade styles for hero, splits, and grids).
	$is_home_screen = is_front_page()
		|| is_home()
		|| is_page_template( 'page-templates/template-home.php' )
		|| is_page_template( 'page-find-your-mattress.php' )
		|| is_page( array( 'home', 'homepage', 'find-your-mattress', 'stores' ) );

	$is_search_screen = is_search() || (bool) preg_match( '#^search/?$#i', function_exists( 'goodnite_get_request_path' ) ? goodnite_get_request_path() : '' );

	if ( $is_home_screen || $is_hospitality || $is_our_story || $is_search_screen ) {
		$home_css = get_template_directory() . '/assets/css/home.css';
		if ( file_exists( $home_css ) ) {
			wp_enqueue_style(
				'goodnite-home',
				get_template_directory_uri() . '/assets/css/home.css',
				array( 'goodnite-theme' ),
				(string) filemtime( $home_css )
			);
		}
	}

	if ( $is_home_screen ) {
		$home_js = get_template_directory() . '/assets/js/home.js';
		if ( file_exists( $home_js ) ) {
			wp_enqueue_script(
				'goodnite-home',
				get_template_directory_uri() . '/assets/js/home.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $home_js ),
				true
			);
			wp_script_add_data( 'goodnite-home', 'strategy', 'defer' );
		}
	}

	// 3. Modular Product Page Sections (Enqueued conditionally only on PDP & product preview).
	$is_pdp = is_singular( 'product' )
		|| is_page_template( 'page-templates/template-product.php' )
		|| is_page( 'kayler' )
		|| ( function_exists( 'is_product' ) && is_product() );

	if ( $is_pdp ) {
		$pdp_sections = array(
			'hero'            => 'hero.css',
			'construction'    => 'construction.css',
			'technologies'    => 'technologies.css',
			'recommendations' => 'recommendations.css',
			'faq'             => 'faq.css',
			'dialogs'         => 'dialogs.css',
		);

		foreach ( $pdp_sections as $pdp_key => $pdp_file ) {
			$file_path = get_template_directory() . '/assets/css/product/' . $pdp_file;
			if ( file_exists( $file_path ) ) {
				wp_enqueue_style(
					'goodnite-pdp-' . $pdp_key,
					get_template_directory_uri() . '/assets/css/product/' . $pdp_file,
					array( 'goodnite-theme' ),
					(string) filemtime( $file_path )
				);
			}
		}

		$prod_js = get_template_directory() . '/assets/js/product.js';
		if ( file_exists( $prod_js ) ) {
			wp_enqueue_script(
				'goodnite-product',
				get_template_directory_uri() . '/assets/js/product.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $prod_js ),
				true
			);
			wp_script_add_data( 'goodnite-product', 'strategy', 'defer' );
		}
	}

	// 4. Collection Page (PLP) & WooCommerce Catalog Archives.
	$is_col = ( function_exists( 'goodnite_is_collection_page' ) && goodnite_is_collection_page() )
		|| ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_category' ) && is_product_category() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );

	if ( $is_col ) {
		$col_css = get_template_directory() . '/assets/css/collection.css';
		$col_js  = get_template_directory() . '/assets/js/collection.js';

		if ( file_exists( $col_css ) ) {
			wp_enqueue_style(
				'goodnite-collection',
				get_template_directory_uri() . '/assets/css/collection.css',
				array( 'goodnite-theme' ),
				(string) filemtime( $col_css )
			);
		}

		if ( file_exists( $col_js ) ) {
			wp_enqueue_script(
				'goodnite-collection',
				get_template_directory_uri() . '/assets/js/collection.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $col_js ),
				true
			);
			wp_script_add_data( 'goodnite-collection', 'strategy', 'defer' );
		}
	}

	// 5. Policy Page Template.
	$is_policy = is_page_template( 'page-templates/template-policy.php' )
		|| is_page_template( 'page-policy.php' )
		|| is_page( array( 'terms', 'privacy', 'privacy-policy', 'shipping-delivery', 'returns-refunds', 'warranty' ) );

	if ( $is_policy ) {
		$pol_css = get_template_directory() . '/assets/css/policy.css';
		$pol_js  = get_template_directory() . '/assets/js/policy.js';

		if ( file_exists( $pol_css ) ) {
			wp_enqueue_style(
				'goodnite-policy',
				get_template_directory_uri() . '/assets/css/policy.css',
				array( 'goodnite-theme' ),
				(string) filemtime( $pol_css )
			);
		}

		if ( file_exists( $pol_js ) ) {
			wp_enqueue_script(
				'goodnite-policy',
				get_template_directory_uri() . '/assets/js/policy.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $pol_js ),
				true
			);
			wp_script_add_data( 'goodnite-policy', 'strategy', 'defer' );
		}
	}

	// 6. Contact Us Page.
	$is_contact = is_page_template( 'page-templates/template-contact.php' )
		|| is_page_template( 'page-contact.php' )
		|| is_page( array( 'contact', 'contact-us' ) );

	if ( $is_contact ) {
		$cnt_css = get_template_directory() . '/assets/css/contact.css';
		$cnt_js  = get_template_directory() . '/assets/js/contact.js';

		if ( file_exists( $cnt_css ) ) {
			wp_enqueue_style(
				'goodnite-contact',
				get_template_directory_uri() . '/assets/css/contact.css',
				array( 'goodnite-theme' ),
				(string) filemtime( $cnt_css )
			);
		}

		if ( file_exists( $cnt_js ) ) {
			wp_enqueue_script(
				'goodnite-contact',
				get_template_directory_uri() . '/assets/js/contact.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $cnt_js ),
				true
			);
			wp_script_add_data( 'goodnite-contact', 'strategy', 'defer' );

			wp_localize_script(
				'goodnite-contact',
				'goodnite_contact_params',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'goodnite_contact_action' ),
				)
			);
		}
	}

	// 7. Hospitality Page.
	if ( $is_hospitality ) {
		$hosp_css = get_template_directory() . '/assets/css/hospitality.css';
		$hosp_js  = get_template_directory() . '/assets/js/hospitality.js';

		if ( file_exists( $hosp_css ) ) {
			wp_enqueue_style(
				'goodnite-hospitality',
				get_template_directory_uri() . '/assets/css/hospitality.css',
				array( 'goodnite-theme', 'goodnite-home' ),
				(string) filemtime( $hosp_css )
			);
		}

		if ( file_exists( $hosp_js ) ) {
			wp_enqueue_script(
				'goodnite-hospitality',
				get_template_directory_uri() . '/assets/js/hospitality.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $hosp_js ),
				true
			);
			wp_script_add_data( 'goodnite-hospitality', 'strategy', 'defer' );

			wp_localize_script(
				'goodnite-hospitality',
				'goodnite_hospitality_params',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( 'goodnite_hospitality_enquiry_action' ),
				)
			);
		}
	}

	// 8. Our Story Page.
	if ( $is_our_story ) {
		$story_css = get_template_directory() . '/assets/css/our-story.css';
		$story_js  = get_template_directory() . '/assets/js/our-story.js';

		if ( file_exists( $story_css ) ) {
			wp_enqueue_style(
				'goodnite-our-story',
				get_template_directory_uri() . '/assets/css/our-story.css',
				array( 'goodnite-theme', 'goodnite-home' ),
				(string) filemtime( $story_css )
			);
		}

		if ( file_exists( $story_js ) ) {
			wp_enqueue_script(
				'goodnite-our-story',
				get_template_directory_uri() . '/assets/js/our-story.js',
				array( 'goodnite-theme' ),
				(string) filemtime( $story_js ),
				true
			);
			wp_script_add_data( 'goodnite-our-story', 'strategy', 'defer' );

			wp_localize_script(
				'goodnite-our-story',
				'goodnite_our_story_params',
				array(
					'award_placeholder_url' => goodnite_asset_url( 'images/icons/award-trophy.png' ),
				)
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'goodnite_enqueue_assets' );
