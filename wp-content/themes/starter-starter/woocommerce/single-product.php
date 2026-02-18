<?php
/**
 * Single Product Template
 *
 * Enhanced product page with image gallery, tabs, related products, and upsells.
 * Overrides WooCommerce templates/single-product.php.
 *
 * @package Starter_Starter
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

/**
 * Hook: woocommerce_before_main_content.
 */
do_action( 'woocommerce_before_main_content' );

while ( have_posts() ) :
	the_post();

	global $product;
	$product_id  = $product->get_id();
	$in_wishlist = function_exists( 'starter_is_in_wishlist' ) ? starter_is_in_wishlist( $product_id ) : false;
	$gallery_ids = $product->get_gallery_image_ids();
	$image_id    = $product->get_image_id();
	?>

	<div id="product-<?php echo esc_attr( $product_id ); ?>" <?php wc_product_class( 'single-product-layout', $product ); ?>>

		<div class="single-product__gallery">
			<div class="single-product__gallery-main">
				<?php if ( $image_id ) : ?>
					<a href="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ); ?>" class="single-product__main-image" data-lightbox="product-gallery">
						<?php echo wp_get_attachment_image( $image_id, 'starter-product-single', false, array( 'class' => 'single-product__image' ) ); ?>
					</a>
				<?php else : ?>
					<div class="single-product__main-image">
						<?php echo wc_placeholder_img( 'starter-product-single' ); ?>
					</div>
				<?php endif; ?>

				<?php starter_product_badges(); ?>
			</div>

			<?php if ( ! empty( $gallery_ids ) ) : ?>
				<div class="single-product__gallery-thumbs">
					<?php if ( $image_id ) : ?>
						<button type="button" class="single-product__thumb is-active js-gallery-thumb" data-full="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'full' ) ); ?>" data-large="<?php echo esc_url( wp_get_attachment_image_url( $image_id, 'starter-product-single' ) ); ?>">
							<?php echo wp_get_attachment_image( $image_id, 'starter-product-gallery' ); ?>
						</button>
					<?php endif; ?>
					<?php foreach ( $gallery_ids as $gid ) : ?>
						<button type="button" class="single-product__thumb js-gallery-thumb" data-full="<?php echo esc_url( wp_get_attachment_image_url( $gid, 'full' ) ); ?>" data-large="<?php echo esc_url( wp_get_attachment_image_url( $gid, 'starter-product-single' ) ); ?>">
							<?php echo wp_get_attachment_image( $gid, 'starter-product-gallery' ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="single-product__summary">
			<?php
			$categories = wc_get_product_category_list( $product_id, ', ' );
			if ( $categories ) :
			?>
				<div class="single-product__categories">
					<?php echo wp_kses_post( $categories ); ?>
				</div>
			<?php endif; ?>

			<h1 class="single-product__title"><?php the_title(); ?></h1>

			<?php if ( $product->get_average_rating() > 0 ) : ?>
				<div class="single-product__rating">
					<?php echo wc_get_rating_html( $product->get_average_rating(), $product->get_review_count() ); ?>
					<a href="#reviews" class="single-product__review-link">
						<?php
						printf(
							/* translators: %d: number of reviews */
							esc_html( _n( '%d review', '%d reviews', $product->get_review_count(), 'starter-starter' ) ),
							esc_html( $product->get_review_count() )
						);
						?>
					</a>
				</div>
			<?php endif; ?>

			<div class="single-product__price">
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			</div>

			<?php if ( $product->get_short_description() ) : ?>
				<div class="single-product__short-description">
					<?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $product->is_in_stock() ) : ?>
				<div class="single-product__stock in-stock">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<polyline points="20 6 9 17 4 12"/>
					</svg>
					<?php esc_html_e( 'In stock', 'starter-starter' ); ?>
					<?php if ( $product->get_stock_quantity() ) : ?>
						<span class="stock-qty"><?php
							printf(
								/* translators: %d: stock quantity */
								esc_html__( '(%d available)', 'starter-starter' ),
								esc_html( $product->get_stock_quantity() )
							);
						?></span>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="single-product__stock out-of-stock">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
					</svg>
					<?php esc_html_e( 'Out of stock', 'starter-starter' ); ?>
				</div>
			<?php endif; ?>

			<div class="single-product__add-to-cart">
				<?php woocommerce_template_single_add_to_cart(); ?>
			</div>

			<div class="single-product__actions">
				<button
					type="button"
					class="single-product__wishlist js-toggle-wishlist <?php echo $in_wishlist ? 'is-active' : ''; ?>"
					data-product-id="<?php echo esc_attr( $product_id ); ?>"
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="<?php echo $in_wishlist ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2">
						<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
					</svg>
					<span><?php echo $in_wishlist ? esc_html__( 'In wishlist', 'starter-starter' ) : esc_html__( 'Add to wishlist', 'starter-starter' ); ?></span>
				</button>

				<?php if ( $product->get_sku() ) : ?>
					<div class="single-product__sku">
						<?php esc_html_e( 'SKU:', 'starter-starter' ); ?>
						<span><?php echo esc_html( $product->get_sku() ); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<div class="single-product__trust">
				<div class="trust-badge">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<rect x="1" y="3" width="15" height="13" rx="2" ry="2"/><path d="M16 8h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2v-2"/>
					</svg>
					<span><?php esc_html_e( 'Secure Payment', 'starter-starter' ); ?></span>
				</div>
				<div class="trust-badge">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
					</svg>
					<span><?php esc_html_e( 'Free Shipping', 'starter-starter' ); ?></span>
				</div>
				<div class="trust-badge">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
					</svg>
					<span><?php esc_html_e( '30-Day Returns', 'starter-starter' ); ?></span>
				</div>
			</div>

			<?php
			$tags = wc_get_product_tag_list( $product_id, ', ' );
			if ( $tags ) :
			?>
				<div class="single-product__tags">
					<?php esc_html_e( 'Tags:', 'starter-starter' ); ?>
					<?php echo wp_kses_post( $tags ); ?>
				</div>
			<?php endif; ?>
		</div>

	</div>

	<div class="single-product__tabs">
		<?php woocommerce_output_product_data_tabs(); ?>
	</div>

	<?php
	/**
	 * Upsell products.
	 */
	woocommerce_upsell_display();

	/**
	 * Related products.
	 */
	woocommerce_output_related_products();
	?>

<?php endwhile;

/**
 * Hook: woocommerce_after_main_content.
 */
do_action( 'woocommerce_after_main_content' );

get_footer( 'shop' );
