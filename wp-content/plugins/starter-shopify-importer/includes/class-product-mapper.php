<?php
/**
 * Product Mapper - Maps Shopify product data to WooCommerce products.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSI_Product_Mapper {

    /**
     * @var SSI_Image_Handler
     */
    private $image_handler;

    public function __construct() {
        $this->image_handler = new SSI_Image_Handler();
    }

    /**
     * Create or update a WooCommerce product from Shopify data.
     *
     * @param array  $shopify_product Normalized Shopify product data.
     * @param string $store_url       Source Shopify store URL.
     * @return int|WP_Error WC product ID on success, WP_Error on failure.
     */
    public function import_product( array $shopify_product, string $store_url = '' ) {
        // Check if product was already imported (by Shopify ID in meta).
        $existing_id = $this->find_existing_product( $shopify_product['id'] );

        $has_variants = count( $shopify_product['variants'] ) > 1
            || ( count( $shopify_product['variants'] ) === 1 && 'Default Title' !== $shopify_product['variants'][0]['title'] );

        if ( $has_variants ) {
            $product = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Variable();
        } else {
            $product = $existing_id ? wc_get_product( $existing_id ) : new WC_Product_Simple();
        }

        if ( ! $product ) {
            $product = $has_variants ? new WC_Product_Variable() : new WC_Product_Simple();
        }

        // Basic product data.
        $product->set_name( sanitize_text_field( $shopify_product['title'] ) );
        $product->set_slug( sanitize_title( $shopify_product['handle'] ) );
        $product->set_description( wp_kses_post( $shopify_product['description'] ) );
        $product->set_status( 'publish' );

        // For simple products, set price from first variant.
        if ( ! $has_variants && ! empty( $shopify_product['variants'][0] ) ) {
            $variant = $shopify_product['variants'][0];
            $product->set_regular_price( $variant['price'] );

            if ( ! empty( $variant['compare_at_price'] ) && floatval( $variant['compare_at_price'] ) > floatval( $variant['price'] ) ) {
                $product->set_regular_price( $variant['compare_at_price'] );
                $product->set_sale_price( $variant['price'] );
            }

            if ( ! empty( $variant['sku'] ) ) {
                $product->set_sku( $this->get_unique_sku( $variant['sku'], $existing_id ) );
            }

            if ( ! empty( $variant['weight'] ) ) {
                $weight = $this->convert_weight( $variant['weight'], $variant['weight_unit'] );
                $product->set_weight( $weight );
            }

            if ( null !== $variant['inventory_quantity'] ) {
                $product->set_manage_stock( true );
                $product->set_stock_quantity( max( 0, intval( $variant['inventory_quantity'] ) ) );
                $product->set_stock_status( intval( $variant['inventory_quantity'] ) > 0 ? 'instock' : 'outofstock' );
            }
        }

        // Categories from product_type.
        if ( ! empty( $shopify_product['product_type'] ) ) {
            $cat_ids = $this->map_categories( $shopify_product['product_type'] );
            $product->set_category_ids( $cat_ids );
        }

        // Tags.
        if ( ! empty( $shopify_product['tags'] ) ) {
            $tag_ids = $this->map_tags( $shopify_product['tags'] );
            $product->set_tag_ids( $tag_ids );
        }

        // Save product first so we have an ID for images and meta.
        $product_id = $product->save();

        if ( ! $product_id ) {
            return new WP_Error( 'ssi_save_error', __( 'Failed to save product.', 'starter-shopify-importer' ) );
        }

        // Store Shopify meta for later reference.
        update_post_meta( $product_id, '_ssi_shopify_id', $shopify_product['id'] );
        update_post_meta( $product_id, '_ssi_shopify_handle', $shopify_product['handle'] );
        update_post_meta( $product_id, '_ssi_source_store', $store_url );
        update_post_meta( $product_id, '_ssi_imported_at', current_time( 'mysql' ) );

        if ( ! empty( $shopify_product['vendor'] ) ) {
            update_post_meta( $product_id, '_ssi_vendor', sanitize_text_field( $shopify_product['vendor'] ) );
        }

        // Images.
        if ( ! empty( $shopify_product['images'] ) ) {
            $this->import_images( $product_id, $shopify_product['images'] );
        }

        // Variable product: set up attributes and variations.
        if ( $has_variants ) {
            $this->create_variations( $product_id, $shopify_product );
        }

        return $product_id;
    }

    /**
     * Find an existing WC product by Shopify product ID.
     */
    private function find_existing_product( $shopify_id ): int {
        if ( empty( $shopify_id ) ) {
            return 0;
        }

        global $wpdb;
        $product_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ssi_shopify_id' AND meta_value = %s LIMIT 1",
            (string) $shopify_id
        ) );

        return $product_id ? absint( $product_id ) : 0;
    }

    /**
     * Generate a unique SKU (appends suffix if already taken by another product).
     */
    private function get_unique_sku( string $sku, int $exclude_id = 0 ): string {
        $sku = sanitize_text_field( $sku );

        $existing = wc_get_product_id_by_sku( $sku );
        if ( ! $existing || $existing === $exclude_id ) {
            return $sku;
        }

        // Append suffix to make unique.
        $i = 2;
        while ( true ) {
            $new_sku  = $sku . '-' . $i;
            $existing = wc_get_product_id_by_sku( $new_sku );
            if ( ! $existing || $existing === $exclude_id ) {
                return $new_sku;
            }
            $i++;
            if ( $i > 100 ) {
                return $sku . '-' . wp_generate_password( 4, false );
            }
        }
    }

    /**
     * Convert weight to WooCommerce weight unit.
     */
    private function convert_weight( $weight, string $unit ): float {
        $weight   = floatval( $weight );
        $wc_unit  = get_option( 'woocommerce_weight_unit', 'kg' );

        $to_grams = array(
            'g'  => 1,
            'kg' => 1000,
            'lb' => 453.592,
            'oz' => 28.3495,
        );

        $grams = $weight * ( $to_grams[ $unit ] ?? 1 );

        $from_grams = array(
            'g'  => 1,
            'kg' => 0.001,
            'lbs' => 0.00220462,
            'oz' => 0.035274,
        );

        return round( $grams * ( $from_grams[ $wc_unit ] ?? 0.001 ), 2 );
    }

    /**
     * Map a Shopify product_type string to WC product categories.
     */
    private function map_categories( string $product_type ): array {
        $product_type = trim( $product_type );
        if ( empty( $product_type ) ) {
            return array();
        }

        $term = term_exists( $product_type, 'product_cat' );
        if ( ! $term ) {
            $term = wp_insert_term( $product_type, 'product_cat' );
        }

        if ( is_wp_error( $term ) ) {
            return array();
        }

        return array( is_array( $term ) ? absint( $term['term_id'] ) : absint( $term ) );
    }

    /**
     * Map Shopify tags to WC product tags.
     */
    private function map_tags( array $tags ): array {
        $tag_ids = array();

        foreach ( $tags as $tag ) {
            $tag = trim( $tag );
            if ( empty( $tag ) ) {
                continue;
            }

            $term = term_exists( $tag, 'product_tag' );
            if ( ! $term ) {
                $term = wp_insert_term( $tag, 'product_tag' );
            }

            if ( ! is_wp_error( $term ) ) {
                $tag_ids[] = is_array( $term ) ? absint( $term['term_id'] ) : absint( $term );
            }
        }

        return $tag_ids;
    }

    /**
     * Import product images and attach to WC product.
     */
    private function import_images( int $product_id, array $images ): void {
        $attachment_ids = array();

        foreach ( $images as $index => $image ) {
            if ( empty( $image['src'] ) ) {
                continue;
            }

            $attachment_id = $this->image_handler->download_and_attach( $image['src'], $product_id, $image['alt'] ?? '' );

            if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
                $attachment_ids[] = $attachment_id;
            }
        }

        if ( empty( $attachment_ids ) ) {
            return;
        }

        // First image as featured.
        set_post_thumbnail( $product_id, $attachment_ids[0] );

        // Remaining as gallery.
        if ( count( $attachment_ids ) > 1 ) {
            $gallery = array_slice( $attachment_ids, 1 );
            $product = wc_get_product( $product_id );
            if ( $product ) {
                $product->set_gallery_image_ids( $gallery );
                $product->save();
            }
        }
    }

    /**
     * Create WooCommerce variations for a variable product.
     */
    private function create_variations( int $product_id, array $shopify_product ): void {
        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_type( 'variable' ) ) {
            return;
        }

        // Build product attributes from Shopify options.
        $attributes = array();

        foreach ( $shopify_product['options'] as $index => $option ) {
            $name = sanitize_text_field( $option['name'] );
            if ( 'Title' === $name && count( $shopify_product['options'] ) === 1 ) {
                continue; // Skip default "Title" option when it is the only option.
            }

            $attribute = new WC_Product_Attribute();
            $attribute->set_name( $name );
            $attribute->set_options( array_map( 'sanitize_text_field', $option['values'] ) );
            $attribute->set_position( $index );
            $attribute->set_visible( true );
            $attribute->set_variation( true );

            $attributes[] = $attribute;
        }

        $product->set_attributes( $attributes );
        $product->save();

        // Build image lookup: image_id => attachment_id.
        $image_map = array();
        if ( ! empty( $shopify_product['images'] ) ) {
            $gallery = $product->get_gallery_image_ids();
            $featured = get_post_thumbnail_id( $product_id );
            $all_images = $featured ? array_merge( array( $featured ), $gallery ) : $gallery;

            foreach ( $shopify_product['images'] as $i => $img ) {
                $shopify_image_id = $img['id'] ?? null;
                if ( $shopify_image_id && isset( $all_images[ $i ] ) ) {
                    $image_map[ $shopify_image_id ] = $all_images[ $i ];
                }
            }
        }

        // Create variations.
        foreach ( $shopify_product['variants'] as $variant ) {
            $this->create_single_variation( $product_id, $variant, $shopify_product['options'], $image_map );
        }

        // Clear transients.
        wc_delete_product_transients( $product_id );
    }

    /**
     * Create a single WC product variation.
     */
    private function create_single_variation( int $parent_id, array $variant, array $options, array $image_map ): void {
        // Check if variation already exists.
        $existing_id = $this->find_existing_variation( $variant['id'] );

        $variation = $existing_id ? new WC_Product_Variation( $existing_id ) : new WC_Product_Variation();
        $variation->set_parent_id( $parent_id );

        // Set price.
        $variation->set_regular_price( $variant['price'] );

        if ( ! empty( $variant['compare_at_price'] ) && floatval( $variant['compare_at_price'] ) > floatval( $variant['price'] ) ) {
            $variation->set_regular_price( $variant['compare_at_price'] );
            $variation->set_sale_price( $variant['price'] );
        }

        // SKU.
        if ( ! empty( $variant['sku'] ) ) {
            $variation->set_sku( $this->get_unique_sku( $variant['sku'], $existing_id ?: 0 ) );
        }

        // Weight.
        if ( ! empty( $variant['weight'] ) ) {
            $weight = $this->convert_weight( $variant['weight'], $variant['weight_unit'] );
            $variation->set_weight( $weight );
        }

        // Stock.
        if ( null !== $variant['inventory_quantity'] ) {
            $variation->set_manage_stock( true );
            $qty = max( 0, intval( $variant['inventory_quantity'] ) );
            $variation->set_stock_quantity( $qty );
            $variation->set_stock_status( $qty > 0 ? 'instock' : 'outofstock' );
        }

        // Attributes.
        $attrs = array();
        for ( $i = 1; $i <= 3; $i++ ) {
            $val = $variant[ 'option' . $i ] ?? '';
            if ( '' !== $val && isset( $options[ $i - 1 ] ) ) {
                $attr_name = sanitize_text_field( $options[ $i - 1 ]['name'] );
                if ( 'Title' === $attr_name && count( $options ) === 1 ) {
                    continue;
                }
                $attrs[ strtolower( $attr_name ) ] = sanitize_text_field( $val );
            }
        }
        $variation->set_attributes( $attrs );

        // Variation image.
        if ( ! empty( $variant['image_id'] ) && isset( $image_map[ $variant['image_id'] ] ) ) {
            $variation->set_image_id( $image_map[ $variant['image_id'] ] );
        }

        $variation_id = $variation->save();

        // Store Shopify variant ID.
        if ( $variation_id ) {
            update_post_meta( $variation_id, '_ssi_shopify_variant_id', $variant['id'] );
        }
    }

    /**
     * Find an existing WC variation by Shopify variant ID.
     */
    private function find_existing_variation( $shopify_variant_id ): int {
        if ( empty( $shopify_variant_id ) ) {
            return 0;
        }

        global $wpdb;
        $variation_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ssi_shopify_variant_id' AND meta_value = %s LIMIT 1",
            (string) $shopify_variant_id
        ) );

        return $variation_id ? absint( $variation_id ) : 0;
    }
}
