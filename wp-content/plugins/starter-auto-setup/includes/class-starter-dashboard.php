<?php
/**
 * Custom admin dashboard with store overview.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Dashboard {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        if ( ! get_option( 'starter_setup_completed' ) ) {
            return;
        }

        add_action( 'wp_dashboard_setup', array( $this, 'register_widgets' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_dashboard_styles' ) );
    }

    /**
     * Enqueue dashboard styles.
     */
    public function enqueue_dashboard_styles( $hook ) {
        if ( 'index.php' !== $hook ) {
            return;
        }

        wp_add_inline_style( 'dashboard', $this->get_dashboard_css() );
    }

    /**
     * Register dashboard widgets.
     */
    public function register_widgets() {
        wp_add_dashboard_widget(
            'starter_store_overview',
            'Store Overview',
            array( $this, 'render_store_overview' )
        );

        wp_add_dashboard_widget(
            'starter_quick_actions',
            'Quick Actions',
            array( $this, 'render_quick_actions' )
        );

        wp_add_dashboard_widget(
            'starter_setup_checklist',
            'Setup Checklist',
            array( $this, 'render_setup_checklist' )
        );

        wp_add_dashboard_widget(
            'starter_recent_orders',
            'Recent Orders',
            array( $this, 'render_recent_orders' )
        );

        // Move our widgets to the top.
        global $wp_meta_boxes;
        $normal = $wp_meta_boxes['dashboard']['normal']['core'];

        $our_widgets = array();
        $other_widgets = array();
        $starter_keys = array( 'starter_store_overview', 'starter_quick_actions', 'starter_setup_checklist', 'starter_recent_orders' );

        foreach ( $normal as $key => $widget ) {
            if ( in_array( $key, $starter_keys, true ) ) {
                $our_widgets[ $key ] = $widget;
            } else {
                $other_widgets[ $key ] = $widget;
            }
        }

        $wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $our_widgets, $other_widgets );
    }

    /**
     * Render store overview widget.
     */
    public function render_store_overview() {
        $product_count = wp_count_posts( 'product' );
        $published_products = isset( $product_count->publish ) ? $product_count->publish : 0;

        $order_count = 0;
        $revenue = 0;
        $pending_orders = 0;

        if ( class_exists( 'WC_Order_Query' ) ) {
            // Total orders.
            $orders_query = new WC_Order_Query( array(
                'status' => array( 'wc-completed', 'wc-processing', 'wc-on-hold' ),
                'return' => 'ids',
                'limit'  => -1,
            ) );
            $order_ids = $orders_query->get_orders();
            $order_count = count( $order_ids );

            // Revenue.
            foreach ( $order_ids as $order_id ) {
                $order = wc_get_order( $order_id );
                if ( $order ) {
                    $revenue += $order->get_total();
                }
            }

            // Pending orders.
            $pending_query = new WC_Order_Query( array(
                'status' => array( 'wc-processing', 'wc-on-hold' ),
                'return' => 'ids',
                'limit'  => -1,
            ) );
            $pending_orders = count( $pending_query->get_orders() );
        }

        $currency_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';

        echo '<div class="starter-overview-grid">';

        echo '<div class="starter-stat-card">';
        echo '<div class="starter-stat-number">' . esc_html( $published_products ) . '</div>';
        echo '<div class="starter-stat-label">Products</div>';
        echo '</div>';

        echo '<div class="starter-stat-card">';
        echo '<div class="starter-stat-number">' . esc_html( $order_count ) . '</div>';
        echo '<div class="starter-stat-label">Total Orders</div>';
        echo '</div>';

        echo '<div class="starter-stat-card">';
        echo '<div class="starter-stat-number">' . esc_html( $currency_symbol . number_format( $revenue, 2 ) ) . '</div>';
        echo '<div class="starter-stat-label">Revenue</div>';
        echo '</div>';

        echo '<div class="starter-stat-card">';
        echo '<div class="starter-stat-number">' . esc_html( $pending_orders ) . '</div>';
        echo '<div class="starter-stat-label">Pending Orders</div>';
        echo '</div>';

        echo '</div>';
    }

    /**
     * Render quick actions widget.
     */
    public function render_quick_actions() {
        $actions = array(
            array(
                'title' => 'Add Product',
                'url'   => admin_url( 'post-new.php?post_type=product' ),
                'icon'  => 'dashicons-cart',
                'color' => '#4f46e5',
            ),
            array(
                'title' => 'Import from Shopify',
                'url'   => admin_url( 'admin.php?page=starter-shopify-importer' ),
                'icon'  => 'dashicons-download',
                'color' => '#059669',
            ),
            array(
                'title' => 'Clone Landing Page',
                'url'   => admin_url( 'admin.php?page=starter-landing-cloner' ),
                'icon'  => 'dashicons-admin-page',
                'color' => '#d97706',
            ),
            array(
                'title' => 'AI Assistant',
                'url'   => admin_url( 'admin.php?page=starter-ai-assistant' ),
                'icon'  => 'dashicons-format-chat',
                'color' => '#7c3aed',
            ),
            array(
                'title' => 'View Orders',
                'url'   => admin_url( 'edit.php?post_type=shop_order' ),
                'icon'  => 'dashicons-list-view',
                'color' => '#0891b2',
            ),
            array(
                'title' => 'Re-run Setup',
                'url'   => admin_url( 'admin.php?page=starter-setup-wizard' ),
                'icon'  => 'dashicons-admin-generic',
                'color' => '#64748b',
            ),
        );

        echo '<div class="starter-actions-grid">';
        foreach ( $actions as $action ) {
            echo '<a href="' . esc_url( $action['url'] ) . '" class="starter-action-card" style="border-left-color: ' . esc_attr( $action['color'] ) . ';">';
            echo '<span class="dashicons ' . esc_attr( $action['icon'] ) . '" style="color: ' . esc_attr( $action['color'] ) . ';"></span>';
            echo '<span>' . esc_html( $action['title'] ) . '</span>';
            echo '</a>';
        }
        echo '</div>';
    }

    /**
     * Render setup checklist widget.
     */
    public function render_setup_checklist() {
        $checks = array(
            array(
                'label'    => 'Store name & info configured',
                'done'     => ! empty( get_option( 'blogname' ) ) && get_option( 'blogname' ) !== 'WordPress',
            ),
            array(
                'label'    => 'WooCommerce pages created',
                'done'     => ! empty( get_option( 'woocommerce_shop_page_id' ) ),
            ),
            array(
                'label'    => 'Payment gateway configured',
                'done'     => ! empty( get_option( 'starter_payment_gateways' ) ),
            ),
            array(
                'label'    => 'Shipping zones set up',
                'done'     => ! empty( get_option( 'starter_free_shipping_threshold' ) ),
            ),
            array(
                'label'    => 'Products added (at least 1)',
                'done'     => wp_count_posts( 'product' )->publish > 0,
            ),
            array(
                'label'    => 'Logo uploaded',
                'done'     => has_custom_logo(),
            ),
            array(
                'label'    => 'SSL certificate active',
                'done'     => is_ssl(),
            ),
            array(
                'label'    => 'Search engines allowed (go live)',
                'done'     => '1' === get_option( 'blog_public' ),
            ),
        );

        $completed = 0;
        foreach ( $checks as $check ) {
            if ( $check['done'] ) {
                $completed++;
            }
        }

        $percent = round( ( $completed / count( $checks ) ) * 100 );

        echo '<div class="starter-checklist">';
        echo '<div class="starter-checklist-progress">';
        echo '<div class="starter-progress-bar"><div class="starter-progress-fill" style="width: ' . esc_attr( $percent ) . '%;"></div></div>';
        echo '<span class="starter-progress-text">' . esc_html( $completed . '/' . count( $checks ) ) . ' complete</span>';
        echo '</div>';

        echo '<ul class="starter-checklist-items">';
        foreach ( $checks as $check ) {
            $class = $check['done'] ? 'completed' : 'pending';
            $icon  = $check['done'] ? 'dashicons-yes-alt' : 'dashicons-marker';
            echo '<li class="starter-check-item ' . esc_attr( $class ) . '">';
            echo '<span class="dashicons ' . esc_attr( $icon ) . '"></span>';
            echo '<span>' . esc_html( $check['label'] ) . '</span>';
            echo '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    /**
     * Render recent orders widget.
     */
    public function render_recent_orders() {
        if ( ! class_exists( 'WC_Order_Query' ) ) {
            echo '<p>WooCommerce is not active.</p>';
            return;
        }

        $orders_query = new WC_Order_Query( array(
            'limit'   => 5,
            'orderby' => 'date',
            'order'   => 'DESC',
            'return'  => 'objects',
        ) );

        $orders = $orders_query->get_orders();

        if ( empty( $orders ) ) {
            echo '<p class="starter-no-orders">No orders yet. Share your store link to start selling!</p>';
            return;
        }

        echo '<table class="starter-orders-table widefat striped">';
        echo '<thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th></tr></thead>';
        echo '<tbody>';

        foreach ( $orders as $order ) {
            $status_label = wc_get_order_status_name( $order->get_status() );
            echo '<tr>';
            echo '<td><a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a></td>';
            echo '<td>' . esc_html( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) . '</td>';
            echo '<td><span class="starter-order-status status-' . esc_attr( $order->get_status() ) . '">' . esc_html( $status_label ) . '</span></td>';
            echo '<td>' . wp_kses_post( $order->get_formatted_order_total() ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    /**
     * Dashboard CSS.
     */
    private function get_dashboard_css() {
        return '
        .starter-overview-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }
        .starter-stat-card {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #fff;
            padding: 20px 16px;
            border-radius: 10px;
            text-align: center;
        }
        .starter-stat-card:nth-child(2) { background: linear-gradient(135deg, #059669 0%, #10b981 100%); }
        .starter-stat-card:nth-child(3) { background: linear-gradient(135deg, #d97706 0%, #f59e0b 100%); }
        .starter-stat-card:nth-child(4) { background: linear-gradient(135deg, #0891b2 0%, #06b6d4 100%); }
        .starter-stat-number {
            font-size: 28px;
            font-weight: 700;
            line-height: 1.2;
        }
        .starter-stat-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 4px;
            opacity: 0.9;
        }
        .starter-actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .starter-action-card {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px;
            background: #f8fafc;
            border-left: 3px solid;
            border-radius: 6px;
            text-decoration: none;
            color: #1e293b;
            font-weight: 500;
            font-size: 13px;
            transition: background 0.15s, transform 0.15s;
        }
        .starter-action-card:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
            color: #1e293b;
        }
        .starter-action-card .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .starter-checklist-progress {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .starter-progress-bar {
            flex: 1;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }
        .starter-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
            border-radius: 4px;
            transition: width 0.3s;
        }
        .starter-progress-text {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
        }
        .starter-checklist-items {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .starter-check-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }
        .starter-check-item.completed .dashicons { color: #10b981; }
        .starter-check-item.pending .dashicons { color: #cbd5e1; }
        .starter-check-item.completed span:last-child { color: #64748b; }
        .starter-no-orders {
            text-align: center;
            color: #94a3b8;
            padding: 20px;
        }
        .starter-orders-table {
            font-size: 13px;
        }
        .starter-order-status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .starter-order-status.status-processing { background: #dbeafe; color: #1d4ed8; }
        .starter-order-status.status-completed { background: #dcfce7; color: #15803d; }
        .starter-order-status.status-on-hold { background: #fef3c7; color: #92400e; }
        .starter-order-status.status-pending { background: #f1f5f9; color: #475569; }
        @media (max-width: 782px) {
            .starter-overview-grid { grid-template-columns: repeat(2, 1fr); }
            .starter-actions-grid { grid-template-columns: repeat(2, 1fr); }
        }
        ';
    }
}
