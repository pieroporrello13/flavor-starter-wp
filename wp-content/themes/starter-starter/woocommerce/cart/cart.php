<?php
/**
 * Cart Page Template
 *
 * Modern cart with AJAX quantity controls, coupon field, and cross-sells.
 * Overrides WooCommerce templates/cart/cart.php.
 *
 * @package Starter_Starter
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' );
?>

<div class="cart-page">
	<h1 class="cart-page__title"><?php esc_html_e( 'Shopping Cart', 'starter-starter' ); ?></h1>

	<?php if ( WC()->cart->is_empty() ) : ?>

		<?php starter_empty_cart_message(); ?>

	<?php else : ?>

		<div class="cart-page__layout">
			<div class="cart-page__items">
				<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
					<?php do_action( 'woocommerce_before_cart_table' ); ?>

					<div class="cart-items">
						<div class="cart-items__header">
							<span class="cart-items__header-product"><?php esc_html_e( 'Product', 'starter-starter' ); ?></span>
							<span class="cart-items__header-price"><?php esc_html_e( 'Price', 'starter-starter' ); ?></span>
							<span class="cart-items__header-quantity"><?php esc_html_e( 'Quantity', 'starter-starter' ); ?></span>
							<span class="cart-items__header-subtotal"><?php esc_html_e( 'Subtotal', 'starter-starter' ); ?></span>
						</div>

						<?php do_action( 'woocommerce_before_cart_contents' ); ?>

						<?php foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
							$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
							$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

							if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) :
								$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
						?>
							<div class="cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>" data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>">

								<div class="cart-item__product">
									<div class="cart-item__image">
										<?php
										$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
										if ( $product_permalink ) {
											printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail );
										} else {
											echo $thumbnail;
										}
										?>
									</div>
									<div class="cart-item__details">
										<h3 class="cart-item__name">
											<?php
											if ( $product_permalink ) {
												printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) ) );
											} else {
												echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) );
											}
											?>
										</h3>
										<?php
										echo wc_get_formatted_cart_item_data( $cart_item );

										if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
											echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'starter-starter' ) . '</p>', $product_id ) );
										}
										?>
										<button
											type="button"
											class="cart-item__remove js-remove-cart-item"
											data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>"
											aria-label="<?php esc_attr_e( 'Remove item', 'starter-starter' ); ?>"
										>
											<?php esc_html_e( 'Remove', 'starter-starter' ); ?>
										</button>
									</div>
								</div>

								<div class="cart-item__price" data-label="<?php esc_attr_e( 'Price', 'starter-starter' ); ?>">
									<?php
									echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key );
									?>
								</div>

								<div class="cart-item__quantity" data-label="<?php esc_attr_e( 'Quantity', 'starter-starter' ); ?>">
									<div class="quantity-control">
										<button type="button" class="quantity-control__btn quantity-control__minus js-quantity-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'starter-starter' ); ?>">-</button>
										<?php
										if ( $_product->is_sold_individually() ) {
											$min_quantity = 1;
											$max_quantity = 1;
										} else {
											$min_quantity = 0;
											$max_quantity = $_product->get_max_purchase_quantity();
										}

										$product_quantity = woocommerce_quantity_input(
											array(
												'input_name'   => "cart[{$cart_item_key}][qty]",
												'input_value'  => $cart_item['quantity'],
												'max_value'    => $max_quantity,
												'min_value'    => $min_quantity,
												'product_name' => $_product->get_name(),
												'classes'      => array( 'quantity-control__input' ),
											),
											$_product,
											false
										);
										echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item );
										?>
										<button type="button" class="quantity-control__btn quantity-control__plus js-quantity-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'starter-starter' ); ?>">+</button>
									</div>
								</div>

								<div class="cart-item__subtotal" data-label="<?php esc_attr_e( 'Subtotal', 'starter-starter' ); ?>">
									<?php
									echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key );
									?>
								</div>

							</div>
						<?php endif; endforeach; ?>

						<?php do_action( 'woocommerce_cart_contents' ); ?>
					</div>

					<div class="cart-actions">
						<div class="cart-actions__coupon">
							<div class="coupon-form">
								<input type="text" name="coupon_code" class="coupon-form__input" id="coupon_code" placeholder="<?php esc_attr_e( 'Coupon code', 'starter-starter' ); ?>" />
								<button type="submit" class="coupon-form__btn btn btn--outline" name="apply_coupon" value="<?php esc_attr_e( 'Apply', 'starter-starter' ); ?>">
									<?php esc_html_e( 'Apply', 'starter-starter' ); ?>
								</button>
							</div>
							<?php do_action( 'woocommerce_cart_coupon' ); ?>
						</div>

						<button type="submit" class="btn btn--secondary" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'starter-starter' ); ?>">
							<?php esc_html_e( 'Update cart', 'starter-starter' ); ?>
						</button>

						<?php do_action( 'woocommerce_cart_actions' ); ?>
						<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
					</div>

					<?php do_action( 'woocommerce_after_cart_table' ); ?>
				</form>
			</div>

			<div class="cart-page__sidebar">
				<div class="cart-totals">
					<h2 class="cart-totals__title"><?php esc_html_e( 'Order Summary', 'starter-starter' ); ?></h2>

					<div class="cart-totals__row">
						<span><?php esc_html_e( 'Subtotal', 'starter-starter' ); ?></span>
						<span><?php wc_cart_totals_subtotal_html(); ?></span>
					</div>

					<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
						<div class="cart-totals__row cart-totals__row--coupon">
							<span><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
							<span><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
						</div>
					<?php endforeach; ?>

					<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>
						<div class="cart-totals__shipping">
							<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>
							<?php wc_cart_totals_shipping_html(); ?>
							<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>
						</div>
					<?php elseif ( WC()->cart->needs_shipping() && 'yes' === get_option( 'woocommerce_enable_shipping_calc' ) ) : ?>
						<div class="cart-totals__row">
							<span><?php esc_html_e( 'Shipping', 'starter-starter' ); ?></span>
							<span><?php woocommerce_shipping_calculator(); ?></span>
						</div>
					<?php endif; ?>

					<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
						<div class="cart-totals__row">
							<span><?php echo esc_html( $fee->name ); ?></span>
							<span><?php wc_cart_totals_fee_html( $fee ); ?></span>
						</div>
					<?php endforeach; ?>

					<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
						<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
							<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax_total ) : ?>
								<div class="cart-totals__row">
									<span><?php echo esc_html( $tax_total->label ); ?></span>
									<span><?php echo wp_kses_post( $tax_total->formatted_amount ); ?></span>
								</div>
							<?php endforeach; ?>
						<?php else : ?>
							<div class="cart-totals__row">
								<span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
								<span><?php wc_cart_totals_taxes_total_html(); ?></span>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

					<div class="cart-totals__row cart-totals__row--total">
						<span><?php esc_html_e( 'Total', 'starter-starter' ); ?></span>
						<span><?php wc_cart_totals_order_total_html(); ?></span>
					</div>

					<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>

					<div class="cart-totals__checkout">
						<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
					</div>

					<div class="cart-totals__trust">
						<div class="trust-badges-mini">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							<span><?php esc_html_e( 'Secure Checkout', 'starter-starter' ); ?></span>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php
		/**
		 * Cross-sell products.
		 */
		do_action( 'woocommerce_cart_collaterals' );
		?>

	<?php endif; ?>
</div>

<?php do_action( 'woocommerce_after_cart' ); ?>
