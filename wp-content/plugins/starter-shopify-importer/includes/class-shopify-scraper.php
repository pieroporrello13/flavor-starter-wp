<?php
/**
 * Shopify Scraper - Fetches product data from Shopify stores via public JSON API.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSI_Shopify_Scraper {

    /**
     * Base URL of the Shopify store (no trailing slash).
     */
    private $base_url;

    /**
     * Products per page when fetching from Shopify.
     */
    private const PER_PAGE = 250;

    /**
     * Delay between paginated requests in microseconds (rate limiting).
     */
    private const REQUEST_DELAY = 500000; // 0.5 seconds

    public function __construct( string $url ) {
        $this->base_url = $this->normalize_url( $url );
    }

    /**
     * Normalize the store URL so it ends without trailing slash and has scheme.
     */
    private function normalize_url( string $url ): string {
        $url = trim( $url );

        // Strip trailing slashes and path segments.
        $url = rtrim( $url, '/' );

        // Ensure scheme.
        if ( ! preg_match( '#^https?://#i', $url ) ) {
            $url = 'https://' . $url;
        }

        // Extract just the origin (scheme + host).
        $parsed = wp_parse_url( $url );
        if ( $parsed && isset( $parsed['host'] ) ) {
            $scheme = isset( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
            $url    = $scheme . '://' . $parsed['host'];
        }

        return $url;
    }

    /**
     * Fetch products from a Shopify store, one page at a time.
     *
     * @param int $page Page number (1-based).
     * @return array|WP_Error Product data array on success, WP_Error on failure.
     */
    public function fetch_products( int $page = 1 ) {
        $url = $this->base_url . '/products.json?limit=' . self::PER_PAGE . '&page=' . $page;

        $response = wp_remote_get( $url, array(
            'timeout'    => 30,
            'user-agent' => 'Mozilla/5.0 (compatible; WooCommerceImporter/1.0)',
            'headers'    => array(
                'Accept' => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'ssi_fetch_error', sprintf(
                __( 'Could not connect to store: %s', 'starter-shopify-importer' ),
                $response->get_error_message()
            ) );
        }

        $code = wp_remote_retrieve_response_code( $response );

        if ( 401 === $code || 403 === $code ) {
            return new WP_Error( 'ssi_access_denied', __( 'This store has restricted access to its product data.', 'starter-shopify-importer' ) );
        }

        if ( 404 === $code ) {
            return new WP_Error( 'ssi_not_found', __( 'Could not find products. Make sure this is a valid Shopify store URL.', 'starter-shopify-importer' ) );
        }

        if ( $code < 200 || $code >= 300 ) {
            return new WP_Error( 'ssi_http_error', sprintf(
                __( 'Store returned HTTP %d. Please check the URL and try again.', 'starter-shopify-importer' ),
                $code
            ) );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data ) || ! isset( $data['products'] ) ) {
            return new WP_Error( 'ssi_parse_error', __( 'Could not parse product data. Make sure this is a Shopify store.', 'starter-shopify-importer' ) );
        }

        $products = array_map( array( $this, 'normalize_product' ), $data['products'] );

        $has_more = count( $data['products'] ) >= self::PER_PAGE;

        return array(
            'products' => $products,
            'page'     => $page,
            'has_more' => $has_more,
            'total'    => count( $products ),
            'store'    => $this->base_url,
        );
    }

    /**
     * Fetch ALL products across all pages.
     *
     * @return array|WP_Error
     */
    public function fetch_all_products() {
        $all_products = array();
        $page         = 1;

        while ( true ) {
            $result = $this->fetch_products( $page );

            if ( is_wp_error( $result ) ) {
                if ( $page > 1 ) {
                    // If we already got some products, return those.
                    break;
                }
                return $result;
            }

            $all_products = array_merge( $all_products, $result['products'] );

            if ( ! $result['has_more'] ) {
                break;
            }

            $page++;
            usleep( self::REQUEST_DELAY );
        }

        return array(
            'products' => $all_products,
            'page'     => 1,
            'has_more' => false,
            'total'    => count( $all_products ),
            'store'    => $this->base_url,
        );
    }

    /**
     * Fetch a single product by handle.
     *
     * @param string $handle Product handle/slug.
     * @return array|WP_Error
     */
    public function fetch_product_by_handle( string $handle ) {
        $url = $this->base_url . '/products/' . sanitize_title( $handle ) . '.json';

        $response = wp_remote_get( $url, array(
            'timeout'    => 20,
            'user-agent' => 'Mozilla/5.0 (compatible; WooCommerceImporter/1.0)',
            'headers'    => array(
                'Accept' => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            return new WP_Error( 'ssi_http_error', sprintf( __( 'HTTP %d fetching product.', 'starter-shopify-importer' ), $code ) );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data['product'] ) ) {
            return new WP_Error( 'ssi_parse_error', __( 'Could not parse product data.', 'starter-shopify-importer' ) );
        }

        return $this->normalize_product( $data['product'] );
    }

    /**
     * Fetch collections from the store.
     *
     * @return array|WP_Error
     */
    public function fetch_collections() {
        $url = $this->base_url . '/collections.json';

        $response = wp_remote_get( $url, array(
            'timeout'    => 20,
            'user-agent' => 'Mozilla/5.0 (compatible; WooCommerceImporter/1.0)',
            'headers'    => array(
                'Accept' => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data['collections'] ) ) {
            return array();
        }

        return array_map( function ( $collection ) {
            return array(
                'id'          => $collection['id'] ?? 0,
                'title'       => $collection['title'] ?? '',
                'handle'      => $collection['handle'] ?? '',
                'description' => $collection['body_html'] ?? '',
                'image'       => $collection['image']['src'] ?? '',
            );
        }, $data['collections'] );
    }

    /**
     * Normalize a raw Shopify product into a clean array.
     */
    private function normalize_product( array $product ): array {
        $images = array();
        if ( ! empty( $product['images'] ) ) {
            foreach ( $product['images'] as $image ) {
                $images[] = array(
                    'src'    => $image['src'] ?? '',
                    'alt'    => $image['alt'] ?? '',
                    'width'  => $image['width'] ?? 0,
                    'height' => $image['height'] ?? 0,
                );
            }
        }

        $variants = array();
        if ( ! empty( $product['variants'] ) ) {
            foreach ( $product['variants'] as $variant ) {
                $variants[] = array(
                    'id'                => $variant['id'] ?? 0,
                    'title'             => $variant['title'] ?? '',
                    'price'             => $variant['price'] ?? '0.00',
                    'compare_at_price'  => $variant['compare_at_price'] ?? '',
                    'sku'               => $variant['sku'] ?? '',
                    'weight'            => $variant['weight'] ?? 0,
                    'weight_unit'       => $variant['weight_unit'] ?? 'kg',
                    'inventory_quantity' => $variant['inventory_quantity'] ?? null,
                    'requires_shipping' => $variant['requires_shipping'] ?? true,
                    'option1'           => $variant['option1'] ?? '',
                    'option2'           => $variant['option2'] ?? '',
                    'option3'           => $variant['option3'] ?? '',
                    'image_id'          => $variant['image_id'] ?? null,
                    'available'         => $variant['available'] ?? true,
                );
            }
        }

        $options = array();
        if ( ! empty( $product['options'] ) ) {
            foreach ( $product['options'] as $option ) {
                $options[] = array(
                    'name'   => $option['name'] ?? '',
                    'values' => $option['values'] ?? array(),
                );
            }
        }

        // Determine price range.
        $prices = array_column( $variants, 'price' );
        $prices = array_filter( $prices, function ( $p ) { return '' !== $p && '0' !== $p; } );
        $min    = ! empty( $prices ) ? min( array_map( 'floatval', $prices ) ) : 0;
        $max    = ! empty( $prices ) ? max( array_map( 'floatval', $prices ) ) : 0;

        return array(
            'id'           => $product['id'] ?? 0,
            'title'        => $product['title'] ?? '',
            'handle'       => $product['handle'] ?? '',
            'description'  => $product['body_html'] ?? '',
            'vendor'       => $product['vendor'] ?? '',
            'product_type' => $product['product_type'] ?? '',
            'tags'         => ! empty( $product['tags'] ) ? ( is_array( $product['tags'] ) ? $product['tags'] : explode( ', ', $product['tags'] ) ) : array(),
            'images'       => $images,
            'variants'     => $variants,
            'options'      => $options,
            'price_min'    => number_format( $min, 2, '.', '' ),
            'price_max'    => number_format( $max, 2, '.', '' ),
            'featured_image' => ! empty( $images[0]['src'] ) ? $images[0]['src'] : '',
            'created_at'   => $product['created_at'] ?? '',
            'updated_at'   => $product['updated_at'] ?? '',
        );
    }
}
