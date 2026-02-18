<?php
/**
 * Performance optimization setup.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Starter_Performance_Setup {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Only apply optimizations if setup has been completed.
        if ( ! get_option( 'starter_setup_completed' ) ) {
            return;
        }

        $this->disable_emojis();
        $this->disable_embeds();
        $this->clean_wp_head();
        $this->disable_dashboard_widgets();
        $this->optimize_scripts();
        $this->add_caching_headers();

        add_filter( 'wp_lazy_loading_enabled', '__return_true' );
    }

    /**
     * Disable WordPress emojis.
     */
    private function disable_emojis() {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

        add_filter( 'tiny_mce_plugins', function ( $plugins ) {
            if ( is_array( $plugins ) ) {
                return array_diff( $plugins, array( 'wpemoji' ) );
            }
            return array();
        } );

        add_filter( 'wp_resource_hints', function ( $urls, $relation_type ) {
            if ( 'dns-prefetch' === $relation_type ) {
                $urls = array_filter( $urls, function ( $url ) {
                    return false === strpos( $url, 'https://s.w.org/images/core/emoji/' );
                } );
            }
            return $urls;
        }, 10, 2 );
    }

    /**
     * Disable oEmbed discovery.
     */
    private function disable_embeds() {
        remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
        remove_action( 'wp_head', 'wp_oembed_add_host_js' );
    }

    /**
     * Clean up wp_head output.
     */
    private function clean_wp_head() {
        // Remove RSD link.
        remove_action( 'wp_head', 'rsd_link' );

        // Remove WLW Manifest link.
        remove_action( 'wp_head', 'wlwmanifest_link' );

        // Remove shortlink.
        remove_action( 'wp_head', 'wp_shortlink_wp_head' );

        // Remove REST API link.
        remove_action( 'wp_head', 'rest_output_link_wp_head' );

        // Remove feed links.
        remove_action( 'wp_head', 'feed_links_extra', 3 );

        // Remove WordPress generator tag.
        remove_action( 'wp_head', 'wp_generator' );

        // Disable XML-RPC.
        add_filter( 'xmlrpc_enabled', '__return_false' );
        remove_action( 'wp_head', 'rsd_link' );
    }

    /**
     * Remove unnecessary dashboard widgets.
     */
    private function disable_dashboard_widgets() {
        add_action( 'wp_dashboard_setup', function () {
            remove_meta_box( 'dashboard_incoming_links', 'dashboard', 'normal' );
            remove_meta_box( 'dashboard_plugins', 'dashboard', 'normal' );
            remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
            remove_meta_box( 'dashboard_secondary', 'dashboard', 'normal' );
            remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
            remove_meta_box( 'dashboard_recent_drafts', 'dashboard', 'side' );
            remove_meta_box( 'dashboard_site_health', 'dashboard', 'normal' );
        }, 999 );
    }

    /**
     * Optimize script loading.
     */
    private function optimize_scripts() {
        // Dequeue jQuery migrate on frontend.
        add_action( 'wp_default_scripts', function ( $scripts ) {
            if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
                $script = $scripts->registered['jquery'];
                if ( $script->deps ) {
                    $script->deps = array_diff( $script->deps, array( 'jquery-migrate' ) );
                }
            }
        } );

        // Add defer attribute to frontend scripts.
        add_filter( 'script_loader_tag', function ( $tag, $handle ) {
            if ( is_admin() ) {
                return $tag;
            }

            $no_defer = array( 'jquery-core', 'jquery' );
            if ( in_array( $handle, $no_defer, true ) ) {
                return $tag;
            }

            if ( false === strpos( $tag, 'defer' ) ) {
                $tag = str_replace( ' src', ' defer src', $tag );
            }

            return $tag;
        }, 10, 2 );
    }

    /**
     * Add basic caching headers.
     */
    private function add_caching_headers() {
        add_action( 'send_headers', function () {
            if ( is_admin() || is_user_logged_in() ) {
                return;
            }

            // Cache static pages for 1 hour.
            if ( ! is_singular( 'product' ) ) {
                header( 'Cache-Control: public, max-age=3600' );
            } else {
                header( 'Cache-Control: public, max-age=600' );
            }
        } );
    }
}
