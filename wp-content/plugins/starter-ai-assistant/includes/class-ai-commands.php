<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_AI_Commands {

    public function get_store_analytics() {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'error' => 'WooCommerce is not active.' );
        }

        global $wpdb;

        $first_day = gmdate( 'Y-m-01 00:00:00' );
        $last_day  = gmdate( 'Y-m-t 23:59:59' );

        $analytics = array(
            'period'          => gmdate( 'F Y' ),
            'total_products'  => 0,
            'total_orders'    => 0,
            'revenue'         => 0,
            'avg_order_value' => 0,
            'top_products'    => array(),
            'recent_orders'   => array(),
            'low_stock'       => array(),
        );

        $product_count = wp_count_posts( 'product' );
        $analytics['total_products'] = isset( $product_count->publish ) ? (int) $product_count->publish : 0;

        $use_hpos = class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' )
            && Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

        if ( $use_hpos ) {
            $table = $wpdb->prefix . 'wc_orders';

            $order_data = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT COUNT(*) as total, COALESCE(SUM(total_amount),0) as revenue
                    FROM {$table}
                    WHERE status IN ('wc-completed','wc-processing')
                    AND date_created_gmt >= %s AND date_created_gmt <= %s",
                    $first_day,
                    $last_day
                )
            );

            $analytics['total_orders'] = (int) $order_data->total;
            $analytics['revenue']      = floatval( $order_data->revenue );
        } else {
            $order_data = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT COUNT(*) as total, COALESCE(SUM(pm.meta_value),0) as revenue
                    FROM {$wpdb->posts} p
                    JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_order_total'
                    WHERE p.post_type = 'shop_order'
                    AND p.post_status IN ('wc-completed','wc-processing')
                    AND p.post_date >= %s AND p.post_date <= %s",
                    $first_day,
                    $last_day
                )
            );

            $analytics['total_orders'] = (int) $order_data->total;
            $analytics['revenue']      = floatval( $order_data->revenue );
        }

        if ( $analytics['total_orders'] > 0 ) {
            $analytics['avg_order_value'] = round( $analytics['revenue'] / $analytics['total_orders'], 2 );
        }

        $top_products = $wpdb->get_results(
            "SELECT oi.order_item_name as name, SUM(oim.meta_value) as qty
            FROM {$wpdb->prefix}woocommerce_order_items oi
            JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim ON oi.order_item_id = oim.order_item_id AND oim.meta_key = '_qty'
            WHERE oi.order_item_type = 'line_item'
            GROUP BY oi.order_item_name
            ORDER BY qty DESC
            LIMIT 5"
        );

        if ( $top_products ) {
            foreach ( $top_products as $tp ) {
                $analytics['top_products'][] = array(
                    'name' => $tp->name,
                    'qty'  => (int) $tp->qty,
                );
            }
        }

        $low_stock_products = wc_get_products( array(
            'limit'        => 10,
            'stock_status' => 'instock',
            'meta_key'     => '_stock',
            'meta_value'   => 5,
            'meta_compare' => '<=',
            'meta_type'    => 'NUMERIC',
            'orderby'      => 'meta_value_num',
            'order'        => 'ASC',
        ) );

        foreach ( $low_stock_products as $product ) {
            $analytics['low_stock'][] = array(
                'id'    => $product->get_id(),
                'name'  => $product->get_name(),
                'stock' => $product->get_stock_quantity(),
            );
        }

        return $analytics;
    }

    public function get_products_list( $args = array() ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array();
        }

        $defaults = array(
            'limit'   => 20,
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => 'publish',
        );
        $args = wp_parse_args( $args, $defaults );

        $products = wc_get_products( $args );
        $list = array();

        foreach ( $products as $product ) {
            $list[] = array(
                'id'             => $product->get_id(),
                'name'           => $product->get_name(),
                'price'          => $product->get_price(),
                'regular_price'  => $product->get_regular_price(),
                'sale_price'     => $product->get_sale_price(),
                'sku'            => $product->get_sku(),
                'stock_quantity' => $product->get_stock_quantity(),
                'stock_status'   => $product->get_stock_status(),
                'categories'     => wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) ),
                'type'           => $product->get_type(),
            );
        }

        return $list;
    }

    public function search_products( $query ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array();
        }

        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            's'              => $query,
            'posts_per_page' => 10,
        );

        $search = new WP_Query( $args );
        $results = array();

        if ( $search->have_posts() ) {
            while ( $search->have_posts() ) {
                $search->the_post();
                $product = wc_get_product( get_the_ID() );
                if ( $product ) {
                    $results[] = array(
                        'id'    => $product->get_id(),
                        'name'  => $product->get_name(),
                        'price' => $product->get_price(),
                        'sku'   => $product->get_sku(),
                    );
                }
            }
            wp_reset_postdata();
        }

        return $results;
    }

    public function get_orders_summary( $period = 'month' ) {
        if ( ! class_exists( 'WooCommerce' ) ) {
            return array( 'error' => 'WooCommerce is not active.' );
        }

        switch ( $period ) {
            case 'week':
                $date_from = gmdate( 'Y-m-d', strtotime( '-7 days' ) );
                break;
            case 'year':
                $date_from = gmdate( 'Y-01-01' );
                break;
            case 'month':
            default:
                $date_from = gmdate( 'Y-m-01' );
                break;
        }

        $orders = wc_get_orders( array(
            'limit'      => -1,
            'status'     => array( 'completed', 'processing' ),
            'date_after' => $date_from,
        ) );

        $total_revenue = 0;
        $total_items   = 0;
        $statuses      = array();

        foreach ( $orders as $order ) {
            $total_revenue += $order->get_total();
            $total_items   += $order->get_item_count();

            $status = $order->get_status();
            if ( ! isset( $statuses[ $status ] ) ) {
                $statuses[ $status ] = 0;
            }
            $statuses[ $status ]++;
        }

        return array(
            'period'         => $period,
            'date_from'      => $date_from,
            'total_orders'   => count( $orders ),
            'total_revenue'  => round( $total_revenue, 2 ),
            'total_items'    => $total_items,
            'avg_order'      => count( $orders ) > 0 ? round( $total_revenue / count( $orders ), 2 ) : 0,
            'by_status'      => $statuses,
        );
    }
}
