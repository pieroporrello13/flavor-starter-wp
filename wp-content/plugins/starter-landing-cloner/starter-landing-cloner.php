<?php
/**
 * Plugin Name: Starter Landing Cloner
 * Description: Clone any landing page from a URL and recreate it as a WordPress page using Gutenberg blocks.
 * Version: 1.0.0
 * Author: flavor starter
 * Text Domain: starter-landing-cloner
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SLC_VERSION', '1.0.0' );
define( 'SLC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SLC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

final class Starter_Landing_Cloner {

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
        require_once SLC_PLUGIN_DIR . 'includes/class-page-scraper.php';
        require_once SLC_PLUGIN_DIR . 'includes/class-content-parser.php';
        require_once SLC_PLUGIN_DIR . 'includes/class-asset-handler.php';
        require_once SLC_PLUGIN_DIR . 'includes/class-page-builder.php';
    }

    private function init_hooks() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_slc_scrape_url', array( $this, 'ajax_scrape_url' ) );
        add_action( 'wp_ajax_slc_generate_page', array( $this, 'ajax_generate_page' ) );
        add_action( 'wp_ajax_slc_delete_clone', array( $this, 'ajax_delete_clone' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            __( 'Landing Cloner', 'starter-landing-cloner' ),
            __( 'Landing Cloner', 'starter-landing-cloner' ),
            'manage_options',
            'starter-landing-cloner',
            array( $this, 'render_admin_page' ),
            'dashicons-admin-page',
            30
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_starter-landing-cloner' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'slc-admin',
            SLC_PLUGIN_URL . 'admin/css/cloner.css',
            array(),
            SLC_VERSION
        );

        wp_enqueue_script(
            'slc-admin',
            SLC_PLUGIN_URL . 'admin/js/cloner.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            SLC_VERSION,
            true
        );

        wp_localize_script( 'slc-admin', 'slcData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'slc_nonce' ),
            'editUrl' => admin_url( 'post.php?action=edit&post=' ),
        ) );
    }

    public function render_admin_page() {
        include SLC_PLUGIN_DIR . 'admin/views/cloner-page.php';
    }

    public function ajax_scrape_url() {
        check_ajax_referer( 'slc_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-landing-cloner' ) );
        }

        $url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';

        if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
            wp_send_json_error( __( 'Please enter a valid URL.', 'starter-landing-cloner' ) );
        }

        $scraper = new SLC_Page_Scraper( $url );
        $raw     = $scraper->scrape();

        if ( is_wp_error( $raw ) ) {
            wp_send_json_error( $raw->get_error_message() );
        }

        $parser   = new SLC_Content_Parser( $raw, $url );
        $sections = $parser->parse();

        wp_send_json_success( array(
            'url'      => $url,
            'title'    => $raw['meta']['title'] ?? '',
            'sections' => $sections,
            'meta'     => $raw['meta'] ?? array(),
            'colors'   => $raw['colors'] ?? array(),
            'fonts'    => $raw['fonts'] ?? array(),
        ) );
    }

    public function ajax_generate_page() {
        check_ajax_referer( 'slc_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-landing-cloner' ) );
        }

        $title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
        $sections = isset( $_POST['sections'] ) ? json_decode( wp_unslash( $_POST['sections'] ), true ) : array();
        $source   = isset( $_POST['source_url'] ) ? esc_url_raw( wp_unslash( $_POST['source_url'] ) ) : '';

        if ( empty( $sections ) ) {
            wp_send_json_error( __( 'No sections to generate.', 'starter-landing-cloner' ) );
        }

        $asset_handler = new SLC_Asset_Handler();
        $builder       = new SLC_Page_Builder( $asset_handler );
        $result        = $builder->build( $title, $sections, $source );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }

        $this->save_clone_history( $result['page_id'], $source, $title );

        wp_send_json_success( $result );
    }

    public function ajax_delete_clone() {
        check_ajax_referer( 'slc_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-landing-cloner' ) );
        }

        $page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;

        if ( ! $page_id ) {
            wp_send_json_error( __( 'Invalid page ID.', 'starter-landing-cloner' ) );
        }

        wp_delete_post( $page_id, true );

        $history = get_option( 'slc_clone_history', array() );
        $history = array_filter( $history, function ( $item ) use ( $page_id ) {
            return $item['page_id'] !== $page_id;
        } );
        update_option( 'slc_clone_history', array_values( $history ) );

        wp_send_json_success();
    }

    private function save_clone_history( $page_id, $source_url, $title ) {
        $history   = get_option( 'slc_clone_history', array() );
        $history[] = array(
            'page_id'    => $page_id,
            'source_url' => $source_url,
            'title'      => $title,
            'date'       => current_time( 'mysql' ),
        );

        if ( count( $history ) > 50 ) {
            $history = array_slice( $history, -50 );
        }

        update_option( 'slc_clone_history', $history );
    }
}

add_action( 'plugins_loaded', function () {
    Starter_Landing_Cloner::instance();
} );
