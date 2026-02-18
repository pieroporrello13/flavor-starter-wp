<?php
/**
 * Plugin Name: Starter Shopify Importer
 * Description: Import products from any Shopify store into WooCommerce. Enter a store URL, preview products, and import with one click.
 * Version: 1.0.0
 * Author: flavor starter
 * Text Domain: starter-shopify-importer
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SSI_VERSION', '1.0.0' );
define( 'SSI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SSI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

final class Starter_Shopify_Importer {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        require_once SSI_PLUGIN_DIR . 'includes/class-shopify-scraper.php';
        require_once SSI_PLUGIN_DIR . 'includes/class-product-mapper.php';
        require_once SSI_PLUGIN_DIR . 'includes/class-image-handler.php';
        require_once SSI_PLUGIN_DIR . 'includes/class-import-queue.php';
    }

    private function init_hooks() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // AJAX endpoints.
        add_action( 'wp_ajax_ssi_fetch_products', array( $this, 'ajax_fetch_products' ) );
        add_action( 'wp_ajax_ssi_import_products', array( $this, 'ajax_import_products' ) );
        add_action( 'wp_ajax_ssi_import_status', array( $this, 'ajax_import_status' ) );
        add_action( 'wp_ajax_ssi_cancel_import', array( $this, 'ajax_cancel_import' ) );

        // Background processing cron.
        add_action( 'ssi_process_import_batch', array( $this, 'cron_process_batch' ) );
    }

    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __( 'Shopify Importer', 'starter-shopify-importer' ),
            __( 'Shopify Import', 'starter-shopify-importer' ),
            'manage_woocommerce',
            'starter-shopify-importer',
            array( $this, 'render_admin_page' )
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'woocommerce_page_starter-shopify-importer' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'ssi-admin',
            SSI_PLUGIN_URL . 'admin/css/importer.css',
            array(),
            SSI_VERSION
        );

        wp_enqueue_script(
            'ssi-admin',
            SSI_PLUGIN_URL . 'admin/js/importer.js',
            array( 'jquery' ),
            SSI_VERSION,
            true
        );

        wp_localize_script( 'ssi-admin', 'ssiData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'ssi_nonce' ),
        ) );
    }

    public function render_admin_page() {
        include SSI_PLUGIN_DIR . 'admin/views/import-page.php';
    }

    /* ------------------------------------------------------------------
     * AJAX: Fetch products from a Shopify store
     * ----------------------------------------------------------------*/

    public function ajax_fetch_products() {
        check_ajax_referer( 'ssi_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-shopify-importer' ) );
        }

        $url  = isset( $_POST['store_url'] ) ? esc_url_raw( wp_unslash( $_POST['store_url'] ) ) : '';
        $page = isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1;

        if ( empty( $url ) ) {
            wp_send_json_error( __( 'Please enter a valid Shopify store URL.', 'starter-shopify-importer' ) );
        }

        $scraper  = new SSI_Shopify_Scraper( $url );
        $products = $scraper->fetch_products( $page );

        if ( is_wp_error( $products ) ) {
            wp_send_json_error( $products->get_error_message() );
        }

        wp_send_json_success( $products );
    }

    /* ------------------------------------------------------------------
     * AJAX: Start import of selected products
     * ----------------------------------------------------------------*/

    public function ajax_import_products() {
        check_ajax_referer( 'ssi_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-shopify-importer' ) );
        }

        $raw = isset( $_POST['products'] ) ? wp_unslash( $_POST['products'] ) : '';
        $products = json_decode( $raw, true );

        if ( empty( $products ) || ! is_array( $products ) ) {
            wp_send_json_error( __( 'No products selected.', 'starter-shopify-importer' ) );
        }

        $store_url = isset( $_POST['store_url'] ) ? esc_url_raw( wp_unslash( $_POST['store_url'] ) ) : '';

        $queue  = new SSI_Import_Queue();
        $job_id = $queue->create_job( $products, $store_url );

        // Schedule immediate background processing.
        if ( ! wp_next_scheduled( 'ssi_process_import_batch', array( $job_id ) ) ) {
            wp_schedule_single_event( time(), 'ssi_process_import_batch', array( $job_id ) );
        }

        // Also run the first batch right now for responsiveness.
        $queue->process_batch( $job_id );

        wp_send_json_success( array(
            'job_id'  => $job_id,
            'total'   => count( $products ),
            'message' => __( 'Import started.', 'starter-shopify-importer' ),
        ) );
    }

    /* ------------------------------------------------------------------
     * AJAX: Check import status
     * ----------------------------------------------------------------*/

    public function ajax_import_status() {
        check_ajax_referer( 'ssi_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-shopify-importer' ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

        if ( empty( $job_id ) ) {
            wp_send_json_error( __( 'Invalid job ID.', 'starter-shopify-importer' ) );
        }

        $queue  = new SSI_Import_Queue();
        $status = $queue->get_status( $job_id );

        if ( is_wp_error( $status ) ) {
            wp_send_json_error( $status->get_error_message() );
        }

        wp_send_json_success( $status );
    }

    /* ------------------------------------------------------------------
     * AJAX: Cancel import
     * ----------------------------------------------------------------*/

    public function ajax_cancel_import() {
        check_ajax_referer( 'ssi_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-shopify-importer' ) );
        }

        $job_id = isset( $_POST['job_id'] ) ? sanitize_text_field( wp_unslash( $_POST['job_id'] ) ) : '';

        if ( empty( $job_id ) ) {
            wp_send_json_error( __( 'Invalid job ID.', 'starter-shopify-importer' ) );
        }

        $queue = new SSI_Import_Queue();
        $queue->cancel_job( $job_id );

        wp_send_json_success( __( 'Import cancelled.', 'starter-shopify-importer' ) );
    }

    /* ------------------------------------------------------------------
     * Cron: Process import batch in background
     * ----------------------------------------------------------------*/

    public function cron_process_batch( $job_id ) {
        $queue  = new SSI_Import_Queue();
        $status = $queue->get_status( $job_id );

        if ( is_wp_error( $status ) || 'completed' === $status['status'] || 'cancelled' === $status['status'] ) {
            return;
        }

        $queue->process_batch( $job_id );

        // If not done, schedule the next batch.
        $status = $queue->get_status( $job_id );
        if ( ! is_wp_error( $status ) && 'processing' === $status['status'] ) {
            wp_schedule_single_event( time() + 1, 'ssi_process_import_batch', array( $job_id ) );
        }
    }
}

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            esc_html_e( 'Starter Shopify Importer requires WooCommerce to be installed and active.', 'starter-shopify-importer' );
            echo '</p></div>';
        } );
        return;
    }
    Starter_Shopify_Importer::instance();
} );
