<?php
/**
 * Demo content generator.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Demo_Content {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Import all demo content.
     *
     * @param string $store_type Store type.
     * @return array Summary of imported content.
     */
    public function import_all( $store_type = 'general' ) {
        $results = array();

        $results['categories'] = $this->create_categories( $store_type );
        $results['products']   = $this->create_products( $store_type );
        $results['posts']      = $this->create_blog_posts();

        update_option( 'starter_demo_imported', true );

        return $results;
    }

    /**
     * Create product categories.
     */
    private function create_categories( $store_type ) {
        $category_sets = array(
            'fashion' => array(
                'Men'          => 'Shop our collection of men\'s fashion.',
                'Women'        => 'Discover the latest women\'s styles.',
                'Accessories'  => 'Complete your look with our accessories.',
                'New Arrivals' => 'Just dropped. Be the first to shop.',
                'Sale'         => 'Great styles at reduced prices.',
            ),
            'electronics' => array(
                'Smartphones'  => 'Latest smartphones and mobile devices.',
                'Laptops'      => 'Powerful laptops for work and play.',
                'Audio'        => 'Headphones, speakers, and audio gear.',
                'Accessories'  => 'Cables, cases, and tech accessories.',
                'Sale'         => 'Tech deals you don\'t want to miss.',
            ),
            'food' => array(
                'Fresh'        => 'Farm-fresh produce and ingredients.',
                'Pantry'       => 'Everyday pantry essentials.',
                'Beverages'    => 'Drinks and refreshments.',
                'Snacks'       => 'Delicious snacks for any occasion.',
                'Specials'     => 'Limited-time offers and bundles.',
            ),
            'beauty' => array(
                'Skincare'     => 'Nourish and protect your skin.',
                'Makeup'       => 'Express yourself with our makeup line.',
                'Haircare'     => 'Professional haircare products.',
                'Fragrance'    => 'Signature scents for every mood.',
                'Sale'         => 'Beauty deals and value sets.',
            ),
            'general' => array(
                'Men'          => 'Shop our collection for men.',
                'Women'        => 'Discover our women\'s collection.',
                'Accessories'  => 'Accessories to complete any look.',
                'New Arrivals' => 'Freshly added to our store.',
                'Sale'         => 'Special offers and discounts.',
            ),
        );

        $categories = isset( $category_sets[ $store_type ] ) ? $category_sets[ $store_type ] : $category_sets['general'];
        $created = 0;

        foreach ( $categories as $name => $description ) {
            $slug = sanitize_title( $name );
            if ( ! term_exists( $slug, 'product_cat' ) ) {
                $result = wp_insert_term( $name, 'product_cat', array(
                    'description' => $description,
                    'slug'        => $slug,
                ) );
                if ( ! is_wp_error( $result ) ) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Create demo products.
     */
    private function create_products( $store_type ) {
        $products = $this->get_product_data( $store_type );
        $created  = 0;

        foreach ( $products as $product_data ) {
            // Check if product already exists.
            $existing = get_page_by_path( sanitize_title( $product_data['name'] ), OBJECT, 'product' );
            if ( $existing ) {
                continue;
            }

            $product = new WC_Product_Variable();

            if ( empty( $product_data['variations'] ) ) {
                $product = new WC_Product_Simple();
            }

            $product->set_name( $product_data['name'] );
            $product->set_description( $product_data['description'] );
            $product->set_short_description( $product_data['short_description'] );
            $product->set_regular_price( $product_data['price'] );

            if ( ! empty( $product_data['sale_price'] ) ) {
                $product->set_sale_price( $product_data['sale_price'] );
            }

            $product->set_sku( $product_data['sku'] );
            $product->set_manage_stock( true );
            $product->set_stock_quantity( $product_data['stock'] );
            $product->set_stock_status( 'instock' );
            $product->set_catalog_visibility( 'visible' );
            $product->set_status( 'publish' );
            $product->set_featured( ! empty( $product_data['featured'] ) );
            $product->set_weight( ! empty( $product_data['weight'] ) ? $product_data['weight'] : '' );

            // Set category.
            if ( ! empty( $product_data['category'] ) ) {
                $term = get_term_by( 'slug', sanitize_title( $product_data['category'] ), 'product_cat' );
                if ( $term ) {
                    $product->set_category_ids( array( $term->term_id ) );
                }
            }

            // Set placeholder image.
            $image_id = $this->get_placeholder_image( $product_data['name'] );
            if ( $image_id ) {
                $product->set_image_id( $image_id );
            }

            $product_id = $product->save();

            // Create variations for variable products.
            if ( ! empty( $product_data['variations'] ) && $product_id ) {
                $this->create_product_variations( $product_id, $product, $product_data );
            }

            if ( $product_id && ! is_wp_error( $product_id ) ) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Create product variations (sizes/colors).
     */
    private function create_product_variations( $product_id, $product, $product_data ) {
        // Create size attribute.
        $size_attribute = new WC_Product_Attribute();
        $size_attribute->set_id( 0 );
        $size_attribute->set_name( 'Size' );
        $size_attribute->set_options( array( 'S', 'M', 'L', 'XL' ) );
        $size_attribute->set_visible( true );
        $size_attribute->set_variation( true );

        $attributes = array( $size_attribute );

        // Add color attribute if specified.
        if ( ! empty( $product_data['colors'] ) ) {
            $color_attribute = new WC_Product_Attribute();
            $color_attribute->set_id( 0 );
            $color_attribute->set_name( 'Color' );
            $color_attribute->set_options( $product_data['colors'] );
            $color_attribute->set_visible( true );
            $color_attribute->set_variation( true );
            $attributes[] = $color_attribute;
        }

        $product->set_attributes( $attributes );
        $product->save();

        // Create variations for each size.
        $sizes = array( 'S', 'M', 'L', 'XL' );
        foreach ( $sizes as $size ) {
            $variation = new WC_Product_Variation();
            $variation->set_parent_id( $product_id );
            $variation->set_regular_price( $product_data['price'] );
            if ( ! empty( $product_data['sale_price'] ) ) {
                $variation->set_sale_price( $product_data['sale_price'] );
            }
            $variation->set_manage_stock( true );
            $variation->set_stock_quantity( rand( 5, 30 ) );
            $variation->set_stock_status( 'instock' );
            $variation->set_attributes( array( 'size' => $size ) );
            $variation->set_sku( $product_data['sku'] . '-' . strtolower( $size ) );
            $variation->save();
        }
    }

    /**
     * Get a placeholder image attachment ID.
     */
    private function get_placeholder_image( $product_name ) {
        $placeholder = get_option( 'woocommerce_placeholder_image', 0 );
        if ( $placeholder ) {
            return $placeholder;
        }
        return 0;
    }

    /**
     * Get product data based on store type.
     */
    private function get_product_data( $store_type ) {
        $product_sets = array(
            'fashion' => array(
                array(
                    'name'              => 'Classic Cotton T-Shirt',
                    'description'       => 'Our signature cotton t-shirt is the perfect everyday essential. Made from 100% premium combed cotton, it offers a soft, comfortable fit that lasts wash after wash. The classic crew neck design pairs effortlessly with jeans, chinos, or shorts.',
                    'short_description' => 'Premium 100% cotton crew neck t-shirt. Soft, durable, and endlessly versatile.',
                    'price'             => '29.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-TSH-001',
                    'stock'             => 100,
                    'category'          => 'Men',
                    'featured'          => true,
                    'weight'            => '0.2',
                    'variations'        => true,
                    'colors'            => array( 'White', 'Black', 'Navy' ),
                ),
                array(
                    'name'              => 'Slim Fit Denim Jeans',
                    'description'       => 'Crafted from premium stretch denim, these slim fit jeans combine modern style with all-day comfort. Features a mid-rise waist, slim leg profile, and classic five-pocket design. The slight stretch ensures you can move freely without sacrificing fit.',
                    'short_description' => 'Modern slim fit jeans in premium stretch denim. Comfortable and stylish.',
                    'price'             => '79.99',
                    'sale_price'        => '59.99',
                    'sku'               => 'FSH-JNS-002',
                    'stock'             => 60,
                    'category'          => 'Men',
                    'featured'          => false,
                    'weight'            => '0.6',
                    'variations'        => true,
                    'colors'            => array( 'Blue', 'Black', 'Grey' ),
                ),
                array(
                    'name'              => 'Floral Summer Dress',
                    'description'       => 'Embrace the season in our best-selling floral dress. Lightweight and flowy, this dress features a flattering A-line silhouette, adjustable spaghetti straps, and a vibrant botanical print. Perfect for brunch, beach days, or weekend strolls.',
                    'short_description' => 'Lightweight floral A-line dress perfect for warm days.',
                    'price'             => '59.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-DRS-003',
                    'stock'             => 45,
                    'category'          => 'Women',
                    'featured'          => true,
                    'weight'            => '0.3',
                    'variations'        => true,
                    'colors'            => array( 'Floral Blue', 'Floral Pink' ),
                ),
                array(
                    'name'              => 'Wool Blend Blazer',
                    'description'       => 'Elevate your wardrobe with our tailored wool blend blazer. This sophisticated piece features a two-button closure, notch lapels, and a fully lined interior. The wool blend fabric drapes beautifully and provides natural temperature regulation.',
                    'short_description' => 'Tailored wool blend blazer for a polished, professional look.',
                    'price'             => '149.99',
                    'sale_price'        => '119.99',
                    'sku'               => 'FSH-BLZ-004',
                    'stock'             => 30,
                    'category'          => 'Women',
                    'featured'          => true,
                    'weight'            => '0.7',
                    'variations'        => true,
                    'colors'            => array( 'Charcoal', 'Camel' ),
                ),
                array(
                    'name'              => 'Leather Crossbody Bag',
                    'description'       => 'Our signature crossbody bag is handcrafted from genuine full-grain leather. The compact yet spacious design includes an adjustable strap, magnetic closure, interior card slots, and a zippered pocket. Beautiful hardware accents and expert stitching make this bag built to last.',
                    'short_description' => 'Handcrafted genuine leather crossbody bag with adjustable strap.',
                    'price'             => '89.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-BAG-005',
                    'stock'             => 40,
                    'category'          => 'Accessories',
                    'featured'          => false,
                    'weight'            => '0.4',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Cashmere Scarf',
                    'description'       => 'Wrap yourself in luxury with our pure cashmere scarf. Incredibly soft and warm, this oversized scarf can be styled in countless ways. The fine cashmere fibers provide exceptional warmth without bulk, making it the perfect year-round accessory.',
                    'short_description' => 'Pure cashmere scarf. Ultra-soft, warm, and versatile.',
                    'price'             => '69.99',
                    'sale_price'        => '49.99',
                    'sku'               => 'FSH-SCF-006',
                    'stock'             => 55,
                    'category'          => 'Accessories',
                    'featured'          => false,
                    'weight'            => '0.15',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Oversized Hoodie',
                    'description'       => 'Our oversized hoodie is the ultimate in cozy comfort. Made from a heavyweight cotton-polyester blend with a soft brushed interior. Features a spacious kangaroo pocket, adjustable drawstring hood, and ribbed cuffs and hem.',
                    'short_description' => 'Heavyweight oversized hoodie with a super-soft brushed interior.',
                    'price'             => '54.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-HOD-007',
                    'stock'             => 80,
                    'category'          => 'New Arrivals',
                    'featured'          => true,
                    'weight'            => '0.5',
                    'variations'        => true,
                    'colors'            => array( 'Black', 'Grey', 'Sage' ),
                ),
                array(
                    'name'              => 'Linen Button-Up Shirt',
                    'description'       => 'Stay cool and look sharp in our premium linen shirt. This relaxed-fit button-up is made from 100% European linen that gets softer with every wash. Features a classic collar, chest pocket, and a slightly longer back hem for a modern silhouette.',
                    'short_description' => '100% European linen button-up shirt. Light, breathable, effortlessly stylish.',
                    'price'             => '64.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-LIN-008',
                    'stock'             => 50,
                    'category'          => 'New Arrivals',
                    'featured'          => false,
                    'weight'            => '0.25',
                    'variations'        => true,
                    'colors'            => array( 'White', 'Light Blue', 'Sand' ),
                ),
                array(
                    'name'              => 'Running Sneakers',
                    'description'       => 'Engineered for performance and designed for style. These running sneakers feature a responsive foam midsole, breathable mesh upper, and a durable rubber outsole. Whether you are hitting the trails or the streets, they deliver comfort and support every step of the way.',
                    'short_description' => 'Lightweight running sneakers with responsive cushioning.',
                    'price'             => '99.99',
                    'sale_price'        => '79.99',
                    'sku'               => 'FSH-SNK-009',
                    'stock'             => 35,
                    'category'          => 'Sale',
                    'featured'          => false,
                    'weight'            => '0.35',
                    'variations'        => true,
                    'colors'            => array( 'White', 'Black' ),
                ),
                array(
                    'name'              => 'Minimalist Watch',
                    'description'       => 'Time, refined. Our minimalist watch pairs a clean dial with a genuine leather strap for an understated, elegant look. The Japanese quartz movement ensures precision, while the sapphire-coated crystal resists scratches. Water-resistant to 30 meters.',
                    'short_description' => 'Japanese quartz minimalist watch with genuine leather strap.',
                    'price'             => '129.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-WCH-010',
                    'stock'             => 25,
                    'category'          => 'Accessories',
                    'featured'          => true,
                    'weight'            => '0.08',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Puffer Jacket',
                    'description'       => 'Stay warm without weighing yourself down. This water-resistant puffer jacket features recycled synthetic insulation, a detachable hood, and zippered pockets. Packs down small for easy transport. Perfect for layering in transitional weather.',
                    'short_description' => 'Lightweight, water-resistant puffer jacket with recycled insulation.',
                    'price'             => '119.99',
                    'sale_price'        => '89.99',
                    'sku'               => 'FSH-PFR-011',
                    'stock'             => 40,
                    'category'          => 'Sale',
                    'featured'          => false,
                    'weight'            => '0.5',
                    'variations'        => true,
                    'colors'            => array( 'Black', 'Navy', 'Olive' ),
                ),
                array(
                    'name'              => 'High-Waist Yoga Leggings',
                    'description'       => 'Move with confidence in our buttery-soft yoga leggings. The high-waist design provides support and coverage, while the four-way stretch fabric moves with your body. Features a hidden waistband pocket for keys or cards. Squat-proof and moisture-wicking.',
                    'short_description' => 'Buttery-soft high-waist leggings. Squat-proof, four-way stretch.',
                    'price'             => '44.99',
                    'sale_price'        => '',
                    'sku'               => 'FSH-YGA-012',
                    'stock'             => 70,
                    'category'          => 'Women',
                    'featured'          => false,
                    'weight'            => '0.2',
                    'variations'        => true,
                    'colors'            => array( 'Black', 'Charcoal', 'Mauve' ),
                ),
            ),
            'electronics' => array(
                array(
                    'name'              => 'Wireless Bluetooth Earbuds',
                    'description'       => 'Immerse yourself in crystal-clear sound with our premium wireless earbuds. Featuring active noise cancellation, 30-hour battery life with the charging case, and IPX5 water resistance. The ergonomic design ensures a secure, comfortable fit during workouts and commutes.',
                    'short_description' => 'Premium wireless earbuds with ANC and 30-hour battery life.',
                    'price'             => '79.99',
                    'sale_price'        => '59.99',
                    'sku'               => 'ELC-EBD-001',
                    'stock'             => 120,
                    'category'          => 'Audio',
                    'featured'          => true,
                    'weight'            => '0.05',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Ultra-Slim Laptop Stand',
                    'description'       => 'Elevate your workspace ergonomics with our aluminum laptop stand. The adjustable height and angle settings help reduce neck and back strain. Compatible with laptops from 10 to 17 inches. Folds flat for easy portability.',
                    'short_description' => 'Adjustable aluminum laptop stand. Ergonomic, portable, and sleek.',
                    'price'             => '49.99',
                    'sale_price'        => '',
                    'sku'               => 'ELC-STD-002',
                    'stock'             => 80,
                    'category'          => 'Accessories',
                    'featured'          => false,
                    'weight'            => '0.3',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Mechanical Keyboard',
                    'description'       => 'Type with precision and satisfaction on our mechanical keyboard. Features hot-swappable switches, per-key RGB lighting, and a durable aluminum frame. Includes a detachable USB-C cable and programmable macro keys for your workflow.',
                    'short_description' => 'Hot-swappable mechanical keyboard with RGB and aluminum frame.',
                    'price'             => '129.99',
                    'sale_price'        => '99.99',
                    'sku'               => 'ELC-KBD-003',
                    'stock'             => 45,
                    'category'          => 'Accessories',
                    'featured'          => true,
                    'weight'            => '0.8',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => '4K Webcam',
                    'description'       => 'Look your best on every call with our 4K webcam. Features auto-framing, background blur, low-light correction, and dual noise-cancelling microphones. Plug-and-play USB-C connectivity works with all major video conferencing platforms.',
                    'short_description' => '4K webcam with auto-framing and noise-cancelling mics.',
                    'price'             => '149.99',
                    'sale_price'        => '',
                    'sku'               => 'ELC-WBC-004',
                    'stock'             => 30,
                    'category'          => 'Accessories',
                    'featured'          => true,
                    'weight'            => '0.15',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Portable Power Bank 20000mAh',
                    'description'       => 'Never run out of power on the go. This 20000mAh power bank charges two devices simultaneously with fast-charging support. The slim, pocket-friendly design includes an LED indicator and built-in cable management.',
                    'short_description' => '20000mAh fast-charging power bank. Dual output, slim design.',
                    'price'             => '39.99',
                    'sale_price'        => '29.99',
                    'sku'               => 'ELC-PWB-005',
                    'stock'             => 100,
                    'category'          => 'Smartphones',
                    'featured'          => false,
                    'weight'            => '0.35',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Noise Cancelling Headphones',
                    'description'       => 'Experience studio-quality sound with our over-ear noise cancelling headphones. Adaptive ANC automatically adjusts to your environment. Premium memory foam ear cushions deliver all-day comfort. 40 hours of battery life and quick-charge technology.',
                    'short_description' => 'Over-ear headphones with adaptive ANC and 40-hour battery.',
                    'price'             => '199.99',
                    'sale_price'        => '159.99',
                    'sku'               => 'ELC-HDN-006',
                    'stock'             => 35,
                    'category'          => 'Audio',
                    'featured'          => true,
                    'weight'            => '0.25',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Smart Home Hub',
                    'description'       => 'Control your entire smart home from one central hub. Compatible with Zigbee, Z-Wave, Wi-Fi, and Bluetooth devices. Features voice control, automation routines, and a 5-inch touch display for easy management of lights, locks, thermostats, and more.',
                    'short_description' => 'All-in-one smart home hub with touch display and multi-protocol support.',
                    'price'             => '99.99',
                    'sale_price'        => '',
                    'sku'               => 'ELC-HUB-007',
                    'stock'             => 50,
                    'category'          => 'Smartphones',
                    'featured'          => false,
                    'weight'            => '0.3',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'USB-C Docking Station',
                    'description'       => 'Transform your laptop into a full desktop setup with our 12-in-1 USB-C dock. Features dual HDMI outputs supporting 4K@60Hz, Gigabit Ethernet, USB-A and USB-C ports, SD/microSD slots, and 100W power delivery pass-through.',
                    'short_description' => '12-in-1 USB-C dock with dual 4K HDMI and 100W power delivery.',
                    'price'             => '89.99',
                    'sale_price'        => '',
                    'sku'               => 'ELC-DCK-008',
                    'stock'             => 40,
                    'category'          => 'Accessories',
                    'featured'          => false,
                    'weight'            => '0.2',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Wireless Charging Pad',
                    'description'       => 'Charge without the clutter. Our sleek wireless charging pad supports 15W fast charging for compatible devices. The anti-slip surface and foreign object detection keep your device safe and in place. Includes a premium braided USB-C cable.',
                    'short_description' => '15W fast wireless charging pad with sleek, anti-slip design.',
                    'price'             => '29.99',
                    'sale_price'        => '19.99',
                    'sku'               => 'ELC-WCP-009',
                    'stock'             => 150,
                    'category'          => 'Sale',
                    'featured'          => false,
                    'weight'            => '0.1',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Portable Bluetooth Speaker',
                    'description'       => 'Big sound in a compact package. This IP67-rated portable speaker delivers 360-degree sound with deep bass. 24-hour battery life, built-in microphone for calls, and the ability to pair two speakers for stereo sound.',
                    'short_description' => 'IP67 portable speaker with 360-degree sound and 24-hour battery.',
                    'price'             => '59.99',
                    'sale_price'        => '',
                    'sku'               => 'ELC-SPK-010',
                    'stock'             => 65,
                    'category'          => 'Audio',
                    'featured'          => false,
                    'weight'            => '0.5',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => 'Ergonomic Wireless Mouse',
                    'description'       => 'Designed for comfort during long work sessions, this ergonomic wireless mouse features a vertical grip that reduces wrist strain. 4000 DPI optical sensor, 6 programmable buttons, and dual Bluetooth/USB connectivity.',
                    'short_description' => 'Ergonomic vertical wireless mouse with 4000 DPI and dual connectivity.',
                    'price'             => '44.99',
                    'sale_price'        => '34.99',
                    'sku'               => 'ELC-MSE-011',
                    'stock'             => 75,
                    'category'          => 'Accessories',
                    'featured'          => false,
                    'weight'            => '0.12',
                    'variations'        => false,
                    'colors'            => array(),
                ),
                array(
                    'name'              => '27-inch 4K Monitor',
                    'description'       => 'Stunning visuals for creative professionals and everyday users alike. This 27-inch 4K IPS monitor delivers accurate colors with 99% sRGB coverage, HDR400 support, and a 75Hz refresh rate. USB-C with 65W power delivery keeps your workspace clean.',
                    'short_description' => '27" 4K IPS monitor with USB-C, HDR400, and 99% sRGB.',
                    'price'             => '349.99',
                    'sale_price'        => '299.99',
                    'sku'               => 'ELC-MON-012',
                    'stock'             => 20,
                    'category'          => 'Laptops',
                    'featured'          => true,
                    'weight'            => '5.0',
                    'variations'        => false,
                    'colors'            => array(),
                ),
            ),
        );

        // Default to fashion for beauty/food/general store types.
        if ( ! isset( $product_sets[ $store_type ] ) ) {
            $store_type = 'fashion';
        }

        return $product_sets[ $store_type ];
    }

    /**
     * Create sample blog posts.
     */
    private function create_blog_posts() {
        $posts = array(
            array(
                'title'   => 'Welcome to Our Store: What Makes Us Different',
                'content' => '<!-- wp:paragraph -->
<p>We are thrilled to welcome you to our online store. In a world of endless options, we believe shopping should be simple, enjoyable, and rewarding. Here is what sets us apart.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Curated Quality</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Every product in our store has been carefully selected. We test, evaluate, and choose only the items we would use ourselves. No filler, no fluff -- just products we genuinely believe in.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Customer-First Approach</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Your satisfaction is our priority. From our hassle-free return policy to our responsive support team, we are here to make sure every interaction exceeds your expectations.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Browse our collection and discover why thousands of customers trust us with their purchases. Happy shopping!</p>
<!-- /wp:paragraph -->',
                'excerpt' => 'Discover what makes our store different: curated quality, customer-first approach, and products we genuinely believe in.',
            ),
            array(
                'title'   => 'Your Guide to Smart Online Shopping',
                'content' => '<!-- wp:paragraph -->
<p>Online shopping offers incredible convenience, but it helps to shop smart. Here are our top tips for getting the most out of your online shopping experience.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>1. Know Your Measurements</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Always check the size guide before purchasing. Sizing can vary between brands, so taking a moment to measure ensures a perfect fit every time.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>2. Read Reviews</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Customer reviews offer honest insights about products. Pay attention to reviews that mention fit, quality, and how the product holds up over time.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>3. Sign Up for Newsletters</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Most stores offer exclusive discounts to email subscribers. It is the easiest way to stay informed about sales and new arrivals.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>4. Compare Before You Buy</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Take your time to compare products, read descriptions carefully, and make sure you are getting the best value for your money.</p>
<!-- /wp:paragraph -->',
                'excerpt' => 'Top tips for smart online shopping: from knowing your measurements to reading reviews and finding the best deals.',
            ),
            array(
                'title'   => 'Seasonal Trends: What We Are Loving Right Now',
                'content' => '<!-- wp:paragraph -->
<p>Every season brings fresh inspiration, and we have curated a collection that captures the best of current trends. Here is what we are loving right now.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Timeless Neutrals</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Neutral tones continue to dominate. From warm beiges to cool greys, these versatile shades work effortlessly in any wardrobe or home.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Sustainable Choices</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>More and more, customers are choosing sustainable options. We are proud to offer products that are made responsibly without compromising on quality or style.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2>Bold Accessories</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>This season is all about statement accessories. A single bold piece can transform an entire look. Check out our accessories collection for standout picks.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Explore our latest arrivals and find your new favorites. The season is just getting started!</p>
<!-- /wp:paragraph -->',
                'excerpt' => 'Explore what is trending this season: timeless neutrals, sustainable choices, and bold accessories.',
            ),
        );

        $created = 0;

        foreach ( $posts as $post_data ) {
            $existing = get_page_by_title( $post_data['title'], OBJECT, 'post' );
            if ( $existing ) {
                continue;
            }

            $post_id = wp_insert_post( array(
                'post_title'   => $post_data['title'],
                'post_content' => $post_data['content'],
                'post_excerpt' => $post_data['excerpt'],
                'post_status'  => 'publish',
                'post_type'    => 'post',
                'post_author'  => get_current_user_id(),
            ) );

            if ( ! is_wp_error( $post_id ) ) {
                $created++;
            }
        }

        return $created;
    }
}
