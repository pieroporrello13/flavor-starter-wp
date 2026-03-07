<?php
/**
 * Setup Wizard handler.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Setup_Wizard {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_starter_wizard_save_step', array( $this, 'ajax_save_step' ) );
        add_action( 'wp_ajax_starter_wizard_import_demo', array( $this, 'ajax_import_demo' ) );
        add_action( 'wp_ajax_starter_wizard_finish', array( $this, 'ajax_finish' ) );
    }

    /**
     * Render the full-screen wizard page.
     */
    public function render_wizard_page() {
        // Enqueue wizard assets.
        wp_enqueue_style(
            'starter-wizard',
            STARTER_AUTO_SETUP_URL . 'admin/css/wizard.css',
            array(),
            STARTER_AUTO_SETUP_VERSION
        );
        wp_enqueue_script(
            'starter-wizard',
            STARTER_AUTO_SETUP_URL . 'admin/js/wizard.js',
            array( 'jquery' ),
            STARTER_AUTO_SETUP_VERSION,
            true
        );
        wp_localize_script( 'starter-wizard', 'starterWizard', array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'starter_wizard_nonce' ),
            'adminUrl' => admin_url(),
            'shopUrl'  => home_url( '/shop/' ),
        ) );

        include STARTER_AUTO_SETUP_PATH . 'admin/views/wizard-page.php';
    }

    /**
     * AJAX: Save a wizard step.
     */
    public function ajax_save_step() {
        check_ajax_referer( 'starter_wizard_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $step = isset( $_POST['step'] ) ? sanitize_text_field( wp_unslash( $_POST['step'] ) ) : '';
        $data = isset( $_POST['data'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['data'] ) ) : array();

        $result = array( 'success' => true );

        switch ( $step ) {
            case 'store-info':
                $result = $this->process_store_info( $data );
                break;

            case 'store-type':
                $result = $this->process_store_type( $data );
                break;

            case 'payments':
                $result = $this->process_payments( $data );
                break;

            case 'shipping':
                $result = $this->process_shipping( $data );
                break;

            case 'ai-assistant':
                $result = $this->process_ai_assistant( $data );
                break;
        }

        wp_send_json_success( $result );
    }

    /**
     * Process store info step.
     */
    private function process_store_info( $data ) {
        $config = Starter_Auto_Config::instance();

        if ( ! empty( $data['store_name'] ) ) {
            update_option( 'blogname', $data['store_name'] );
        }

        if ( ! empty( $data['store_tagline'] ) ) {
            update_option( 'blogdescription', $data['store_tagline'] );
        }

        $currency = ! empty( $data['currency'] ) ? $data['currency'] : 'USD';
        update_option( 'woocommerce_currency', $currency );

        $country = ! empty( $data['country'] ) ? $data['country'] : 'US:CA';
        update_option( 'woocommerce_default_country', $country );

        // Run auto-config for WordPress core settings.
        $config->configure_wordpress();
        $config->create_essential_pages();
        $config->create_menus();

        return array( 'message' => 'Store info saved' );
    }

    /**
     * Process store type step.
     */
    private function process_store_type( $data ) {
        $store_type = ! empty( $data['store_type'] ) ? $data['store_type'] : 'general';
        update_option( 'starter_store_type', $store_type );

        // Configure WooCommerce based on store type.
        $config = Starter_Auto_Config::instance();
        $config->configure_woocommerce( $store_type );

        return array( 'message' => 'Store type set to ' . $store_type );
    }

    /**
     * Process payments step.
     */
    private function process_payments( $data ) {
        $gateways = isset( $data['gateways'] ) ? $data['gateways'] : '';
        $gateway_list = array_filter( array_map( 'trim', explode( ',', $gateways ) ) );

        if ( in_array( 'stripe', $gateway_list, true ) ) {
            update_option( 'woocommerce_stripe_settings', array(
                'enabled'     => 'yes',
                'title'       => 'Credit Card (Stripe)',
                'description' => 'Pay with your credit card via Stripe.',
                'testmode'    => 'yes',
            ) );
        }

        if ( in_array( 'paypal', $gateway_list, true ) ) {
            update_option( 'woocommerce_paypal_settings', array(
                'enabled'     => 'yes',
                'title'       => 'PayPal',
                'description' => 'Pay via PayPal.',
                'testmode'    => 'yes',
                'email'       => get_option( 'admin_email' ),
            ) );
        }

        if ( in_array( 'cod', $gateway_list, true ) ) {
            update_option( 'woocommerce_cod_settings', array(
                'enabled'     => 'yes',
                'title'       => 'Cash on Delivery',
                'description' => 'Pay with cash upon delivery.',
            ) );
        }

        update_option( 'starter_payment_gateways', $gateway_list );

        return array( 'message' => 'Payment gateways configured' );
    }

    /**
     * Process shipping step.
     */
    private function process_shipping( $data ) {
        $free_threshold = ! empty( $data['free_shipping_threshold'] ) ? floatval( $data['free_shipping_threshold'] ) : 50;
        $flat_rate      = ! empty( $data['flat_rate'] ) ? floatval( $data['flat_rate'] ) : 5.99;

        update_option( 'starter_free_shipping_threshold', $free_threshold );
        update_option( 'starter_flat_rate', $flat_rate );

        // Create shipping zone.
        if ( class_exists( 'WC_Shipping_Zone' ) ) {
            // Check if we already created the zone.
            $zones = WC_Shipping_Zones::get_zones();
            $has_domestic = false;
            foreach ( $zones as $zone ) {
                if ( $zone['zone_name'] === 'Domestic' ) {
                    $has_domestic = true;
                    break;
                }
            }

            if ( ! $has_domestic ) {
                $zone = new WC_Shipping_Zone();
                $zone->set_zone_name( 'Domestic' );
                $zone->set_zone_order( 0 );
                $zone->save();

                $country = get_option( 'woocommerce_default_country', 'US:CA' );
                $country_code = explode( ':', $country )[0];
                $zone->add_location( $country_code, 'country' );

                // Add flat rate.
                $instance_id = $zone->add_shipping_method( 'flat_rate' );
                update_option( "woocommerce_flat_rate_{$instance_id}_settings", array(
                    'title' => 'Standard Shipping',
                    'cost'  => $flat_rate,
                ) );

                // Add free shipping.
                $instance_id = $zone->add_shipping_method( 'free_shipping' );
                update_option( "woocommerce_free_shipping_{$instance_id}_settings", array(
                    'title'    => 'Free Shipping',
                    'requires' => 'min_amount',
                    'min_amount' => $free_threshold,
                ) );
            }
        }

        return array( 'message' => 'Shipping configured' );
    }

    /**
     * Process AI assistant step.
     */
    private function process_ai_assistant( $data ) {
        if ( ! empty( $data['api_key'] ) ) {
            if ( class_exists( 'Starter_AI_Engine' ) ) {
                update_option( 'starter_ai_api_key', Starter_AI_Engine::encrypt_api_key( $data['api_key'] ) );
            } else {
                update_option( 'starter_ai_api_key', $data['api_key'] );
            }
        }
        return array( 'message' => 'AI assistant configured' );
    }

    /**
     * AJAX: Import demo content.
     */
    public function ajax_import_demo() {
        check_ajax_referer( 'starter_wizard_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $demo = Starter_Demo_Content::instance();
        $store_type = get_option( 'starter_store_type', 'general' );
        $result = $demo->import_all( $store_type );

        wp_send_json_success( $result );
    }

    /**
     * AJAX: Finish wizard.
     */
    public function ajax_finish() {
        check_ajax_referer( 'starter_wizard_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        update_option( 'starter_setup_completed', true );
        update_option( 'starter_setup_completed_at', current_time( 'mysql' ) );

        // Flush rewrite rules after setup.
        flush_rewrite_rules();

        wp_send_json_success( array(
            'message'  => 'Setup complete!',
            'redirect' => admin_url(),
        ) );
    }
}
