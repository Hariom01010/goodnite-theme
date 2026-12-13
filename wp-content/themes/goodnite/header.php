<?php
/**
 * Site header template matching Goodnite Website/Homepage.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" href="<?php echo esc_url( goodnite_asset_url( 'images/favicon.svg' ) ); ?>" type="image/svg+xml">
	<link rel="shortcut icon" href="<?php echo esc_url( goodnite_asset_url( 'images/Faviicon.png' ) ); ?>" type="image/png">
	<?php
	if ( is_front_page() || is_home() || is_page_template( 'page-templates/template-home.php' ) ) :
		$hero_preload_url = '';
		$hero_post_id     = get_queried_object_id();
		if ( function_exists( 'get_field' ) && function_exists( 'goodnite_resolve_image_url' ) ) {
			$scf_slides = get_field( 'hero_slides', $hero_post_id );
			if ( ! empty( $scf_slides ) && is_array( $scf_slides ) ) {
				$hero_preload_url = goodnite_resolve_image_url( $scf_slides[0]['image'] ?? null );
			}
			if ( ! $hero_preload_url ) {
				$hero_preload_url = goodnite_resolve_image_url( get_field( 'hero_image', $hero_post_id ) );
			}
		}
		if ( ! $hero_preload_url ) {
			$hero_preload_url = goodnite_asset_url( 'images/goodnite-hero-desktop.webp' );
		}
		if ( $hero_preload_url ) :
			?>
	<link rel="preload" as="image" href="<?php echo esc_url( $hero_preload_url ); ?>" fetchpriority="high">
			<?php
		endif;
	elseif ( function_exists( 'goodnite_is_hospitality_page' ) && goodnite_is_hospitality_page() ) :
		$hosp_id                 = get_queried_object_id();
		$hosp_preload_desktop    = ( function_exists( 'get_field' ) && function_exists( 'goodnite_resolve_image_url' ) )
			? goodnite_resolve_image_url( get_field( 'hosp_hero_desktop_image', $hosp_id ), 'images/goodnite-hospitality-desktop.webp' )
			: goodnite_asset_url( 'images/goodnite-hospitality-desktop.webp' );
		$hosp_preload_mobile     = ( function_exists( 'get_field' ) && function_exists( 'goodnite_resolve_image_url' ) )
			? goodnite_resolve_image_url( get_field( 'hosp_hero_mobile_image', $hosp_id ), 'images/goodnite-hospitality-mobile.webp' )
			: goodnite_asset_url( 'images/goodnite-hospitality-mobile.webp' );
		?>
	<link rel="preload" as="image" href="<?php echo esc_url( $hosp_preload_desktop ); ?>" media="(min-width: 768px)" fetchpriority="high">
	<link rel="preload" as="image" href="<?php echo esc_url( $hosp_preload_mobile ); ?>" media="(max-width: 767px)" fetchpriority="high">
		<?php
	elseif ( function_exists( 'goodnite_is_our_story_page' ) && goodnite_is_our_story_page() ) :
		$story_id          = get_queried_object_id();
		$story_preload_url = ( function_exists( 'get_field' ) && function_exists( 'goodnite_resolve_image_url' ) )
			? goodnite_resolve_image_url( get_field( 'story_hero_image', $story_id ), 'images/story-hero-human.webp' )
			: goodnite_asset_url( 'images/story-hero-human.webp' );
		?>
	<link rel="preload" as="image" href="<?php echo esc_url( $story_preload_url ); ?>" fetchpriority="high">
		<?php
	endif;
	?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main-content">
	<?php esc_html_e( 'Skip to content', 'goodnite' ); ?>
</a>

<div class="announcement">
	<?php echo esc_html( goodnite_mod( 'goodnite_announcement', 'GLOBAL LUXURY SLEEP · EST. 1989' ) ); ?>
</div>

<header class="site-header" data-site-header>
	<div class="container-shell header-row">
		<button class="icon-button mobile-menu-button focus-ring" type="button" aria-label="<?php esc_attr_e( 'Open navigation', 'goodnite' ); ?>" aria-expanded="false" aria-controls="mobile-navigation" data-mobile-open>
			<?php echo goodnite_icon( 'menu', 22 ); ?>
		</button>

		<?php goodnite_logo(); ?>

		<?php get_template_part( 'template-parts/header/navigation' ); ?>

		<div class="header-utilities">
			<button type="button" class="icon-button search-button focus-ring" aria-label="<?php esc_attr_e( 'Search', 'goodnite' ); ?>" aria-expanded="false" aria-controls="site-search-panel" data-search-open>
				<?php echo goodnite_icon( 'search', 20, 1.7 ); ?>
			</button>
		</div>
	</div>

	<?php get_template_part( 'template-parts/header/mega-menu' ); ?>
</header>

<?php get_template_part( 'template-parts/header/search-modal' ); ?>
<?php get_template_part( 'template-parts/header/mobile-drawer' ); ?>
