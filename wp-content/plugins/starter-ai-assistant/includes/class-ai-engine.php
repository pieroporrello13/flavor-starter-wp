<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_AI_Engine {

    private $api_key;
    private $model;
    private $commands;

    public function __construct() {
        $this->api_key  = self::decrypt_api_key( get_option( 'starter_ai_api_key', '' ) );
        $this->model    = get_option( 'starter_ai_model', 'gpt-4' );
        $this->commands = new Starter_AI_Commands();
    }

    /**
     * Encrypt an API key before storing it.
     *
     * @param string $key The plaintext API key.
     * @return string The encrypted key (base64-encoded).
     */
    public static function encrypt_api_key( $key ) {
        if ( empty( $key ) ) {
            return '';
        }

        $salt = defined( 'AUTH_SALT' ) ? AUTH_SALT : 'starter-fallback-salt';
        $secret = defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : 'starter-fallback-key';

        if ( function_exists( 'openssl_encrypt' ) ) {
            $iv     = substr( hash( 'sha256', $salt ), 0, 16 );
            $encrypted = openssl_encrypt( $key, 'AES-256-CBC', $secret, 0, $iv );
            return $encrypted ? base64_encode( 'enc:' . $encrypted ) : $key;
        }

        return $key;
    }

    /**
     * Decrypt a stored API key.
     *
     * @param string $stored The stored (possibly encrypted) key.
     * @return string The plaintext API key.
     */
    public static function decrypt_api_key( $stored ) {
        if ( empty( $stored ) ) {
            return '';
        }

        $decoded = base64_decode( $stored, true );
        if ( false === $decoded || 0 !== strpos( $decoded, 'enc:' ) ) {
            return $stored; // Not encrypted (legacy), return as-is.
        }

        $encrypted = substr( $decoded, 4 );
        $salt   = defined( 'AUTH_SALT' ) ? AUTH_SALT : 'starter-fallback-salt';
        $secret = defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : 'starter-fallback-key';

        if ( function_exists( 'openssl_decrypt' ) ) {
            $iv = substr( hash( 'sha256', $salt ), 0, 16 );
            $decrypted = openssl_decrypt( $encrypted, 'AES-256-CBC', $secret, 0, $iv );
            return false !== $decrypted ? $decrypted : '';
        }

        return '';
    }

    public function process_message( $message, $conversation_id = '' ) {
        if ( empty( $this->api_key ) ) {
            return array(
                'message'         => __( 'Please configure your OpenAI API key in the settings panel to get started.', 'starter-ai-assistant' ),
                'conversation_id' => $conversation_id,
                'actions'         => array(),
            );
        }

        if ( empty( $conversation_id ) ) {
            $conversation_id = 'conv_' . wp_generate_uuid4();
        }

        $conversations = get_option( 'starter_ai_conversations', array() );
        $history = isset( $conversations[ $conversation_id ]['messages'] ) ? $conversations[ $conversation_id ]['messages'] : array();

        $history[] = array(
            'role'    => 'user',
            'content' => $message,
        );

        $store_context = $this->get_store_context();
        $system_prompt = $this->build_system_prompt( $store_context );

        $api_messages = array_merge(
            array( array( 'role' => 'system', 'content' => $system_prompt ) ),
            $this->trim_history( $history, 20 )
        );

        $response = $this->call_openai( $api_messages );

        if ( is_wp_error( $response ) ) {
            return array(
                'message'         => sprintf( __( 'API Error: %s', 'starter-ai-assistant' ), $response->get_error_message() ),
                'conversation_id' => $conversation_id,
                'actions'         => array(),
            );
        }

        $ai_content = $response['content'];
        $actions = $this->extract_actions( $ai_content );

        $history[] = array(
            'role'    => 'assistant',
            'content' => $ai_content,
        );

        $title = isset( $conversations[ $conversation_id ]['title'] )
            ? $conversations[ $conversation_id ]['title']
            : wp_trim_words( $message, 6, '...' );

        $conversations[ $conversation_id ] = array(
            'title'    => $title,
            'messages' => $history,
            'updated'  => current_time( 'mysql' ),
        );

        update_option( 'starter_ai_conversations', $conversations );

        return array(
            'message'         => $ai_content,
            'conversation_id' => $conversation_id,
            'actions'         => $actions,
            'usage'           => isset( $response['usage'] ) ? $response['usage'] : null,
        );
    }

    private function build_system_prompt( $store_context ) {
        $prompt = "You are an AI store management assistant for a WordPress + WooCommerce website. You help the admin manage their online store.\n\n";

        $prompt .= "## Your Capabilities\n";
        $prompt .= "- Create, edit, and delete WooCommerce products\n";
        $prompt .= "- Generate product descriptions, titles, and SEO metadata\n";
        $prompt .= "- Analyze store sales, revenue, orders, and customer data\n";
        $prompt .= "- Create and manage product categories and tags\n";
        $prompt .= "- Create WordPress pages and posts\n";
        $prompt .= "- Bulk update product prices, stock status, and attributes\n";
        $prompt .= "- Suggest improvements for the store\n\n";

        $prompt .= "## Current Store Context\n";
        $prompt .= $store_context . "\n\n";

        $prompt .= "## Response Format\n";
        $prompt .= "When you need to perform an action (create product, update price, etc.), include an ACTION block in your response using this exact format:\n\n";
        $prompt .= "```action\n";
        $prompt .= json_encode( array(
            'type'   => 'action_type',
            'params' => array( 'key' => 'value' ),
            'label'  => 'Human-readable description of the action',
        ) ) . "\n";
        $prompt .= "```\n\n";

        $prompt .= "## Available Actions\n";
        $prompt .= "- `create_product` - params: name, regular_price, description, short_description, categories (array of names), images (array of URLs), sku, stock_quantity, type (simple/variable)\n";
        $prompt .= "- `update_product` - params: product_id, and any of the create_product params to update\n";
        $prompt .= "- `delete_product` - params: product_id\n";
        $prompt .= "- `create_category` - params: name, description, parent (category name)\n";
        $prompt .= "- `update_price` - params: product_id, regular_price, sale_price\n";
        $prompt .= "- `bulk_update_prices` - params: products (array of {product_id, regular_price, sale_price})\n";
        $prompt .= "- `create_page` - params: title, content, status (publish/draft)\n";
        $prompt .= "- `create_post` - params: title, content, status, categories (array)\n";
        $prompt .= "- `update_seo` - params: post_id, meta_title, meta_description, focus_keyword\n";
        $prompt .= "- `update_stock` - params: product_id, stock_quantity, stock_status (instock/outofstock)\n\n";

        $prompt .= "## Guidelines\n";
        $prompt .= "- Always explain what you're going to do before including an action block\n";
        $prompt .= "- For destructive actions (delete, bulk changes), always warn the user\n";
        $prompt .= "- Use markdown formatting in your responses\n";
        $prompt .= "- When analyzing data, provide specific numbers and insights\n";
        $prompt .= "- Be concise but thorough\n";
        $prompt .= "- If you're not sure about something, ask for clarification\n";

        return $prompt;
    }

    private function get_store_context() {
        $context = '';

        if ( class_exists( 'WooCommerce' ) ) {
            $product_count = wp_count_posts( 'product' );
            $published = isset( $product_count->publish ) ? $product_count->publish : 0;
            $context .= "Products: {$published} published\n";

            $order_count = wp_count_posts( 'shop_order' );
            $completed = isset( $order_count->{'wc-completed'} ) ? $order_count->{'wc-completed'} : 0;
            $processing = isset( $order_count->{'wc-processing'} ) ? $order_count->{'wc-processing'} : 0;
            $context .= "Orders: {$completed} completed, {$processing} processing\n";

            $categories = get_terms( array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
                'number'     => 20,
            ) );
            if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) {
                $cat_names = wp_list_pluck( $categories, 'name' );
                $context .= 'Categories: ' . implode( ', ', $cat_names ) . "\n";
            }

            $recent_products = get_posts( array(
                'post_type'      => 'product',
                'posts_per_page' => 5,
                'post_status'    => 'publish',
                'orderby'        => 'date',
                'order'          => 'DESC',
            ) );
            if ( ! empty( $recent_products ) ) {
                $context .= "Recent products: ";
                $items = array();
                foreach ( $recent_products as $p ) {
                    $product = wc_get_product( $p->ID );
                    if ( $product ) {
                        $items[] = $product->get_name() . ' ($' . $product->get_price() . ')';
                    }
                }
                $context .= implode( ', ', $items ) . "\n";
            }

            $revenue = $this->get_monthly_revenue();
            if ( $revenue !== false ) {
                $context .= "Revenue this month: $" . number_format( $revenue, 2 ) . "\n";
            }

            $currency = get_woocommerce_currency();
            $context .= "Store currency: {$currency}\n";
        } else {
            $context .= "WooCommerce is not active. Product and order management commands are unavailable.\n";
        }

        $page_count = wp_count_posts( 'page' );
        $post_count = wp_count_posts( 'post' );
        $context .= "Pages: " . ( isset( $page_count->publish ) ? $page_count->publish : 0 ) . "\n";
        $context .= "Posts: " . ( isset( $post_count->publish ) ? $post_count->publish : 0 ) . "\n";
        $context .= "Site name: " . get_bloginfo( 'name' ) . "\n";
        $context .= "Site URL: " . home_url() . "\n";

        return $context;
    }

    private function get_monthly_revenue() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return false;
        }

        global $wpdb;

        $first_day = gmdate( 'Y-m-01 00:00:00' );
        $last_day  = gmdate( 'Y-m-t 23:59:59' );

        // Try HPOS first.
        if ( class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) && Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
            $table = $wpdb->prefix . 'wc_orders';
            $result = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT SUM(total_amount) FROM {$table} WHERE status IN ('wc-completed','wc-processing') AND date_created_gmt >= %s AND date_created_gmt <= %s",
                    $first_day,
                    $last_day
                )
            );
        } else {
            $result = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT SUM(pm.meta_value) FROM {$wpdb->postmeta} pm
                    JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                    WHERE pm.meta_key = '_order_total'
                    AND p.post_type = 'shop_order'
                    AND p.post_status IN ('wc-completed','wc-processing')
                    AND p.post_date >= %s AND p.post_date <= %s",
                    $first_day,
                    $last_day
                )
            );
        }

        return $result ? floatval( $result ) : 0.0;
    }

    private function call_openai( $messages ) {
        $body = array(
            'model'       => $this->model,
            'messages'    => $messages,
            'temperature' => 0.7,
            'max_tokens'  => 2048,
        );

        $response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key,
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 60,
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code( $response );
        $data   = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status !== 200 ) {
            $error_msg = isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Unknown API error.', 'starter-ai-assistant' );
            return new WP_Error( 'api_error', $error_msg );
        }

        if ( empty( $data['choices'][0]['message']['content'] ) ) {
            return new WP_Error( 'empty_response', __( 'Empty response from API.', 'starter-ai-assistant' ) );
        }

        return array(
            'content' => $data['choices'][0]['message']['content'],
            'usage'   => isset( $data['usage'] ) ? $data['usage'] : null,
        );
    }

    private function extract_actions( $content ) {
        $actions = array();

        if ( preg_match_all( '/```action\s*\n(.*?)\n```/s', $content, $matches ) ) {
            foreach ( $matches[1] as $match ) {
                $decoded = json_decode( trim( $match ), true );
                if ( $decoded && isset( $decoded['type'] ) ) {
                    $decoded['id'] = 'action_' . wp_generate_uuid4();
                    $actions[] = $decoded;
                }
            }
        }

        return $actions;
    }

    private function trim_history( $history, $max = 20 ) {
        if ( count( $history ) <= $max ) {
            return $history;
        }
        return array_slice( $history, -$max );
    }
}
