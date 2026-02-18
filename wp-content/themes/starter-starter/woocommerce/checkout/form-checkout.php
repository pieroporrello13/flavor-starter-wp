<?php
/**
 * Checkout Form Template
 *
 * Streamlined checkout with progress indicator.
 * Overrides WooCommerce templates/checkout/form-checkout.php.
 *
 * @package Starter_Starter
 */

defined( 'ABSPATH' ) || exit;

// Bail early if cart is empty.
if ( ! WC()->cart || WC()->cart->is_empty() ) {
	return;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'starter-starter' ) ) );
	return;
}
?>

<div class="checkout-page">

	<div class="checkout-progress">
		<div class="checkout-progress__step is-complete">
			<span class="checkout-progress__number">1</span>
			<span class="checkout-progress__label"><?php esc_html_e( 'Cart', 'starter-starter' ); ?></span>
		</div>
		<div class="checkout-progress__line is-complete"></div>
		<div class="checkout-progress__step is-active">
			<span class="checkout-progress__number">2</span>
			<span class="checkout-progress__label"><?php esc_html_e( 'Checkout', 'starter-starter' ); ?></span>
		</div>
		<div class="checkout-progress__line"></div>
		<div class="checkout-progress__step">
			<span class="checkout-progress__number">3</span>
			<span class="checkout-progress__label"><?php esc_html_e( 'Confirmation', 'starter-starter' ); ?></span>
		</div>
	</div>

	<form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">

		<div class="checkout-page__layout">

			<div class="checkout-page__fields">

				<?php if ( $checkout->get_checkout_fields() ) : ?>

					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

					<div class="checkout-section">
						<h2 class="checkout-section__title">
							<span class="checkout-section__icon">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
								</svg>
							</span>
							<?php esc_html_e( 'Billing Details', 'starter-starter' ); ?>
						</h2>
						<div id="customer_details" class="checkout-section__content">
							<div class="col2-set">
								<div class="col-1">
									<?php do_action( 'woocommerce_checkout_billing' ); ?>
								</div>
								<div class="col-2">
									<?php do_action( 'woocommerce_checkout_shipping' ); ?>
								</div>
							</div>
						</div>
					</div>

					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

				<?php endif; ?>

				<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
					<div class="checkout-section checkout-section--account">
						<h3 class="checkout-section__subtitle"><?php esc_html_e( 'Create an account for faster checkout next time', 'starter-starter' ); ?></h3>
					</div>
				<?php endif; ?>

				<div class="checkout-section">
					<h2 class="checkout-section__title">
						<span class="checkout-section__icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
								<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
							</svg>
						</span>
						<?php esc_html_e( 'Additional Information', 'starter-starter' ); ?>
					</h2>
					<div class="checkout-section__content">
						<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>

						<?php if ( apply_filters( 'woocommerce_enable_order_notes_field', 'yes' === get_option( 'woocommerce_enable_order_comments', 'yes' ) ) ) : ?>
							<div class="woocommerce-additional-fields__field-wrapper">
								<?php foreach ( $checkout->get_checkout_fields( 'order' ) as $key => $field ) : ?>
									<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>
					</div>
				</div>

			</div>

			<div class="checkout-page__sidebar">
				<div class="checkout-order-review">
					<h2 class="checkout-order-review__title"><?php esc_html_e( 'Your Order', 'starter-starter' ); ?></h2>

					<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
					<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

					<div id="order_review" class="woocommerce-checkout-review-order">
						<?php do_action( 'woocommerce_checkout_order_review' ); ?>
					</div>

					<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

					<div class="checkout-trust">
						<div class="checkout-trust__badges">
							<div class="checkout-trust__badge">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
								<span><?php esc_html_e( 'SSL Encrypted', 'starter-starter' ); ?></span>
							</div>
							<div class="checkout-trust__badge">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
								</svg>
								<span><?php esc_html_e( 'Safe Payment', 'starter-starter' ); ?></span>
							</div>
							<div class="checkout-trust__badge">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
								</svg>
								<span><?php esc_html_e( 'Easy Returns', 'starter-starter' ); ?></span>
							</div>
						</div>
					</div>
				</div>
			</div>

		</div>

	</form>

</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
