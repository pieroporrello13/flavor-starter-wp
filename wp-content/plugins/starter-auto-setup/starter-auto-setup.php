<?php
/**
 * Plugin Name: Starter Auto Setup
 * Plugin URI: https://starter.dev
 * Description: One-click store setup wizard. Configures WordPress, WooCommerce, demo content, performance, and security automatically.
 * Version: 1.0.0
 * Author: Starter
 * Author URI: https://starter.dev
 * Text Domain: starter-auto-setup
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'STARTER_AUTO_SETUP_VERSION', '1.0.0' );
define( 'STARTER_AUTO_SETUP_PATH', plugin_dir_path( __FILE__ ) );
define( 'STARTER_AUTO_SETUP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
final class Starter_Auto_Setup {

    /**
     * Single instance.
     *
     * @var Starter_Auto_Setup|null
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required files.
     */
    private function includes() {
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-auto-config.php';
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-demo-content.php';
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-performance-setup.php';
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-security-setup.php';
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-setup-wizard.php';
        require_once STARTER_AUTO_SETUP_PATH . 'includes/class-starter-dashboard.php';
    }

    /**
     * Hook into WordPress.
     */
    private function init_hooks() {
        register_activation_hook( __FILE__, array( $this, 'activate' ) );

        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'maybe_redirect_to_wizard' ) );

        // Initialize subsystems.
        Starter_Performance_Setup::instance();
        Starter_Security_Setup::instance();
        Starter_Dashboard::instance();
    }

    /**
     * Plugin activation.
     */
    public function activate() {
        if ( ! get_option( 'starter_setup_completed' ) ) {
            set_transient( 'starter_setup_redirect', true, 60 );
        }
    }

    /**
     * Redirect to wizard on first activation.
     */
    public function maybe_redirect_to_wizard() {
        if ( ! get_transient( 'starter_setup_redirect' ) ) {
            return;
        }

        delete_transient( 'starter_setup_redirect' );

        if ( wp_doing_ajax() || is_network_admin() ) {
            return;
        }

        wp_safe_redirect( admin_url( 'admin.php?page=starter-setup-wizard' ) );
        exit;
    }

    /**
     * Register admin menus.
     */
    public function register_admin_menu() {
        add_menu_page(
            __( 'Starter Setup', 'starter-auto-setup' ),
            __( 'Starter Setup', 'starter-auto-setup' ),
            'manage_options',
            'starter-setup-wizard',
            array( Starter_Setup_Wizard::instance(), 'render_wizard_page' ),
            'dashicons-store',
            2
        );
    }
}

/**
 * Boot the plugin.
 */
function starter_auto_setup_init() {
    return Starter_Auto_Setup::instance();
}
add_action( 'plugins_loaded', 'starter_auto_setup_init' );
