<?php
/**
 * Homepage featured products section.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'WC' ) ) {
	return;
}

$products = wc_get_products( array(
	'status'   => 'publish',
	'limit'    => 8,
	'orderby'  => 'date',
	'order'    => 'DESC',
	'featured' => true,
) );

// Fallback to latest products if no featured ones.
if ( empty( $products ) ) {
	$products = wc_get_products( array(
		'status'  => 'publish',
		'limit'   => 8,
		'orderby' => 'date',
		'order'   => 'DESC',
	) );
}

if ( empty( $products ) ) {
	return;
}
?>

<section class="featured-products">
	<div class="container">
		<div class="section-title">
			<h2><?php esc_html_e( 'Featured Products', 'starter-starter' ); ?></h2>
			<p><?php esc_html_e( 'Handpicked items just for you', 'starter-starter' ); ?></p>
		</div>

		<div class="products-grid">
			<?php foreach ( $products as $product ) : ?>
				<?php
				$product_id   = $product->get_id();
				$permalink    = $product->get_permalink();
				$image_id     = $product->get_image_id();
				$image_url    = $image_id ? wp_get_attachment_image_url( $image_id, 'starter-card' ) : wc_placeholder_img_src( 'starter-card' );
				$categories   = wc_get_product_category_list( $product_id );
				$first_cat    = wp_strip_all_tags( $categories );
				$first_cat    = strtok( $first_cat, ',' );
				?>
				<div class="product-card">
					<div class="product-card-image">
						<a href="<?php echo esc_url( $permalink ); ?>">
							<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy">
						</a>

						<?php if ( $product->is_on_sale() ) : ?>
							<span class="product-card-badge"><?php esc_html_e( 'Sale', 'starter-starter' ); ?></span>
						<?php elseif ( $product->is_featured() ) : ?>
							<span class="product-card-badge"><?php esc_html_e( 'Featured', 'starter-starter' ); ?></span>
						<?php endif; ?>

						<div class="product-card-actions">
							<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>" class="product-card-action-btn" aria-label="<?php esc_attr_e( 'Add to cart', 'starter-starter' ); ?>">
								<?php echo starter_starter_icon( 'cart', 16 ); ?>
							</a>
							<button class="product-card-action-btn" aria-label="<?php esc_attr_e( 'Add to wishlist', 'starter-starter' ); ?>">
								<?php echo starter_starter_icon( 'heart', 16 ); ?>
							</button>
						</div>
					</div>

					<div class="product-card-info">
						<?php if ( $first_cat ) : ?>
							<div class="product-card-category"><?php echo esc_html( $first_cat ); ?></div>
						<?php endif; ?>
						<h3 class="product-card-title">
							<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
						</h3>
						<div class="product-card-price">
							<?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<?php if ( $product->get_average_rating() > 0 ) : ?>
							<div class="product-card-rating">
								<?php
								$rating = $product->get_average_rating();
								for ( $i = 1; $i <= 5; $i++ ) {
									echo $i <= round( $rating ) ? '&#9733;' : '&#9734;';
								}
								?>
								<span>(<?php echo esc_html( $product->get_review_count() ); ?>)</span>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<div style="text-align: center; margin-top: 2.5rem;">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn-dark btn-lg">
				<?php esc_html_e( 'View All Products', 'starter-starter' ); ?>
			</a>
		</div>
	</div>
</section>
