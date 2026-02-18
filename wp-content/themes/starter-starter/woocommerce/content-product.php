<?php
/**
 * Product Card Template
 *
 * Custom product card with hover effects, quick view, add to cart, and wishlist.
 * Overrides WooCommerce templates/content-product.php.
 *
 * @package Starter_Starter
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$product_id   = $product->get_id();
$in_wishlist  = function_exists( 'starter_is_in_wishlist' ) ? starter_is_in_wishlist( $product_id ) : false;
$product_type = $product->get_type();
?>
<li <?php wc_product_class( 'product-card', $product ); ?>>
	<div class="product-card__inner">

		<div class="product-card__image-wrapper">
			<a href="<?php the_permalink(); ?>" class="product-card__image-link" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
				<?php
				echo woocommerce_get_product_thumbnail( 'starter-product-card' );

				// Second image on hover (if gallery exists).
				$gallery_ids = $product->get_gallery_image_ids();
				if ( ! empty( $gallery_ids ) ) {
					echo wp_get_attachment_image( $gallery_ids[0], 'starter-product-card', false, array(
						'class'   => 'product-card__image-hover',
						'loading' => 'lazy',
					) );
				}
				?>
			</a>

			<?php starter_product_badges(); ?>

			<div class="product-card__actions">
				<?php if ( $product->is_in_stock() && 'external' !== $product_type ) : ?>
					<?php if ( 'simple' === $product_type ) : ?>
						<button
							type="button"
							class="product-card__action product-card__add-to-cart js-add-to-cart"
							data-product-id="<?php echo esc_attr( $product_id ); ?>"
							aria-label="<?php esc_attr_e( 'Add to cart', 'starter-starter' ); ?>"
							title="<?php esc_attr_e( 'Add to cart', 'starter-starter' ); ?>"
						>
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
								<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
							</svg>
						</button>
					<?php else : ?>
						<a
							href="<?php echo esc_url( $product->get_permalink() ); ?>"
							class="product-card__action product-card__add-to-cart"
							aria-label="<?php esc_attr_e( 'Select options', 'starter-starter' ); ?>"
							title="<?php esc_attr_e( 'Select options', 'starter-starter' ); ?>"
						>
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
								<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
							</svg>
						</a>
					<?php endif; ?>
				<?php endif; ?>

				<button
					type="button"
					class="product-card__action product-card__quick-view js-quick-view"
					data-product-id="<?php echo esc_attr( $product_id ); ?>"
					aria-label="<?php esc_attr_e( 'Quick view', 'starter-starter' ); ?>"
					title="<?php esc_attr_e( 'Quick view', 'starter-starter' ); ?>"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
						<circle cx="12" cy="12" r="3"/>
					</svg>
				</button>

				<button
					type="button"
					class="product-card__action product-card__wishlist js-toggle-wishlist <?php echo $in_wishlist ? 'is-active' : ''; ?>"
					data-product-id="<?php echo esc_attr( $product_id ); ?>"
					aria-label="<?php echo $in_wishlist ? esc_attr__( 'Remove from wishlist', 'starter-starter' ) : esc_attr__( 'Add to wishlist', 'starter-starter' ); ?>"
					title="<?php echo $in_wishlist ? esc_attr__( 'Remove from wishlist', 'starter-starter' ) : esc_attr__( 'Add to wishlist', 'starter-starter' ); ?>"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="<?php echo $in_wishlist ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
					</svg>
				</button>
			</div>

			<?php if ( ! $product->is_in_stock() ) : ?>
				<div class="product-card__out-of-stock">
					<span><?php esc_html_e( 'Out of stock', 'starter-starter' ); ?></span>
				</div>
			<?php endif; ?>
		</div>

		<div class="product-card__content">
			<?php
			$categories = wc_get_product_category_list( $product_id, ', ' );
			if ( $categories ) :
			?>
				<div class="product-card__categories">
					<?php echo wp_kses_post( $categories ); ?>
				</div>
			<?php endif; ?>

			<h3 class="product-card__title">
				<a href="<?php the_permalink(); ?>">
					<?php the_title(); ?>
				</a>
			</h3>

			<?php if ( $product->get_average_rating() > 0 ) : ?>
				<div class="product-card__rating">
					<?php
					echo wc_get_rating_html( $product->get_average_rating(), $product->get_review_count() );
					?>
					<span class="product-card__review-count">(<?php echo esc_html( $product->get_review_count() ); ?>)</span>
				</div>
			<?php endif; ?>

			<div class="product-card__price">
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			</div>
		</div>

	</div>
</li>
