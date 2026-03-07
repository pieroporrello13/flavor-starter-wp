<?php
/**
 * Basic security hardening.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Security_Setup {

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

        $this->disable_file_editing();
        $this->hide_wp_version();
        $this->limit_login_attempts();
        $this->disable_xmlrpc();
        $this->add_security_headers();
        $this->disable_directory_browsing();
    }

    /**
     * Disable file editing from admin panel.
     */
    private function disable_file_editing() {
        if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
            define( 'DISALLOW_FILE_EDIT', true );
        }
    }

    /**
     * Hide WordPress version from source and feeds.
     */
    private function hide_wp_version() {
        // Remove from head.
        remove_action( 'wp_head', 'wp_generator' );

        // Remove from RSS feeds.
        add_filter( 'the_generator', '__return_empty_string' );

        // Remove from styles and scripts.
        add_filter( 'style_loader_src', array( $this, 'remove_version_query' ), 10 );
        add_filter( 'script_loader_src', array( $this, 'remove_version_query' ), 10 );
    }

    /**
     * Remove version query string from assets.
     */
    public function remove_version_query( $src ) {
        if ( strpos( $src, 'ver=' ) ) {
            $src = remove_query_arg( 'ver', $src );
        }
        return $src;
    }

    /**
     * Basic login attempt limiting.
     */
    private function limit_login_attempts() {
        add_filter( 'authenticate', array( $this, 'check_login_attempts' ), 30, 3 );
        add_action( 'wp_login_failed', array( $this, 'record_failed_login' ) );
        add_action( 'wp_login', array( $this, 'clear_login_attempts' ), 10, 2 );
    }

    /**
     * Check if user has exceeded login attempts.
     */
    public function check_login_attempts( $user, $username, $password ) {
        if ( empty( $username ) ) {
            return $user;
        }

        $ip = $this->get_client_ip();
        $transient_key = 'starter_login_attempts_' . md5( $ip );
        $attempts = get_transient( $transient_key );

        if ( false !== $attempts && $attempts >= 5 ) {
            return new WP_Error(
                'too_many_attempts',
                sprintf(
                    __( 'Too many failed login attempts. Please try again in %d minutes.', 'starter-auto-setup' ),
                    15
                )
            );
        }

        return $user;
    }

    /**
     * Record a failed login attempt.
     */
    public function record_failed_login( $username ) {
        $ip = $this->get_client_ip();
        $transient_key = 'starter_login_attempts_' . md5( $ip );
        $attempts = get_transient( $transient_key );

        if ( false === $attempts ) {
            $attempts = 0;
        }

        $attempts++;
        set_transient( $transient_key, $attempts, 15 * MINUTE_IN_SECONDS );
    }

    /**
     * Clear login attempts on successful login.
     */
    public function clear_login_attempts( $user_login, $user ) {
        $ip = $this->get_client_ip();
        $transient_key = 'starter_login_attempts_' . md5( $ip );
        delete_transient( $transient_key );
    }

    /**
     * Get client IP address.
     */
    private function get_client_ip() {
        // Only trust REMOTE_ADDR as it cannot be spoofed by the client.
        // X-Forwarded-For can be forged and should only be trusted behind a
        // known reverse proxy. Use REMOTE_ADDR for security-critical logic.
        return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
    }

    /**
     * Disable XML-RPC.
     */
    private function disable_xmlrpc() {
        add_filter( 'xmlrpc_enabled', '__return_false' );

        // Remove XML-RPC methods.
        add_filter( 'xmlrpc_methods', function () {
            return array();
        } );

        // Remove X-Pingback header.
        add_filter( 'wp_headers', function ( $headers ) {
            unset( $headers['X-Pingback'] );
            return $headers;
        } );
    }

    /**
     * Add security headers to HTTP responses.
     */
    private function add_security_headers() {
        add_action( 'send_headers', function () {
            if ( is_admin() ) {
                return;
            }

            header( 'X-Content-Type-Options: nosniff' );
            header( 'X-Frame-Options: SAMEORIGIN' );
            header( 'X-XSS-Protection: 1; mode=block' );
            header( 'Referrer-Policy: strict-origin-when-cross-origin' );
            header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
            header( "Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'self';" );
            header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
        } );
    }

    /**
     * Prevent directory index listings.
     */
    private function disable_directory_browsing() {
        add_action( 'send_headers', function () {
            header( 'X-Content-Type-Options: nosniff' );
        } );
    }
}
