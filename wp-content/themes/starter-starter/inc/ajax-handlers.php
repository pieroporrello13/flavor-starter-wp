<?php
/**
 * AJAX Handlers for WooCommerce
 *
 * Handles cart updates, quick view, and wishlist functionality.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Simple rate limiter for AJAX endpoints.
 *
 * @param string $action   Action identifier.
 * @param int    $limit    Max requests allowed.
 * @param int    $window   Time window in seconds.
 * @return bool True if rate limit exceeded.
 */
function starter_is_rate_limited( $action, $limit = 30, $window = 60 ) {
	$ip            = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	$transient_key = 'starter_rl_' . md5( $action . $ip );
	$requests      = get_transient( $transient_key );

	if ( false === $requests ) {
		set_transient( $transient_key, 1, $window );
		return false;
	}

	if ( (int) $requests >= $limit ) {
		return true;
	}

	set_transient( $transient_key, (int) $requests + 1, $window );
	return false;
}

/**
 * AJAX cart quantity update.
 */
function starter_ajax_update_cart_quantity() {
	if ( starter_is_rate_limited( 'update_cart', 30, 60 ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many requests. Please slow down.', 'starter-starter' ) ), 429 );
	}

	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( $_POST['cart_item_key'] ) : '';
	$quantity      = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;

	if ( empty( $cart_item_key ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid cart item.', 'starter-starter' ) ) );
	}

	if ( $quantity <= 0 ) {
		WC()->cart->remove_cart_item( $cart_item_key );
	} else {
		WC()->cart->set_quantity( $cart_item_key, $quantity );
	}

	WC()->cart->calculate_totals();

	$mini_cart = '';
	ob_start();
	woocommerce_mini_cart();
	$mini_cart = ob_get_clean();

	wp_send_json_success( array(
		'cart_count'    => WC()->cart->get_cart_contents_count(),
		'cart_subtotal' => WC()->cart->get_cart_subtotal(),
		'cart_total'    => WC()->cart->get_total(),
		'fragments'     => apply_filters( 'woocommerce_add_to_cart_fragments', array(
			'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
		) ),
	) );
}
add_action( 'wp_ajax_starter_update_cart_quantity', 'starter_ajax_update_cart_quantity' );
add_action( 'wp_ajax_nopriv_starter_update_cart_quantity', 'starter_ajax_update_cart_quantity' );

/**
 * AJAX remove cart item.
 */
function starter_ajax_remove_cart_item() {
	if ( starter_is_rate_limited( 'remove_cart', 30, 60 ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many requests. Please slow down.', 'starter-starter' ) ), 429 );
	}

	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$cart_item_key = isset( $_POST['cart_item_key'] ) ? sanitize_text_field( $_POST['cart_item_key'] ) : '';

	if ( empty( $cart_item_key ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid cart item.', 'starter-starter' ) ) );
	}

	WC()->cart->remove_cart_item( $cart_item_key );
	WC()->cart->calculate_totals();

	$mini_cart = '';
	ob_start();
	woocommerce_mini_cart();
	$mini_cart = ob_get_clean();

	wp_send_json_success( array(
		'cart_count'    => WC()->cart->get_cart_contents_count(),
		'cart_subtotal' => WC()->cart->get_cart_subtotal(),
		'cart_total'    => WC()->cart->get_total(),
		'fragments'     => apply_filters( 'woocommerce_add_to_cart_fragments', array(
			'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
		) ),
	) );
}
add_action( 'wp_ajax_starter_remove_cart_item', 'starter_ajax_remove_cart_item' );
add_action( 'wp_ajax_nopriv_starter_remove_cart_item', 'starter_ajax_remove_cart_item' );

/**
 * AJAX apply coupon.
 */
function starter_ajax_apply_coupon() {
	if ( starter_is_rate_limited( 'apply_coupon', 10, 60 ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many requests. Please slow down.', 'starter-starter' ) ), 429 );
	}

	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$coupon_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( $_POST['coupon_code'] ) : '';

	if ( empty( $coupon_code ) ) {
		wp_send_json_error( array( 'message' => __( 'Please enter a coupon code.', 'starter-starter' ) ) );
	}

	$result = WC()->cart->apply_coupon( $coupon_code );

	if ( $result ) {
		WC()->cart->calculate_totals();
		wp_send_json_success( array(
			'message'    => __( 'Coupon applied successfully.', 'starter-starter' ),
			'cart_total' => WC()->cart->get_total(),
			'discount'   => WC()->cart->get_discount_total(),
		) );
	} else {
		$errors = wc_get_notices( 'error' );
		$message = ! empty( $errors ) ? wp_strip_all_tags( $errors[0]['notice'] ) : __( 'Invalid coupon code.', 'starter-starter' );
		wc_clear_notices();
		wp_send_json_error( array( 'message' => $message ) );
	}
}
add_action( 'wp_ajax_starter_apply_coupon', 'starter_ajax_apply_coupon' );
add_action( 'wp_ajax_nopriv_starter_apply_coupon', 'starter_ajax_apply_coupon' );

/**
 * AJAX quick view product.
 */
function starter_ajax_quick_view() {
	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => __( 'Invalid product.', 'starter-starter' ) ) );
	}

	$product = wc_get_product( $product_id );

	if ( ! $product ) {
		wp_send_json_error( array( 'message' => __( 'Product not found.', 'starter-starter' ) ) );
	}

	$image_id  = $product->get_image_id();
	$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'starter-product-single' ) : wc_placeholder_img_src( 'starter-product-single' );

	$gallery_ids  = $product->get_gallery_image_ids();
	$gallery_urls = array();
	foreach ( $gallery_ids as $gid ) {
		$gallery_urls[] = wp_get_attachment_image_url( $gid, 'starter-product-single' );
	}

	$data = array(
		'id'            => $product->get_id(),
		'name'          => $product->get_name(),
		'permalink'     => $product->get_permalink(),
		'price_html'    => $product->get_price_html(),
		'image'         => $image_url,
		'gallery'       => $gallery_urls,
		'description'   => wp_trim_words( $product->get_short_description(), 30 ),
		'in_stock'      => $product->is_in_stock(),
		'is_variable'   => $product->is_type( 'variable' ),
		'average_rating' => $product->get_average_rating(),
		'review_count'  => $product->get_review_count(),
		'sku'           => $product->get_sku(),
	);

	// For variable products, include attributes.
	if ( $product->is_type( 'variable' ) ) {
		$attributes = array();
		foreach ( $product->get_variation_attributes() as $attr_name => $options ) {
			$attributes[] = array(
				'name'    => wc_attribute_label( $attr_name ),
				'slug'    => $attr_name,
				'options' => $options,
			);
		}
		$data['attributes'] = $attributes;
	}

	wp_send_json_success( $data );
}
add_action( 'wp_ajax_starter_quick_view', 'starter_ajax_quick_view' );
add_action( 'wp_ajax_nopriv_starter_quick_view', 'starter_ajax_quick_view' );

/**
 * AJAX toggle wishlist.
 *
 * Uses user meta for logged-in users and a cookie for guests.
 */
function starter_ajax_toggle_wishlist() {
	if ( starter_is_rate_limited( 'toggle_wishlist', 20, 60 ) ) {
		wp_send_json_error( array( 'message' => __( 'Too many requests. Please slow down.', 'starter-starter' ) ), 429 );
	}

	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => __( 'Invalid product.', 'starter-starter' ) ) );
	}

	$user_id = get_current_user_id();

	if ( $user_id ) {
		$wishlist = get_user_meta( $user_id, '_starter_wishlist', true );
		if ( ! is_array( $wishlist ) ) {
			$wishlist = array();
		}

		if ( in_array( $product_id, $wishlist, true ) ) {
			$wishlist = array_diff( $wishlist, array( $product_id ) );
			$action   = 'removed';
			$message  = __( 'Removed from wishlist.', 'starter-starter' );
		} else {
			$wishlist[] = $product_id;
			$action     = 'added';
			$message    = __( 'Added to wishlist.', 'starter-starter' );
		}

		update_user_meta( $user_id, '_starter_wishlist', array_values( $wishlist ) );
	} else {
		$cookie_name = 'starter_wishlist';
		$wishlist    = isset( $_COOKIE[ $cookie_name ] ) ? json_decode( sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ), true ) : array();

		if ( ! is_array( $wishlist ) ) {
			$wishlist = array();
		}

		if ( in_array( $product_id, $wishlist, true ) ) {
			$wishlist = array_diff( $wishlist, array( $product_id ) );
			$action   = 'removed';
			$message  = __( 'Removed from wishlist.', 'starter-starter' );
		} else {
			$wishlist[] = $product_id;
			$action     = 'added';
			$message    = __( 'Added to wishlist.', 'starter-starter' );
		}

		$wishlist = array_values( $wishlist );
		setcookie( $cookie_name, wp_json_encode( $wishlist ), time() + ( 30 * DAY_IN_SECONDS ), COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	}

	wp_send_json_success( array(
		'action'         => $action,
		'message'        => $message,
		'wishlist_count' => count( $wishlist ),
	) );
}
add_action( 'wp_ajax_starter_toggle_wishlist', 'starter_ajax_toggle_wishlist' );
add_action( 'wp_ajax_nopriv_starter_toggle_wishlist', 'starter_ajax_toggle_wishlist' );

/**
 * Get user's wishlist product IDs.
 */
function starter_get_wishlist() {
	$user_id = get_current_user_id();

	if ( $user_id ) {
		$wishlist = get_user_meta( $user_id, '_starter_wishlist', true );
	} else {
		$cookie_name = 'starter_wishlist';
		$wishlist    = isset( $_COOKIE[ $cookie_name ] ) ? json_decode( sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) ), true ) : array();
	}

	return is_array( $wishlist ) ? $wishlist : array();
}

/**
 * Check if a product is in the wishlist.
 */
function starter_is_in_wishlist( $product_id ) {
	$wishlist = starter_get_wishlist();
	return in_array( (int) $product_id, array_map( 'intval', $wishlist ), true );
}
