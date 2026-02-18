<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_AI_Actions {

    public function execute( $action_data ) {
        $type = isset( $action_data['type'] ) ? sanitize_text_field( $action_data['type'] ) : '';
        $params = isset( $action_data['params'] ) ? $action_data['params'] : array();

        switch ( $type ) {
            case 'create_product':
                return $this->create_product( $params );
            case 'update_product':
                return $this->update_product( $params );
            case 'delete_product':
                return $this->delete_product( $params );
            case 'create_category':
                return $this->create_category( $params );
            case 'update_price':
                return $this->update_price( $params );
            case 'bulk_update_prices':
                return $this->bulk_update_prices( $params );
            case 'create_page':
                return $this->create_page( $params );
            case 'create_post':
                return $this->create_post( $params );
            case 'update_seo':
                return $this->update_seo( $params );
            case 'update_stock':
                return $this->update_stock( $params );
            default:
                return array(
                    'success' => false,
                    'message' => sprintf( __( 'Unknown action type: %s', 'starter-ai-assistant' ), $type ),
                );
        }
    }

    public function rollback( $action_log ) {
        $type = isset( $action_log['type'] ) ? $action_log['type'] : '';
        $result = isset( $action_log['result'] ) ? $action_log['result'] : array();

        switch ( $type ) {
            case 'create_product':
                if ( isset( $result['product_id'] ) ) {
                    wp_delete_post( $result['product_id'], true );
                    return array( 'success' => true, 'message' => __( 'Product deleted (rollback).', 'starter-ai-assistant' ) );
                }
                break;
            case 'create_page':
            case 'create_post':
                if ( isset( $result['post_id'] ) ) {
                    wp_delete_post( $result['post_id'], true );
                    return array( 'success' => true, 'message' => __( 'Content deleted (rollback).', 'starter-ai-assistant' ) );
                }
                break;
            case 'create_category':
                if ( isset( $result['term_id'] ) ) {
                    wp_delete_term( $result['term_id'], 'product_cat' );
                    return array( 'success' => true, 'message' => __( 'Category deleted (rollback).', 'starter-ai-assistant' ) );
                }
                break;
        }

        return array( 'success' => false, 'message' => __( 'Rollback not available for this action.', 'starter-ai-assistant' ) );
    }

    private function create_product( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $name = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';
        if ( empty( $name ) ) {
            return array( 'success' => false, 'message' => __( 'Product name is required.', 'starter-ai-assistant' ) );
        }

        $type = isset( $params['type'] ) ? sanitize_text_field( $params['type'] ) : 'simple';

        if ( $type === 'variable' ) {
            $product = new WC_Product_Variable();
        } else {
            $product = new WC_Product_Simple();
        }

        $product->set_name( $name );

        if ( isset( $params['regular_price'] ) ) {
            $product->set_regular_price( sanitize_text_field( $params['regular_price'] ) );
        }
        if ( isset( $params['sale_price'] ) ) {
            $product->set_sale_price( sanitize_text_field( $params['sale_price'] ) );
        }
        if ( isset( $params['description'] ) ) {
            $product->set_description( wp_kses_post( $params['description'] ) );
        }
        if ( isset( $params['short_description'] ) ) {
            $product->set_short_description( wp_kses_post( $params['short_description'] ) );
        }
        if ( isset( $params['sku'] ) ) {
            $product->set_sku( sanitize_text_field( $params['sku'] ) );
        }
        if ( isset( $params['stock_quantity'] ) ) {
            $product->set_manage_stock( true );
            $product->set_stock_quantity( absint( $params['stock_quantity'] ) );
        }

        $product->set_status( 'publish' );
        $product_id = $product->save();

        if ( ! $product_id ) {
            return array( 'success' => false, 'message' => __( 'Failed to create product.', 'starter-ai-assistant' ) );
        }

        if ( ! empty( $params['categories'] ) && is_array( $params['categories'] ) ) {
            $cat_ids = array();
            foreach ( $params['categories'] as $cat_name ) {
                $term = term_exists( sanitize_text_field( $cat_name ), 'product_cat' );
                if ( ! $term ) {
                    $term = wp_insert_term( sanitize_text_field( $cat_name ), 'product_cat' );
                }
                if ( ! is_wp_error( $term ) ) {
                    $cat_ids[] = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
                }
            }
            if ( ! empty( $cat_ids ) ) {
                wp_set_object_terms( $product_id, $cat_ids, 'product_cat' );
            }
        }

        if ( ! empty( $params['images'] ) && is_array( $params['images'] ) ) {
            $image_ids = array();
            foreach ( $params['images'] as $image_url ) {
                $attach_id = $this->upload_image_from_url( $image_url, $product_id );
                if ( $attach_id ) {
                    $image_ids[] = $attach_id;
                }
            }
            if ( ! empty( $image_ids ) ) {
                $product = wc_get_product( $product_id );
                $product->set_image_id( $image_ids[0] );
                if ( count( $image_ids ) > 1 ) {
                    $product->set_gallery_image_ids( array_slice( $image_ids, 1 ) );
                }
                $product->save();
            }
        }

        $this->log_action( 'create_product', $params, array( 'product_id' => $product_id ) );

        return array(
            'success'    => true,
            'message'    => sprintf( __( 'Product "%s" created successfully (ID: %d).', 'starter-ai-assistant' ), $name, $product_id ),
            'product_id' => $product_id,
            'edit_url'   => admin_url( 'post.php?post=' . $product_id . '&action=edit' ),
        );
    }

    private function update_product( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
        if ( ! $product_id ) {
            return array( 'success' => false, 'message' => __( 'Product ID is required.', 'starter-ai-assistant' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'success' => false, 'message' => __( 'Product not found.', 'starter-ai-assistant' ) );
        }

        if ( isset( $params['name'] ) ) {
            $product->set_name( sanitize_text_field( $params['name'] ) );
        }
        if ( isset( $params['regular_price'] ) ) {
            $product->set_regular_price( sanitize_text_field( $params['regular_price'] ) );
        }
        if ( isset( $params['sale_price'] ) ) {
            $product->set_sale_price( sanitize_text_field( $params['sale_price'] ) );
        }
        if ( isset( $params['description'] ) ) {
            $product->set_description( wp_kses_post( $params['description'] ) );
        }
        if ( isset( $params['short_description'] ) ) {
            $product->set_short_description( wp_kses_post( $params['short_description'] ) );
        }
        if ( isset( $params['sku'] ) ) {
            $product->set_sku( sanitize_text_field( $params['sku'] ) );
        }
        if ( isset( $params['stock_quantity'] ) ) {
            $product->set_manage_stock( true );
            $product->set_stock_quantity( absint( $params['stock_quantity'] ) );
        }

        $product->save();

        $this->log_action( 'update_product', $params, array( 'product_id' => $product_id ) );

        return array(
            'success'    => true,
            'message'    => sprintf( __( 'Product "%s" updated successfully.', 'starter-ai-assistant' ), $product->get_name() ),
            'product_id' => $product_id,
        );
    }

    private function delete_product( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
        if ( ! $product_id ) {
            return array( 'success' => false, 'message' => __( 'Product ID is required.', 'starter-ai-assistant' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'success' => false, 'message' => __( 'Product not found.', 'starter-ai-assistant' ) );
        }

        $name = $product->get_name();
        $product->delete( true );

        $this->log_action( 'delete_product', $params, array( 'product_id' => $product_id, 'name' => $name ) );

        return array(
            'success' => true,
            'message' => sprintf( __( 'Product "%s" (ID: %d) deleted.', 'starter-ai-assistant' ), $name, $product_id ),
        );
    }

    private function create_category( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $name = isset( $params['name'] ) ? sanitize_text_field( $params['name'] ) : '';
        if ( empty( $name ) ) {
            return array( 'success' => false, 'message' => __( 'Category name is required.', 'starter-ai-assistant' ) );
        }

        $args = array();
        if ( ! empty( $params['description'] ) ) {
            $args['description'] = sanitize_textarea_field( $params['description'] );
        }
        if ( ! empty( $params['parent'] ) ) {
            $parent = get_term_by( 'name', sanitize_text_field( $params['parent'] ), 'product_cat' );
            if ( $parent ) {
                $args['parent'] = $parent->term_id;
            }
        }

        $term = wp_insert_term( $name, 'product_cat', $args );

        if ( is_wp_error( $term ) ) {
            return array( 'success' => false, 'message' => $term->get_error_message() );
        }

        $this->log_action( 'create_category', $params, array( 'term_id' => $term['term_id'] ) );

        return array(
            'success' => true,
            'message' => sprintf( __( 'Category "%s" created (ID: %d).', 'starter-ai-assistant' ), $name, $term['term_id'] ),
            'term_id' => $term['term_id'],
        );
    }

    private function update_price( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'success' => false, 'message' => __( 'Product not found.', 'starter-ai-assistant' ) );
        }

        if ( isset( $params['regular_price'] ) ) {
            $product->set_regular_price( sanitize_text_field( $params['regular_price'] ) );
        }
        if ( isset( $params['sale_price'] ) ) {
            $product->set_sale_price( sanitize_text_field( $params['sale_price'] ) );
        }

        $product->save();

        return array(
            'success' => true,
            'message' => sprintf( __( 'Price updated for "%s".', 'starter-ai-assistant' ), $product->get_name() ),
        );
    }

    private function bulk_update_prices( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $products = isset( $params['products'] ) ? $params['products'] : array();
        if ( empty( $products ) || ! is_array( $products ) ) {
            return array( 'success' => false, 'message' => __( 'No products provided for bulk update.', 'starter-ai-assistant' ) );
        }

        $updated = 0;
        $errors  = array();

        foreach ( $products as $item ) {
            $pid = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
            $product = wc_get_product( $pid );
            if ( ! $product ) {
                $errors[] = sprintf( __( 'Product %d not found.', 'starter-ai-assistant' ), $pid );
                continue;
            }

            if ( isset( $item['regular_price'] ) ) {
                $product->set_regular_price( sanitize_text_field( $item['regular_price'] ) );
            }
            if ( isset( $item['sale_price'] ) ) {
                $product->set_sale_price( sanitize_text_field( $item['sale_price'] ) );
            }

            $product->save();
            $updated++;
        }

        $this->log_action( 'bulk_update_prices', $params, array( 'updated' => $updated ) );

        $msg = sprintf( __( '%d products updated.', 'starter-ai-assistant' ), $updated );
        if ( ! empty( $errors ) ) {
            $msg .= ' ' . implode( ' ', $errors );
        }

        return array(
            'success' => true,
            'message' => $msg,
            'updated' => $updated,
        );
    }

    private function create_page( $params ) {
        $title = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
        if ( empty( $title ) ) {
            return array( 'success' => false, 'message' => __( 'Page title is required.', 'starter-ai-assistant' ) );
        }

        $post_id = wp_insert_post( array(
            'post_title'   => $title,
            'post_content' => isset( $params['content'] ) ? wp_kses_post( $params['content'] ) : '',
            'post_status'  => isset( $params['status'] ) ? sanitize_text_field( $params['status'] ) : 'draft',
            'post_type'    => 'page',
        ) );

        if ( is_wp_error( $post_id ) ) {
            return array( 'success' => false, 'message' => $post_id->get_error_message() );
        }

        $this->log_action( 'create_page', $params, array( 'post_id' => $post_id ) );

        return array(
            'success'  => true,
            'message'  => sprintf( __( 'Page "%s" created (ID: %d).', 'starter-ai-assistant' ), $title, $post_id ),
            'post_id'  => $post_id,
            'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
        );
    }

    private function create_post( $params ) {
        $title = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
        if ( empty( $title ) ) {
            return array( 'success' => false, 'message' => __( 'Post title is required.', 'starter-ai-assistant' ) );
        }

        $post_data = array(
            'post_title'   => $title,
            'post_content' => isset( $params['content'] ) ? wp_kses_post( $params['content'] ) : '',
            'post_status'  => isset( $params['status'] ) ? sanitize_text_field( $params['status'] ) : 'draft',
            'post_type'    => 'post',
        );

        $post_id = wp_insert_post( $post_data );

        if ( is_wp_error( $post_id ) ) {
            return array( 'success' => false, 'message' => $post_id->get_error_message() );
        }

        if ( ! empty( $params['categories'] ) && is_array( $params['categories'] ) ) {
            $cat_ids = array();
            foreach ( $params['categories'] as $cat_name ) {
                $cat = get_cat_ID( sanitize_text_field( $cat_name ) );
                if ( ! $cat ) {
                    $cat = wp_create_category( sanitize_text_field( $cat_name ) );
                }
                if ( $cat ) {
                    $cat_ids[] = $cat;
                }
            }
            if ( ! empty( $cat_ids ) ) {
                wp_set_post_categories( $post_id, $cat_ids );
            }
        }

        $this->log_action( 'create_post', $params, array( 'post_id' => $post_id ) );

        return array(
            'success'  => true,
            'message'  => sprintf( __( 'Post "%s" created (ID: %d).', 'starter-ai-assistant' ), $title, $post_id ),
            'post_id'  => $post_id,
            'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
        );
    }

    private function update_seo( $params ) {
        $post_id = isset( $params['post_id'] ) ? absint( $params['post_id'] ) : 0;
        if ( ! $post_id || ! get_post( $post_id ) ) {
            return array( 'success' => false, 'message' => __( 'Invalid post ID.', 'starter-ai-assistant' ) );
        }

        $updated = array();

        // Yoast SEO support.
        if ( defined( 'WPSEO_VERSION' ) ) {
            if ( isset( $params['meta_title'] ) ) {
                update_post_meta( $post_id, '_yoast_wpseo_title', sanitize_text_field( $params['meta_title'] ) );
                $updated[] = 'title';
            }
            if ( isset( $params['meta_description'] ) ) {
                update_post_meta( $post_id, '_yoast_wpseo_metadesc', sanitize_text_field( $params['meta_description'] ) );
                $updated[] = 'description';
            }
            if ( isset( $params['focus_keyword'] ) ) {
                update_post_meta( $post_id, '_yoast_wpseo_focuskw', sanitize_text_field( $params['focus_keyword'] ) );
                $updated[] = 'focus keyword';
            }
        }
        // Rank Math support.
        elseif ( class_exists( 'RankMath' ) ) {
            if ( isset( $params['meta_title'] ) ) {
                update_post_meta( $post_id, 'rank_math_title', sanitize_text_field( $params['meta_title'] ) );
                $updated[] = 'title';
            }
            if ( isset( $params['meta_description'] ) ) {
                update_post_meta( $post_id, 'rank_math_description', sanitize_text_field( $params['meta_description'] ) );
                $updated[] = 'description';
            }
            if ( isset( $params['focus_keyword'] ) ) {
                update_post_meta( $post_id, 'rank_math_focus_keyword', sanitize_text_field( $params['focus_keyword'] ) );
                $updated[] = 'focus keyword';
            }
        }
        // Generic fallback.
        else {
            if ( isset( $params['meta_title'] ) ) {
                update_post_meta( $post_id, '_starter_seo_title', sanitize_text_field( $params['meta_title'] ) );
                $updated[] = 'title';
            }
            if ( isset( $params['meta_description'] ) ) {
                update_post_meta( $post_id, '_starter_seo_description', sanitize_text_field( $params['meta_description'] ) );
                $updated[] = 'description';
            }
            if ( isset( $params['focus_keyword'] ) ) {
                update_post_meta( $post_id, '_starter_seo_keyword', sanitize_text_field( $params['focus_keyword'] ) );
                $updated[] = 'focus keyword';
            }
        }

        if ( empty( $updated ) ) {
            return array( 'success' => false, 'message' => __( 'No SEO fields to update.', 'starter-ai-assistant' ) );
        }

        return array(
            'success' => true,
            'message' => sprintf(
                __( 'SEO updated for post %d: %s.', 'starter-ai-assistant' ),
                $post_id,
                implode( ', ', $updated )
            ),
        );
    }

    private function update_stock( $params ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'success' => false, 'message' => __( 'WooCommerce is not active.', 'starter-ai-assistant' ) );
        }

        $product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'success' => false, 'message' => __( 'Product not found.', 'starter-ai-assistant' ) );
        }

        if ( isset( $params['stock_quantity'] ) ) {
            $product->set_manage_stock( true );
            $product->set_stock_quantity( absint( $params['stock_quantity'] ) );
        }
        if ( isset( $params['stock_status'] ) ) {
            $product->set_stock_status( sanitize_text_field( $params['stock_status'] ) );
        }

        $product->save();

        return array(
            'success' => true,
            'message' => sprintf( __( 'Stock updated for "%s".', 'starter-ai-assistant' ), $product->get_name() ),
        );
    }

    private function upload_image_from_url( $url, $post_id = 0 ) {
        if ( ! function_exists( 'media_sideload_image' ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        $attachment_id = media_sideload_image( esc_url_raw( $url ), $post_id, null, 'id' );

        if ( is_wp_error( $attachment_id ) ) {
            return false;
        }

        return $attachment_id;
    }

    private function log_action( $type, $params, $result ) {
        $log = get_option( 'starter_ai_action_log', array() );

        $log[] = array(
            'type'      => $type,
            'params'    => $params,
            'result'    => $result,
            'user_id'   => get_current_user_id(),
            'timestamp' => current_time( 'mysql' ),
        );

        // Keep last 100 entries.
        if ( count( $log ) > 100 ) {
            $log = array_slice( $log, -100 );
        }

        update_option( 'starter_ai_action_log', $log );
    }
}
