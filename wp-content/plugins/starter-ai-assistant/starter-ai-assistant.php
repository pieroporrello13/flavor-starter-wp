<?php
/**
 * Plugin Name: Starter AI Assistant
 * Plugin URI: https://flavor.studio
 * Description: AI-powered store management assistant with ChatGPT-style interface for WooCommerce.
 * Version: 1.0.0
 * Author: Starter starter
 * Author URI: https://flavor.studio
 * Text Domain: starter-ai-assistant
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'STARTER_AI_VERSION', '1.0.0' );
define( 'STARTER_AI_PATH', plugin_dir_path( __FILE__ ) );
define( 'STARTER_AI_URL', plugin_dir_url( __FILE__ ) );

final class Starter_AI_Assistant {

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
        require_once STARTER_AI_PATH . 'includes/class-ai-engine.php';
        require_once STARTER_AI_PATH . 'includes/class-ai-commands.php';
        require_once STARTER_AI_PATH . 'includes/class-ai-actions.php';
    }

    private function init_hooks() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
        add_action( 'wp_ajax_starter_ai_chat', array( $this, 'handle_chat_ajax' ) );
        add_action( 'wp_ajax_starter_ai_execute_action', array( $this, 'handle_execute_action' ) );
        add_action( 'wp_ajax_starter_ai_get_history', array( $this, 'handle_get_history' ) );
        add_action( 'wp_ajax_starter_ai_delete_conversation', array( $this, 'handle_delete_conversation' ) );
        add_action( 'wp_ajax_starter_ai_save_settings', array( $this, 'handle_save_settings' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            __( 'AI Assistant', 'starter-ai-assistant' ),
            __( 'AI Assistant', 'starter-ai-assistant' ),
            'manage_options',
            'starter-ai-assistant',
            array( $this, 'render_chat_page' ),
            'dashicons-format-chat',
            3
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'toplevel_page_starter-ai-assistant' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'starter-ai-assistant',
            STARTER_AI_URL . 'admin/css/ai-assistant.css',
            array(),
            STARTER_AI_VERSION
        );

        wp_enqueue_script(
            'marked-js',
            'https://cdn.jsdelivr.net/npm/marked/marked.min.js',
            array(),
            '12.0.0',
            true
        );

        wp_enqueue_script(
            'starter-ai-assistant',
            STARTER_AI_URL . 'admin/js/ai-assistant.js',
            array( 'jquery', 'marked-js' ),
            STARTER_AI_VERSION,
            true
        );

        wp_localize_script( 'starter-ai-assistant', 'starterAI', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'rest_url'  => rest_url( 'starter-ai/v1/' ),
            'nonce'     => wp_create_nonce( 'starter_ai_nonce' ),
            'rest_nonce' => wp_create_nonce( 'wp_rest' ),
            'has_api_key' => ! empty( get_option( 'starter_ai_api_key' ) ),
            'suggestions' => array(
                __( 'Create a new product', 'starter-ai-assistant' ),
                __( 'Analyze sales this month', 'starter-ai-assistant' ),
                __( 'Write SEO meta for my products', 'starter-ai-assistant' ),
                __( 'Show me top selling products', 'starter-ai-assistant' ),
                __( 'Create a product category', 'starter-ai-assistant' ),
                __( 'Generate product descriptions', 'starter-ai-assistant' ),
            ),
        ) );
    }

    public function render_chat_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'Unauthorized access.', 'starter-ai-assistant' ) );
        }
        include STARTER_AI_PATH . 'admin/views/chat-interface.php';
    }

    public function register_rest_routes() {
        register_rest_route( 'starter-ai/v1', '/chat', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'rest_chat' ),
            'permission_callback' => function () {
                return current_user_can( 'manage_options' );
            },
        ) );
    }

    public function rest_chat( $request ) {
        $message = sanitize_textarea_field( $request->get_param( 'message' ) );
        $conversation_id = sanitize_text_field( $request->get_param( 'conversation_id' ) );

        if ( empty( $message ) ) {
            return new WP_Error( 'empty_message', __( 'Message cannot be empty.', 'starter-ai-assistant' ), array( 'status' => 400 ) );
        }

        $engine = new Starter_AI_Engine();
        $response = $engine->process_message( $message, $conversation_id );

        return rest_ensure_response( $response );
    }

    public function handle_chat_ajax() {
        check_ajax_referer( 'starter_ai_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-ai-assistant' ) );
        }

        // Rate limit: max 10 AI requests per minute per user.
        $user_id       = get_current_user_id();
        $transient_key = 'starter_ai_rl_' . $user_id;
        $requests      = get_transient( $transient_key );
        if ( false === $requests ) {
            set_transient( $transient_key, 1, 60 );
        } elseif ( (int) $requests >= 10 ) {
            wp_send_json_error( __( 'Rate limit exceeded. Please wait a moment before sending more messages.', 'starter-ai-assistant' ), 429 );
        } else {
            set_transient( $transient_key, (int) $requests + 1, 60 );
        }

        $message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
        $conversation_id = isset( $_POST['conversation_id'] ) ? sanitize_text_field( wp_unslash( $_POST['conversation_id'] ) ) : '';

        if ( empty( $message ) ) {
            wp_send_json_error( __( 'Message cannot be empty.', 'starter-ai-assistant' ) );
        }

        $engine = new Starter_AI_Engine();
        $response = $engine->process_message( $message, $conversation_id );

        wp_send_json_success( $response );
    }

    public function handle_execute_action() {
        check_ajax_referer( 'starter_ai_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-ai-assistant' ) );
        }

        $action_data = isset( $_POST['action_data'] ) ? json_decode( wp_unslash( $_POST['action_data'] ), true ) : array();

        if ( empty( $action_data ) || ! is_array( $action_data ) ) {
            wp_send_json_error( __( 'Invalid action data.', 'starter-ai-assistant' ) );
        }

        $actions = new Starter_AI_Actions();
        $result = $actions->execute( $action_data );

        wp_send_json_success( $result );
    }

    public function handle_get_history() {
        check_ajax_referer( 'starter_ai_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-ai-assistant' ) );
        }

        $conversations = get_option( 'starter_ai_conversations', array() );
        $history = array();

        foreach ( $conversations as $id => $conv ) {
            $history[] = array(
                'id'      => $id,
                'title'   => isset( $conv['title'] ) ? $conv['title'] : __( 'Untitled', 'starter-ai-assistant' ),
                'date'    => isset( $conv['updated'] ) ? $conv['updated'] : '',
                'preview' => isset( $conv['messages'][0]['content'] ) ? wp_trim_words( $conv['messages'][0]['content'], 10 ) : '',
            );
        }

        usort( $history, function ( $a, $b ) {
            return strtotime( $b['date'] ) - strtotime( $a['date'] );
        } );

        wp_send_json_success( $history );
    }

    public function handle_delete_conversation() {
        check_ajax_referer( 'starter_ai_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-ai-assistant' ) );
        }

        $conversation_id = isset( $_POST['conversation_id'] ) ? sanitize_text_field( wp_unslash( $_POST['conversation_id'] ) ) : '';

        if ( empty( $conversation_id ) ) {
            wp_send_json_error( __( 'Invalid conversation ID.', 'starter-ai-assistant' ) );
        }

        $conversations = get_option( 'starter_ai_conversations', array() );
        unset( $conversations[ $conversation_id ] );
        update_option( 'starter_ai_conversations', $conversations );

        wp_send_json_success();
    }

    public function handle_save_settings() {
        check_ajax_referer( 'starter_ai_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'starter-ai-assistant' ) );
        }

        $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
        $model = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : 'gpt-4';

        update_option( 'starter_ai_api_key', Starter_AI_Engine::encrypt_api_key( $api_key ) );
        update_option( 'starter_ai_model', $model );

        wp_send_json_success( __( 'Settings saved.', 'starter-ai-assistant' ) );
    }
}

function starter_ai_assistant() {
    return Starter_AI_Assistant::instance();
}

add_action( 'plugins_loaded', 'starter_ai_assistant' );
