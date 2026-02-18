<?php
/**
 * WooCommerce Setup & Integration
 *
 * Theme support, hooks, filters, and customizations for WooCommerce.
 *
 * @package Starter_Starter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce Theme Support
 */
function starter_woocommerce_support() {
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 450,
		'gallery_thumbnail_image_width' => 150,
		'single_image_width' => 600,
		'product_grid' => array(
			'default_rows'    => 4,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 3,
			'min_columns'     => 1,
			'max_columns'     => 4,
		),
	) );

	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'starter_woocommerce_support' );

/**
 * Remove default WooCommerce styles and enqueue custom ones.
 */
function starter_woocommerce_scripts() {
	// Remove default WooCommerce styles.
	add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

	// Enqueue custom WooCommerce stylesheet.
	wp_enqueue_style(
		'starter-woocommerce',
		get_template_directory_uri() . '/assets/css/woocommerce.css',
		array(),
		wp_get_theme()->get( 'Version' )
	);

	// Enqueue custom WooCommerce scripts.
	wp_enqueue_script(
		'starter-woocommerce',
		get_template_directory_uri() . '/assets/js/woocommerce.js',
		array( 'jquery' ),
		wp_get_theme()->get( 'Version' ),
		true
	);

	wp_localize_script( 'starter-woocommerce', 'starterWoo', array(
		'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
		'nonce'        => wp_create_nonce( 'starter_woo_nonce' ),
		'cartUrl'      => wc_get_cart_url(),
		'checkoutUrl'  => wc_get_checkout_url(),
		'i18n'         => array(
			'addedToCart'  => __( 'Added to cart', 'starter-starter' ),
			'viewCart'     => __( 'View cart', 'starter-starter' ),
			'loading'      => __( 'Loading...', 'starter-starter' ),
			'quickView'    => __( 'Quick View', 'starter-starter' ),
			'addToCart'    => __( 'Add to cart', 'starter-starter' ),
			'outOfStock'   => __( 'Out of stock', 'starter-starter' ),
		),
	) );
}
add_action( 'wp_enqueue_scripts', 'starter_woocommerce_scripts' );

/**
 * Remove default WooCommerce wrapper.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

/**
 * Custom wrapper for WooCommerce content.
 */
function starter_woocommerce_wrapper_before() {
	echo '<main id="primary" class="site-main woocommerce-main">';
	echo '<div class="container">';
}
add_action( 'woocommerce_before_main_content', 'starter_woocommerce_wrapper_before' );

function starter_woocommerce_wrapper_after() {
	echo '</div>';
	echo '</main>';
}
add_action( 'woocommerce_after_main_content', 'starter_woocommerce_wrapper_after' );

/**
 * Remove default WooCommerce sidebar.
 */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Product badges: sale percentage, new, featured.
 */
function starter_product_badges() {
	global $product;

	if ( ! $product ) {
		return;
	}

	echo '<div class="product-badges">';

	// Sale badge with percentage.
	if ( $product->is_on_sale() ) {
		$percentage = '';
		if ( $product->is_type( 'simple' ) || $product->is_type( 'external' ) ) {
			$regular = (float) $product->get_regular_price();
			$sale    = (float) $product->get_sale_price();
			if ( $regular > 0 ) {
				$percentage = round( ( ( $regular - $sale ) / $regular ) * 100 );
			}
		} elseif ( $product->is_type( 'variable' ) ) {
			$percentages = array();
			$prices      = $product->get_variation_prices();
			foreach ( $prices['price'] as $key => $price ) {
				if ( isset( $prices['regular_price'][ $key ] ) && $prices['regular_price'][ $key ] !== $price ) {
					$regular = (float) $prices['regular_price'][ $key ];
					if ( $regular > 0 ) {
						$percentages[] = round( ( ( $regular - (float) $price ) / $regular ) * 100 );
					}
				}
			}
			if ( ! empty( $percentages ) ) {
				$percentage = max( $percentages );
			}
		}

		if ( $percentage ) {
			echo '<span class="badge badge--sale">-' . esc_html( $percentage ) . '%</span>';
		} else {
			echo '<span class="badge badge--sale">' . esc_html__( 'Sale', 'starter-starter' ) . '</span>';
		}
	}

	// New badge (products created within last 30 days).
	$created   = get_the_date( 'U', $product->get_id() );
	$threshold = strtotime( '-30 days' );
	if ( $created > $threshold ) {
		echo '<span class="badge badge--new">' . esc_html__( 'New', 'starter-starter' ) . '</span>';
	}

	// Featured badge.
	if ( $product->is_featured() ) {
		echo '<span class="badge badge--featured">' . esc_html__( 'Hot', 'starter-starter' ) . '</span>';
	}

	echo '</div>';
}
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', 'starter_product_badges', 10 );

/**
 * Related products configuration.
 */
function starter_related_products_args( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'starter_related_products_args' );

/**
 * Upsells configuration.
 */
function starter_upsell_display_args( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}
add_filter( 'woocommerce_upsell_display_args', 'starter_upsell_display_args' );

/**
 * Ajax add to cart for single product pages.
 */
