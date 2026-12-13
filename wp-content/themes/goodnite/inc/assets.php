<?php
/**
 * Script and style enqueuing.
 * Modular, clean, production-level architecture with automatic minified asset resolution.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the production (minified when available) relative asset path and version.
 *
 * @param string $relative_path Path relative to assets/ (e.g. 'css/theme.css').
 * @return array{path: string, uri: string, ver: string}|null
 */
function goodnite_resolve_asset_file( string $relative_path ): ?array {
	$theme_dir = get_template_directory();
	$theme_uri = get_template_directory_uri();
	$use_min   = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG );

	if ( $use_min ) {
		$min_rel = (string) preg_replace( '/\.(css|js)$/i', '.min.$1', $relative_path );
		$min_abs = $theme_dir . '/assets/' . $min_rel;
		if ( $min_rel !== $relative_path && file_exists( $min_abs ) ) {
			return array(
				'path' => $min_abs,
				'uri'  => $theme_uri . '/assets/' . $min_rel,
				'ver'  => (string) filemtime( $min_abs ),
			);
		}
	}

	$abs = $theme_dir . '/assets/' . $relative_path;
	if ( ! file_exists( $abs ) ) {
		return null;
	}

	return array(
		'path' => $abs,
		'uri'  => $theme_uri . '/assets/' . $relative_path,
		'ver'  => (string) filemtime( $abs ),
	);
}

/**
 * Enqueue a theme stylesheet with automatic minification and cache-busting.
 *
 * @param string $handle        Style handle.
 * @param string $relative_path Path relative to assets/.
 * @param array  $deps          Dependencies.
 */
function goodnite_enqueue_theme_style( string $handle, string $relative_path, array $deps = array() ): void {
	$asset = goodnite_resolve_asset_file( $relative_path );
	if ( null === $asset ) {
		return;
	}
	wp_enqueue_style( $handle, $asset['uri'], $deps, $asset['ver'] );
}

/**
 * Enqueue a deferred theme script with automatic minification and cache-busting.
 *
 * @param string $handle        Script handle.
 * @param string $relative_path Path relative to assets/.
 * @param array  $deps          Dependencies.
 * @return bool Whether the script was enqueued.
 */
function goodnite_enqueue_theme_script( string $handle, string $relative_path, array $deps = array() ): bool {
	$asset = goodnite_resolve_asset_file( $relative_path );
	if ( null === $asset ) {
		return false;
	}
	wp_enqueue_script( $handle, $asset['uri'], $deps, $asset['ver'], true );
	wp_script_add_data( $handle, 'strategy', 'defer' );
	return true;
}

/**
 * Enqueue styles and scripts for front-end.
 */
function goodnite_enqueue_assets(): void {
	// 1. Primary theme stylesheet & JS (Globals, Reset, Header, Navigation, Footer).
	goodnite_enqueue_theme_style( 'goodnite-theme', 'css/theme.css' );
	goodnite_enqueue_theme_script( 'goodnite-theme', 'js/theme.js' );

	$is_hospitality = function_exists( 'goodnite_is_hospitality_page' ) && goodnite_is_hospitality_page();
	$is_our_story   = function_exists( 'goodnite_is_our_story_page' ) && goodnite_is_our_story_page();

	// 2. Homepage & Inner Shared Stylesheet (Consolidated styles for hero, splits, and grids).
	$is_home_screen = is_front_page()
		|| is_home()
		|| is_page_template( 'page-templates/template-home.php' )
		|| is_page_template( 'page-find-your-mattress.php' )
		|| is_page( array( 'home', 'homepage', 'find-your-mattress', 'stores' ) );

	if ( $is_home_screen || $is_hospitality || $is_our_story ) {
		goodnite_enqueue_theme_style( 'goodnite-home', 'css/home.css', array( 'goodnite-theme' ) );
	}

	if ( $is_home_screen ) {
		goodnite_enqueue_theme_script( 'goodnite-home', 'js/home.js', array( 'goodnite-theme' ) );
	}

	// 3. Modular Product Page Sections (Enqueued conditionally only on PDP & product preview).
	$is_pdp = is_singular( 'product' )
		|| is_page_template( 'page-templates/template-product.php' )
		|| is_page( 'kayler' )
		|| ( function_exists( 'is_product' ) && is_product() );

	if ( $is_pdp ) {
		$pdp_sections = array(
			'hero'            => 'css/product/hero.css',
			'construction'    => 'css/product/construction.css',
			'technologies'    => 'css/product/technologies.css',
			'recommendations' => 'css/product/recommendations.css',
			'faq'             => 'css/product/faq.css',
			'dialogs'         => 'css/product/dialogs.css',
		);

		foreach ( $pdp_sections as $pdp_key => $pdp_rel ) {
			goodnite_enqueue_theme_style( 'goodnite-pdp-' . $pdp_key, $pdp_rel, array( 'goodnite-theme' ) );
		}

		goodnite_enqueue_theme_script( 'goodnite-product', 'js/product.js', array( 'goodnite-theme' ) );
	}

	// 4. Collection Page (PLP) & WooCommerce Catalog Archives.
	$is_col = ( function_exists( 'goodnite_is_collection_page' ) && goodnite_is_collection_page() )
		|| ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_category' ) && is_product_category() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );

	if ( $is_col ) {
		goodnite_enqueue_theme_style( 'goodnite-collection', 'css/collection.css', array( 'goodnite-theme' ) );
		goodnite_enqueue_theme_script( 'goodnite-collection', 'js/collection.js', array( 'goodnite-theme' ) );
	}

	// 5. Policy Page Template.
	$is_policy = is_page_template( 'page-templates/template-policy.php' )
		|| is_page_template( 'page-policy.php' )
		|| is_page( array( 'terms', 'privacy', 'privacy-policy', 'shipping-delivery', 'returns-refunds', 'warranty' ) );

	if ( $is_policy ) {
		goodnite_enqueue_theme_style( 'goodnite-policy', 'css/policy.css', array( 'goodnite-theme' ) );
		goodnite_enqueue_theme_script( 'goodnite-policy', 'js/policy.js', array( 'goodnite-theme' ) );
	}

	// 6. Contact Us Page.
	$is_contact = is_page_template( 'page-templates/template-contact.php' )
		|| is_page_template( 'page-contact.php' )
		|| is_page( array( 'contact', 'contact-us' ) );

	if ( $is_contact ) {
		goodnite_enqueue_theme_style( 'goodnite-contact', 'css/contact.css', array( 'goodnite-theme' ) );
		if ( goodnite_enqueue_theme_script( 'goodnite-contact', 'js/contact.js', array( 'goodnite-theme' ) ) ) {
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
		goodnite_enqueue_theme_style( 'goodnite-hospitality', 'css/hospitality.css', array( 'goodnite-theme', 'goodnite-home' ) );
		if ( goodnite_enqueue_theme_script( 'goodnite-hospitality', 'js/hospitality.js', array( 'goodnite-theme' ) ) ) {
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
		goodnite_enqueue_theme_style( 'goodnite-our-story', 'css/our-story.css', array( 'goodnite-theme', 'goodnite-home' ) );
		if ( goodnite_enqueue_theme_script( 'goodnite-our-story', 'js/our-story.js', array( 'goodnite-theme' ) ) ) {
			wp_localize_script(
				'goodnite-our-story',
				'goodnite_our_story_params',
				array(
					'award_placeholder_url' => goodnite_asset_url( 'images/icons/award-trophy.webp' ),
				)
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'goodnite_enqueue_assets' );
