<?php
/**
 * Starter starter functions and definitions.
 *
 * @package Starter_Starter
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STARTER_STARTER_VERSION', '1.0.0' );
define( 'STARTER_STARTER_DIR', get_template_directory() );
define( 'STARTER_STARTER_URI', get_template_directory_uri() );

/**
 * Theme Setup
 */
function starter_starter_setup() {
	load_theme_textdomain( 'starter-starter', STARTER_STARTER_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array(
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
		'style',
		'script',
	) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'custom-logo', array(
		'height'      => 100,
		'width'       => 300,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'custom-background', array(
		'default-color' => 'ffffff',
	) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );

	// WooCommerce support.
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 400,
		'gallery_thumbnail_image_width' => 100,
		'single_image_width' => 600,
		'product_grid' => array(
			'default_rows'    => 3,
			'min_rows'        => 1,
			'default_columns' => 4,
			'min_columns'     => 1,
			'max_columns'     => 6,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	// Image sizes.
	set_post_thumbnail_size( 800, 600, true );
	add_image_size( 'starter-hero', 1920, 800, true );
	add_image_size( 'starter-card', 600, 600, true );
	add_image_size( 'starter-category', 600, 750, true );

	// Menus.
	register_nav_menus( array(
		'primary' => esc_html__( 'Primary Menu', 'starter-starter' ),
		'mobile'  => esc_html__( 'Mobile Menu', 'starter-starter' ),
		'footer'  => esc_html__( 'Footer Menu', 'starter-starter' ),
	) );
}
add_action( 'after_setup_theme', 'starter_starter_setup' );

/**
 * Set content width.
 */
function starter_starter_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'starter_starter_content_width', 1200 );
}
add_action( 'after_setup_theme', 'starter_starter_content_width', 0 );

/**
 * Register widget areas.
 */