function starter_ajax_add_to_cart() {
	check_ajax_referer( 'starter_woo_nonce', 'nonce' );

	$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$quantity     = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
	$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$variations   = isset( $_POST['variations'] ) ? array_map( 'sanitize_text_field', (array) $_POST['variations'] ) : array();

	if ( ! $product_id ) {
		wp_send_json_error( array( 'message' => __( 'Invalid product.', 'starter-starter' ) ) );
	}

	if ( $variation_id ) {
		$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variations );
	} else {
		$added = WC()->cart->add_to_cart( $product_id, $quantity );
	}

	if ( $added ) {
		do_action( 'woocommerce_ajax_added_to_cart', $product_id );

		$mini_cart = '';
		ob_start();
		woocommerce_mini_cart();
		$mini_cart = ob_get_clean();

		wp_send_json_success( array(
			'fragments'  => apply_filters( 'woocommerce_add_to_cart_fragments', array(
				'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
			) ),
			'cart_hash'  => WC()->cart->get_cart_hash(),
			'cart_count' => WC()->cart->get_cart_contents_count(),
		) );
	} else {
		wp_send_json_error( array(
			'message' => __( 'Could not add item to cart.', 'starter-starter' ),
		) );
	}
}
add_action( 'wp_ajax_starter_add_to_cart', 'starter_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_starter_add_to_cart', 'starter_ajax_add_to_cart' );

/**
 * Mini cart fragment for header cart icon.
 */
function starter_cart_link_fragment( $fragments ) {
	ob_start();
	starter_header_cart_count();
	$fragments['span.header-cart-count'] = ob_get_clean();

	// Also update the core theme's .cart-count element.
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['span.cart-count'] = '<span class="cart-count">' . esc_html( $count ) . '</span>';

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'starter_cart_link_fragment' );

/**
 * Header cart count output.
 */
function starter_header_cart_count() {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	echo '<span class="header-cart-count" data-count="' . esc_attr( $count ) . '">' . esc_html( $count ) . '</span>';
}

/**
 * Header mini cart display.
 */
function starter_header_cart() {
	?>
	<div class="header-cart">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="header-cart__link" aria-label="<?php esc_attr_e( 'Shopping cart', 'starter-starter' ); ?>">
			<svg class="header-cart__icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
				<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
				<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
			</svg>
			<?php starter_header_cart_count(); ?>
		</a>
		<div class="header-cart__dropdown">
			<div class="widget_shopping_cart_content">
				<?php woocommerce_mini_cart(); ?>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Custom product tabs.
 */
function starter_product_tabs( $tabs ) {
	// Reorder tabs.
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['priority'] = 10;
	}
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['priority'] = 20;
	}
	if ( isset( $tabs['reviews'] ) ) {
		$tabs['reviews']['priority'] = 30;
	}

	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'starter_product_tabs' );

/**
 * Customize number of products per page.
 */
function starter_products_per_page( $cols ) {
	return 12;
}
add_filter( 'loop_shop_per_page', 'starter_products_per_page' );

/**
 * Customize number of product columns.
 */
function starter_loop_columns() {
	return 3;
}
add_filter( 'loop_shop_columns', 'starter_loop_columns' );

/**
 * Disable default WooCommerce breadcrumbs (theme handles its own).
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

/**
 * Custom breadcrumbs for WooCommerce.
 */
function starter_woocommerce_breadcrumbs() {
	$args = array(
		'delimiter'   => '<span class="breadcrumb-separator">/</span>',
		'wrap_before' => '<nav class="woocommerce-breadcrumb breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'starter-starter' ) . '">',
		'wrap_after'  => '</nav>',
		'before'      => '<span class="breadcrumb-item">',
		'after'       => '</span>',
		'home'        => __( 'Home', 'starter-starter' ),
	);
	woocommerce_breadcrumb( $args );
}

/**
 * Add custom image sizes for products.
 */
function starter_woocommerce_image_sizes() {
	add_image_size( 'starter-product-card', 450, 450, true );
	add_image_size( 'starter-product-single', 600, 600, true );
	add_image_size( 'starter-product-gallery', 150, 150, true );
}
add_action( 'after_setup_theme', 'starter_woocommerce_image_sizes' );

/**
 * Ensure cart fragments are loaded.
 */
function starter_cart_fragments_script() {
	if ( function_exists( 'is_woocommerce' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}
add_action( 'wp_enqueue_scripts', 'starter_cart_fragments_script' );

/**
 * Add body classes for WooCommerce pages.
 */
function starter_woocommerce_body_class( $classes ) {
	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		$classes[] = 'starter-woocommerce';
	}
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$classes[] = 'starter-cart';
	}
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$classes[] = 'starter-checkout';
	}
	return $classes;
}
add_filter( 'body_class', 'starter_woocommerce_body_class' );

/**
 * Change number of cross-sells displayed on cart page.
 */
function starter_cross_sells_limit( $limit ) {
	return 4;
}
add_filter( 'woocommerce_cross_sells_total', 'starter_cross_sells_limit' );

function starter_cross_sells_columns( $columns ) {
	return 4;
}
add_filter( 'woocommerce_cross_sells_columns', 'starter_cross_sells_columns' );

/**
 * Empty cart message with CTA.
 */
function starter_empty_cart_message() {
	?>
	<div class="cart-empty-wrapper">
		<svg class="cart-empty-icon" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
			<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
			<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
		</svg>
		<p class="cart-empty-text"><?php esc_html_e( 'Your cart is currently empty.', 'starter-starter' ); ?></p>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn btn--primary">
			<?php esc_html_e( 'Start Shopping', 'starter-starter' ); ?>
		</a>
	</div>
	<?php
}
