<?php
/**
 * Automatic WordPress & WooCommerce configuration.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Auto_Config {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Configure core WordPress settings.
     */
    public function configure_wordpress() {
        // Permalinks.
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure( '/%postname%/' );
        $wp_rewrite->flush_rules();

        // Timezone.
        $country = get_option( 'woocommerce_default_country', 'US:CA' );
        $country_code = explode( ':', $country )[0];
        $timezone_map = array(
            'US' => 'America/New_York',
            'GB' => 'Europe/London',
            'DE' => 'Europe/Berlin',
            'FR' => 'Europe/Paris',
            'IT' => 'Europe/Rome',
            'ES' => 'Europe/Madrid',
            'AU' => 'Australia/Sydney',
            'CA' => 'America/Toronto',
            'JP' => 'Asia/Tokyo',
            'BR' => 'America/Sao_Paulo',
        );
        $timezone = isset( $timezone_map[ $country_code ] ) ? $timezone_map[ $country_code ] : 'UTC';
        update_option( 'timezone_string', $timezone );

        // Date/time format.
        update_option( 'date_format', 'F j, Y' );
        update_option( 'time_format', 'g:i a' );

        // Search engine visibility (development mode).
        update_option( 'blog_public', '0' );

        // Comments off by default.
        update_option( 'default_comment_status', 'closed' );
        update_option( 'default_ping_status', 'closed' );

        // Media sizes optimized for e-commerce.
        update_option( 'thumbnail_size_w', 300 );
        update_option( 'thumbnail_size_h', 300 );
        update_option( 'thumbnail_crop', 1 );
        update_option( 'medium_size_w', 600 );
        update_option( 'medium_size_h', 600 );
        update_option( 'large_size_w', 1200 );
        update_option( 'large_size_h', 1200 );
    }

    /**
     * Create essential pages.
     */
    public function create_essential_pages() {
        $pages = array(
            'home'           => array(
                'title'   => 'Home',
                'content' => $this->get_homepage_content(),
            ),
            'shop'           => array(
                'title'   => 'Shop',
                'content' => '',
            ),
            'cart'           => array(
                'title'   => 'Cart',
                'content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
            ),
            'checkout'       => array(
                'title'   => 'Checkout',
                'content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
            ),
            'my-account'     => array(
                'title'   => 'My Account',
                'content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->',
            ),
            'about'          => array(
                'title'   => 'About Us',
                'content' => $this->get_about_content(),
            ),
            'contact'        => array(
                'title'   => 'Contact',
                'content' => $this->get_contact_content(),
            ),
            'privacy-policy' => array(
                'title'   => 'Privacy Policy',
                'content' => $this->get_privacy_content(),
            ),
            'terms'          => array(
                'title'   => 'Terms & Conditions',
                'content' => $this->get_terms_content(),
            ),
            'faq'            => array(
                'title'   => 'FAQ',
                'content' => $this->get_faq_content(),
            ),
        );

        $page_ids = array();

        foreach ( $pages as $slug => $page ) {
            $existing = get_page_by_path( $slug );

            if ( $existing ) {
                $page_ids[ $slug ] = $existing->ID;
                continue;
            }

            $page_id = wp_insert_post( array(
                'post_title'   => $page['title'],
                'post_name'    => $slug,
                'post_content' => $page['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ) );

            if ( ! is_wp_error( $page_id ) ) {
                $page_ids[ $slug ] = $page_id;
            }
        }

        // Set static homepage.
        if ( isset( $page_ids['home'] ) ) {
            update_option( 'show_on_front', 'page' );
            update_option( 'page_on_front', $page_ids['home'] );
        }

        // Create a blog page.
        $blog_page = get_page_by_path( 'blog' );
        if ( ! $blog_page ) {
            $blog_id = wp_insert_post( array(
                'post_title'  => 'Blog',
                'post_name'   => 'blog',
                'post_content' => '',
                'post_status' => 'publish',
                'post_type'   => 'page',
            ) );
            if ( ! is_wp_error( $blog_id ) ) {
                update_option( 'page_for_posts', $blog_id );
                $page_ids['blog'] = $blog_id;
            }
        } else {
            update_option( 'page_for_posts', $blog_page->ID );
            $page_ids['blog'] = $blog_page->ID;
        }

        // Assign WooCommerce pages.
        if ( isset( $page_ids['shop'] ) ) {
            update_option( 'woocommerce_shop_page_id', $page_ids['shop'] );
        }
        if ( isset( $page_ids['cart'] ) ) {
            update_option( 'woocommerce_cart_page_id', $page_ids['cart'] );
        }
        if ( isset( $page_ids['checkout'] ) ) {
            update_option( 'woocommerce_checkout_page_id', $page_ids['checkout'] );
        }
        if ( isset( $page_ids['my-account'] ) ) {
            update_option( 'woocommerce_myaccount_page_id', $page_ids['my-account'] );
        }
        if ( isset( $page_ids['terms'] ) ) {
            update_option( 'woocommerce_terms_page_id', $page_ids['terms'] );
        }

        update_option( 'starter_page_ids', $page_ids );

        return $page_ids;
    }

    /**
     * Create navigation menus.
     */
    public function create_menus() {
        $page_ids = get_option( 'starter_page_ids', array() );

        // Primary menu.
        $menu_name = 'Main Menu';
        $menu_exists = wp_get_nav_menu_object( $menu_name );

        if ( $menu_exists ) {
            return;
        }

        $menu_id = wp_create_nav_menu( $menu_name );

        if ( is_wp_error( $menu_id ) ) {
            return;
        }

        $menu_items = array(
            'Home'    => 'home',
            'Shop'    => 'shop',
            'About'   => 'about',
            'Blog'    => 'blog',
            'Contact' => 'contact',
            'FAQ'     => 'faq',
        );

        $position = 0;
        foreach ( $menu_items as $title => $slug ) {
            $page_id = isset( $page_ids[ $slug ] ) ? $page_ids[ $slug ] : 0;
            if ( ! $page_id ) {
                $page = get_page_by_path( $slug );
                $page_id = $page ? $page->ID : 0;
            }
            if ( $page_id ) {
                wp_update_nav_menu_item( $menu_id, 0, array(
                    'menu-item-title'     => $title,
                    'menu-item-object-id' => $page_id,
                    'menu-item-object'    => 'page',
                    'menu-item-type'      => 'post_type',
                    'menu-item-status'    => 'publish',
                    'menu-item-position'  => $position++,
                ) );
            }
        }

        // Assign menu to theme location.
        $locations = get_theme_mod( 'nav_menu_locations', array() );
        $locations['primary']  = $menu_id;
        $locations['main-menu'] = $menu_id;
        set_theme_mod( 'nav_menu_locations', $locations );

        // Footer menu.
        $footer_menu_id = wp_create_nav_menu( 'Footer Menu' );
        if ( ! is_wp_error( $footer_menu_id ) ) {
            $footer_items = array(
                'About'           => 'about',
                'Contact'         => 'contact',
                'Privacy Policy'  => 'privacy-policy',
                'Terms'           => 'terms',
            );

            $position = 0;
            foreach ( $footer_items as $title => $slug ) {
                $page_id = isset( $page_ids[ $slug ] ) ? $page_ids[ $slug ] : 0;
                if ( ! $page_id ) {
                    $page = get_page_by_path( $slug );
                    $page_id = $page ? $page->ID : 0;
                }
                if ( $page_id ) {
                    wp_update_nav_menu_item( $footer_menu_id, 0, array(
                        'menu-item-title'     => $title,
                        'menu-item-object-id' => $page_id,
                        'menu-item-object'    => 'page',
                        'menu-item-type'      => 'post_type',
                        'menu-item-status'    => 'publish',
                        'menu-item-position'  => $position++,
                    ) );
                }
            }

            $locations['footer']      = $footer_menu_id;
            $locations['footer-menu'] = $footer_menu_id;
            set_theme_mod( 'nav_menu_locations', $locations );
        }
    }

    /**
     * Configure WooCommerce settings.
     */
    public function configure_woocommerce( $store_type = 'general' ) {
        // General.
        update_option( 'woocommerce_enable_guest_checkout', 'yes' );
        update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
        update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
        update_option( 'woocommerce_registration_generate_password', 'yes' );

        // Catalog.
        update_option( 'woocommerce_shop_page_display', '' );
        update_option( 'woocommerce_category_archive_display', '' );
        update_option( 'woocommerce_default_catalog_orderby', 'date' );

        // Products per page.
        update_option( 'woocommerce_catalog_rows', 4 );
        update_option( 'woocommerce_catalog_columns', 3 );

        // Inventory.
        update_option( 'woocommerce_manage_stock', 'yes' );
        update_option( 'woocommerce_hold_stock_minutes', '60' );
        update_option( 'woocommerce_notify_low_stock_amount', '5' );
        update_option( 'woocommerce_notify_no_stock_amount', '0' );
        update_option( 'woocommerce_stock_format', '' );

        // Tax.
        update_option( 'woocommerce_calc_taxes', 'yes' );
        update_option( 'woocommerce_prices_include_tax', 'no' );
        update_option( 'woocommerce_tax_based_on', 'shipping' );
        update_option( 'woocommerce_tax_display_shop', 'excl' );
        update_option( 'woocommerce_tax_display_cart', 'excl' );

        // Checkout.
        update_option( 'woocommerce_checkout_company_field', 'optional' );
        update_option( 'woocommerce_checkout_phone_field', 'required' );

        // Emails.
        update_option( 'woocommerce_email_from_name', get_option( 'blogname' ) );
        update_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );

        // Product images based on store type.
        $image_sizes = array(
            'fashion'     => array( 'single' => 800, 'thumbnail' => 400, 'gallery' => 200 ),
            'electronics' => array( 'single' => 800, 'thumbnail' => 400, 'gallery' => 200 ),
            'food'        => array( 'single' => 600, 'thumbnail' => 300, 'gallery' => 150 ),
            'beauty'      => array( 'single' => 800, 'thumbnail' => 400, 'gallery' => 200 ),
            'general'     => array( 'single' => 800, 'thumbnail' => 400, 'gallery' => 200 ),
        );

        $sizes = isset( $image_sizes[ $store_type ] ) ? $image_sizes[ $store_type ] : $image_sizes['general'];

        update_option( 'woocommerce_single_image_width', $sizes['single'] );
        update_option( 'woocommerce_thumbnail_image_width', $sizes['thumbnail'] );
    }

    /**
     * Homepage content.
     */
    private function get_homepage_content() {
        return '<!-- wp:group {"align":"full","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull">

<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="has-text-align-center">Welcome to Our Store</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Discover our curated collection of premium products, designed for quality and style.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/shop/">Shop Now</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->

<!-- wp:spacer {"height":"40px"} -->
<div style="height:40px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="has-text-align-center">Featured Products</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[products limit="4" columns="4" visibility="featured"]
<!-- /wp:shortcode -->

<!-- wp:spacer {"height":"40px"} -->
<div style="height:40px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="has-text-align-center">New Arrivals</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[products limit="4" columns="4" orderby="date" order="DESC"]
<!-- /wp:shortcode -->

<!-- wp:spacer {"height":"40px"} -->
<div style="height:40px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="has-text-align-center">On Sale</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[products limit="4" columns="4" on_sale="true"]
<!-- /wp:shortcode -->

</div>
<!-- /wp:group -->';
    }

    /**
     * About page content.
     */
    private function get_about_content() {
        return '<!-- wp:heading {"level":1} -->
<h1>About Us</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We are passionate about bringing you the best products at great prices. Our mission is to provide a seamless shopping experience with curated collections that meet the highest standards of quality.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Our Story</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Founded with a simple idea: make quality products accessible to everyone. We carefully select each item in our store, ensuring it meets our standards for design, durability, and value.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Why Choose Us</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul>
<li>Curated selection of premium products</li>
<li>Fast, reliable shipping</li>
<li>30-day hassle-free returns</li>
<li>Dedicated customer support</li>
<li>Secure payment processing</li>
</ul>
<!-- /wp:list -->';
    }

    /**
     * Contact page content.
     */
    private function get_contact_content() {
        return '<!-- wp:heading {"level":1} -->
<h1>Contact Us</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We would love to hear from you. Whether you have a question about products, orders, or anything else, our team is ready to help.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Get in Touch</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><strong>Email:</strong> ' . get_option( 'admin_email' ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>Hours:</strong> Monday - Friday, 9am - 5pm</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>We typically respond within 24 hours.</p>
<!-- /wp:paragraph -->';
    }

    /**
     * Privacy policy content.
     */
    private function get_privacy_content() {
        return '<!-- wp:heading {"level":1} -->
<h1>Privacy Policy</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Your privacy is important to us. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website and make purchases.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Information We Collect</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We collect information you provide directly to us, such as when you create an account, make a purchase, subscribe to our newsletter, or contact us. This may include your name, email address, postal address, phone number, and payment information.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>How We Use Your Information</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We use the information we collect to process transactions, send order confirmations, respond to your questions, and improve our services. We do not sell your personal information to third parties.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Data Security</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We implement appropriate security measures to protect your personal information. All payment transactions are processed through secure, encrypted channels.</p>
<!-- /wp:paragraph -->';
    }

    /**
     * Terms and conditions content.
     */
    private function get_terms_content() {
        return '<!-- wp:heading {"level":1} -->
<h1>Terms &amp; Conditions</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Please read these terms and conditions carefully before using our website or making a purchase.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Orders &amp; Payments</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>All orders are subject to availability. We reserve the right to refuse or cancel any order. Payment must be received before order processing begins.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Shipping &amp; Delivery</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Delivery times are estimates and not guaranteed. We are not responsible for delays caused by shipping carriers or customs processing.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Returns &amp; Refunds</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We offer a 30-day return policy on most items. Products must be returned in their original condition. Refunds will be processed within 5-10 business days after we receive the returned item.</p>
<!-- /wp:paragraph -->';
    }

    /**
     * FAQ content.
     */
    private function get_faq_content() {
        return '<!-- wp:heading {"level":1} -->
<h1>Frequently Asked Questions</h1>
<!-- /wp:heading -->

<!-- wp:heading {"level":3} -->
<h3>How long does shipping take?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Standard shipping takes 3-7 business days. Express shipping (where available) takes 1-3 business days.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>What is your return policy?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We offer a 30-day return policy on most items. Products must be in their original, unused condition with all tags attached.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>Do you ship internationally?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Currently we ship within our domestic region. We are working on expanding our shipping options to more countries.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>How can I track my order?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Once your order ships, you will receive a tracking number via email. You can also check your order status in your account dashboard.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>What payment methods do you accept?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We accept all major credit cards, PayPal, and other payment methods available at checkout.</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3>How do I contact customer support?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>You can reach us via our Contact page or by emailing us directly. We respond within 24 hours on business days.</p>
<!-- /wp:paragraph -->';
    }
}