function starter_starter_widgets_init() {
	register_sidebar( array(
		'name'          => esc_html__( 'Blog Sidebar', 'starter-starter' ),
		'id'            => 'sidebar-blog',
		'description'   => esc_html__( 'Widgets for the blog sidebar.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Shop Sidebar', 'starter-starter' ),
		'id'            => 'sidebar-shop',
		'description'   => esc_html__( 'Widgets for the shop sidebar.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Footer Column 1', 'starter-starter' ),
		'id'            => 'footer-1',
		'description'   => esc_html__( 'First footer widget area.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Footer Column 2', 'starter-starter' ),
		'id'            => 'footer-2',
		'description'   => esc_html__( 'Second footer widget area.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Footer Column 3', 'starter-starter' ),
		'id'            => 'footer-3',
		'description'   => esc_html__( 'Third footer widget area.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );

	register_sidebar( array(
		'name'          => esc_html__( 'Footer Column 4', 'starter-starter' ),
		'id'            => 'footer-4',
		'description'   => esc_html__( 'Fourth footer widget area.', 'starter-starter' ),
		'before_widget' => '<div id="%1$s" class="widget %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h4 class="widget-title">',
		'after_title'   => '</h4>',
	) );
}
add_action( 'widgets_init', 'starter_starter_widgets_init' );

/**
 * Enqueue styles and scripts.
 */
function starter_starter_scripts() {
	// Google Fonts.
	wp_enqueue_style(
		'starter-starter-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	// Main stylesheet.
	wp_enqueue_style(
		'starter-starter-style',
		get_stylesheet_uri(),
		array(),
		STARTER_STARTER_VERSION
	);

	// Theme JavaScript.
	wp_enqueue_script(
		'starter-starter-main',
		STARTER_STARTER_URI . '/assets/js/main.js',
		array(),
		STARTER_STARTER_VERSION,
		true
	);

	// Pass data to JS.
	wp_localize_script( 'starter-starter-main', 'starterStarterData', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'starter_starter_nonce' ),
	) );

	// Comment reply script.
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'starter_starter_scripts' );

/**
 * Customizer settings.
 */
function starter_starter_customize_register( $wp_customize ) {
	// Hero Section.
	$wp_customize->add_section( 'starter_hero', array(
		'title'    => esc_html__( 'Hero Section', 'starter-starter' ),
		'priority' => 30,
	) );

	$wp_customize->add_setting( 'hero_title', array(
		'default'           => esc_html__( 'Discover Our Latest Collection', 'starter-starter' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'hero_title', array(
		'label'   => esc_html__( 'Hero Title', 'starter-starter' ),
		'section' => 'starter_hero',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'hero_highlight', array(
		'default'           => esc_html__( 'Collection', 'starter-starter' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'hero_highlight', array(
		'label'       => esc_html__( 'Highlighted Word', 'starter-starter' ),
		'description' => esc_html__( 'This word will be displayed in accent color.', 'starter-starter' ),
		'section'     => 'starter_hero',
		'type'        => 'text',
	) );

	$wp_customize->add_setting( 'hero_text', array(
		'default'           => esc_html__( 'Explore our curated selection of premium products crafted with quality and style in mind.', 'starter-starter' ),
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'hero_text', array(
		'label'   => esc_html__( 'Hero Description', 'starter-starter' ),
		'section' => 'starter_hero',
		'type'    => 'textarea',
	) );

	$wp_customize->add_setting( 'hero_btn_text', array(
		'default'           => esc_html__( 'Shop Now', 'starter-starter' ),
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'hero_btn_text', array(
		'label'   => esc_html__( 'Primary Button Text', 'starter-starter' ),
		'section' => 'starter_hero',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'hero_btn_url', array(
		'default'           => '#',
		'sanitize_callback' => 'esc_url_raw',
	) );
	$wp_customize->add_control( 'hero_btn_url', array(
		'label'   => esc_html__( 'Primary Button URL', 'starter-starter' ),
		'section' => 'starter_hero',
		'type'    => 'url',
	) );

	// Contact Info.
	$wp_customize->add_section( 'starter_contact', array(
		'title'    => esc_html__( 'Contact Information', 'starter-starter' ),
		'priority' => 35,
	) );

	$wp_customize->add_setting( 'contact_phone', array(
		'default'           => '+1 (555) 123-4567',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'contact_phone', array(
		'label'   => esc_html__( 'Phone Number', 'starter-starter' ),
		'section' => 'starter_contact',
		'type'    => 'text',
	) );

	$wp_customize->add_setting( 'contact_email', array(
		'default'           => 'info@starter.dev',
		'sanitize_callback' => 'sanitize_email',
	) );
	$wp_customize->add_control( 'contact_email', array(
		'label'   => esc_html__( 'Email Address', 'starter-starter' ),
		'section' => 'starter_contact',
		'type'    => 'email',
	) );

	$wp_customize->add_setting( 'contact_address', array(
		'default'           => '123 Commerce Street, New York, NY 10001',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'contact_address', array(
		'label'   => esc_html__( 'Address', 'starter-starter' ),
		'section' => 'starter_contact',
		'type'    => 'text',
	) );

	// Social Links.
	$wp_customize->add_section( 'starter_social', array(
		'title'    => esc_html__( 'Social Links', 'starter-starter' ),
		'priority' => 36,
	) );

	$socials = array( 'facebook', 'instagram', 'twitter', 'pinterest', 'youtube' );
	foreach ( $socials as $social ) {
		$wp_customize->add_setting( 'social_' . $social, array(
			'default'           => '#',
			'sanitize_callback' => 'esc_url_raw',
		) );
		$wp_customize->add_control( 'social_' . $social, array(
			'label'   => ucfirst( $social ) . ' URL',
			'section' => 'starter_social',
			'type'    => 'url',
		) );
	}

	// Footer.
	$wp_customize->add_section( 'starter_footer', array(
		'title'    => esc_html__( 'Footer Settings', 'starter-starter' ),
		'priority' => 37,
	) );

	$wp_customize->add_setting( 'footer_about', array(
		'default'           => esc_html__( 'We offer premium quality products with exceptional customer service. Your satisfaction is our priority.', 'starter-starter' ),
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	$wp_customize->add_control( 'footer_about', array(
		'label'   => esc_html__( 'Footer About Text', 'starter-starter' ),
		'section' => 'starter_footer',
		'type'    => 'textarea',
	) );

	$wp_customize->add_setting( 'footer_copyright', array(
		'default'           => '',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	$wp_customize->add_control( 'footer_copyright', array(
		'label'       => esc_html__( 'Copyright Text', 'starter-starter' ),
		'description' => esc_html__( 'Leave blank for default.', 'starter-starter' ),
		'section'     => 'starter_footer',
		'type'        => 'text',
	) );
}
add_action( 'customize_register', 'starter_starter_customize_register' );

/**
 * WooCommerce cart fragment for AJAX cart update.
 */
function starter_starter_cart_count_fragment( $fragments ) {
	if ( function_exists( 'WC' ) ) {
		$count = WC()->cart->get_cart_contents_count();
		$fragments['.cart-count'] = '<span class="cart-count">' . esc_html( $count ) . '</span>';
	}
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'starter_starter_cart_count_fragment' );

/**
 * Custom excerpt length.
 */
function starter_starter_excerpt_length( $length ) {
	return 20;
}
add_filter( 'excerpt_length', 'starter_starter_excerpt_length' );

/**
 * Custom excerpt more.
 */
function starter_starter_excerpt_more( $more ) {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'starter_starter_excerpt_more' );

/**
 * Add body classes.
 */
function starter_starter_body_classes( $classes ) {
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	if ( is_singular() && ! is_front_page() ) {
		$classes[] = 'has-sidebar';
	}

	if ( class_exists( 'WooCommerce' ) ) {
		$classes[] = 'has-woocommerce';
	}

	return $classes;
}
add_filter( 'body_class', 'starter_starter_body_classes' );

/**
 * Pingback header.
 */
function starter_starter_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'starter_starter_pingback_header' );

/**
 * Include template parts and additional files.
 */
require_once STARTER_STARTER_DIR . '/inc/template-tags.php';

// WooCommerce integration.
if ( class_exists( 'WooCommerce' ) ) {
	require_once STARTER_STARTER_DIR . '/inc/woocommerce-setup.php';
	require_once STARTER_STARTER_DIR . '/inc/ajax-handlers.php';
}
