<?php
/**
 * Product recommendations section: related or curated mattresses.
 *
 * @package Goodnite
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$recommendations = ! empty( $product['recommendations'] )
	? $product['recommendations']
	: ( function_exists( 'goodnite_product_cards' ) ? goodnite_product_cards() : array() );
?>
<section class="gn-home-products section products" data-section="featured-products" aria-labelledby="recommendations-title">
	<div class="container-shell">
		<div class="reveal products-head">
			<div>
				<h2 id="recommendations-title"><?php esc_html_e( 'Comfort Worth Discovering.', 'goodnite' ); ?></h2>
				<p><?php esc_html_e( 'Explore thoughtfully engineered mattresses for different sleep preferences.', 'goodnite' ); ?></p>
			</div>
		</div>
		<div class="gn-home-products__grid product-grid">
			<?php foreach ( $recommendations as $index => $recommendation ) : ?>
				<?php
				$rec_image = $recommendation['image'] ?? '';
				$rec_img_url = '';
				if ( ! empty( $rec_image ) ) {
					$rec_img_url = ( ! empty( $recommendation['is_url'] ) || 0 === strpos( $rec_image, 'http' ) || 0 === strpos( $rec_image, '//' ) )
						? $rec_image
						: goodnite_asset_url( 'images/' . ltrim( $rec_image, '/' ) );
				}
				$rec_url        = ! empty( $recommendation['url'] ) ? goodnite_url( $recommendation['url'] ) : '#';
				$rec_name       = (string) ( $recommendation['name'] ?? '' );
				$rec_collection = (string) ( $recommendation['collection'] ?? '' );
				$rec_tech       = (string) ( $recommendation['technology'] ?? '' );
				$rec_price      = (string) ( $recommendation['price'] ?? '' );
				$tech_fallbacks = array(
					'Kayler'        => 'SupportCore Foam',
					'Dream Maker'   => 'Zoned Comfort',
					'Dream Catcher' => 'Memory Foam Relief',
					'Orion Care LX' => 'IceSleep Surface',
				);
				$price_fallbacks = array(
					'Kayler'        => '₹42,990',
					'Dream Maker'   => '₹54,990',
					'Dream Catcher' => '₹48,990',
					'Orion Care LX' => '₹64,990',
				);
				$rec_tech  = $rec_tech ?: ( $tech_fallbacks[ $rec_name ] ?? 'Advanced Comfort' );
				$rec_price = $rec_price ?: ( $price_fallbacks[ $rec_name ] ?? '₹49,990' );
				?>
				<div class="gn-home-product-reveal reveal" style="--reveal-delay:<?php echo (int) ( $index * 70 ); ?>ms">
					<a class="gn-product-card product-card focus-ring" href="<?php echo esc_url( $rec_url ); ?>">
						<div class="gn-product-image product-image">
							<?php if ( $rec_img_url ) : ?>
								<img class="gn-product-image__asset" src="<?php echo esc_url( $rec_img_url ); ?>" alt="<?php echo esc_attr( $recommendation['alt'] ?? $rec_name ); ?>" width="1100" height="1375" loading="lazy" decoding="async">
							<?php endif; ?>
							<?php if ( $rec_collection ) : ?>
								<span class="product-collection-overlay"><?php echo esc_html( $rec_collection ); ?></span>
							<?php endif; ?>
						</div>
						<div class="product-info">
							<h3 class="gn-product-name"><?php echo esc_html( $rec_name ); ?></h3>
							<span class="product-technology"><?php echo esc_html( $rec_tech ); ?></span>
							<span class="product-price"><?php echo esc_html( sprintf( __( 'Starting from %s', 'goodnite' ), $rec_price ) ); ?></span>
						</div>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="products-carousel-controls" data-products-carousel-controls></div>
	</div>
</section>
