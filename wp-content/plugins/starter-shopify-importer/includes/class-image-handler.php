<?php
/**
 * Image Handler - Downloads Shopify product images and attaches them to WC products.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSI_Image_Handler {

    /**
     * Download an image from a URL and attach it to a product.
     *
     * @param string $image_url  The image URL (Shopify CDN).
     * @param int    $product_id The WC product ID to attach to.
     * @param string $alt_text   Alt text for the image.
     * @return int|WP_Error Attachment ID on success.
     */
    public function download_and_attach( string $image_url, int $product_id, string $alt_text = '' ) {
        // Clean the URL (remove Shopify CDN query params for sizing).
        $image_url = $this->clean_image_url( $image_url );

        // Check if we already downloaded this exact image.
        $existing = $this->find_existing_attachment( $image_url );
        if ( $existing ) {
            return $existing;
        }

        // Require necessary WordPress functions.
        if ( ! function_exists( 'media_handle_sideload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        // Download to temp file.
        $tmp = download_url( $image_url, 30 );

        if ( is_wp_error( $tmp ) ) {
            return $tmp;
        }

        // Extract filename from URL.
        $filename = $this->get_filename_from_url( $image_url );

        $file_array = array(
            'name'     => $filename,
            'tmp_name' => $tmp,
        );

        // Sideload into media library.
        $attachment_id = media_handle_sideload( $file_array, $product_id );

        if ( is_wp_error( $attachment_id ) ) {
            // Clean up temp file on error.
            if ( file_exists( $file_array['tmp_name'] ) ) {
                wp_delete_file( $file_array['tmp_name'] );
            }
            return $attachment_id;
        }

        // Store the source URL for deduplication.
        update_post_meta( $attachment_id, '_ssi_source_url', $image_url );

        // Set alt text.
        if ( ! empty( $alt_text ) ) {
            update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
        }

        return $attachment_id;
    }

    /**
     * Remove Shopify CDN sizing parameters to get full resolution image.
     */
    private function clean_image_url( string $url ): string {
        // Remove query string parameters.
        $url = strtok( $url, '?' );

        // Remove Shopify CDN sizing suffixes like _300x300, _grande, _large, etc.
        $url = preg_replace( '/_(?:\d+x\d+|grande|large|medium|small|compact|thumb|master|pico|icon)(\.[a-z]+)$/i', '$1', $url );

        // Ensure HTTPS.
        $url = str_replace( 'http://', 'https://', $url );

        return $url;
    }

    /**
     * Extract a clean filename from a Shopify CDN URL.
     */
    private function get_filename_from_url( string $url ): string {
        $path     = wp_parse_url( $url, PHP_URL_PATH );
        $filename = basename( $path );

        // Sanitize the filename.
        $filename = sanitize_file_name( $filename );

        // Ensure it has an extension.
        $ext = pathinfo( $filename, PATHINFO_EXTENSION );
        if ( empty( $ext ) ) {
            $filename .= '.jpg';
        }

        return $filename;
    }

    /**
     * Check if we already imported this image (by source URL).
     */
    private function find_existing_attachment( string $source_url ): int {
        global $wpdb;

        $attachment_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ssi_source_url' AND meta_value = %s LIMIT 1",
            $source_url
        ) );

        if ( $attachment_id ) {
            // Verify the attachment still exists.
            if ( get_post( $attachment_id ) ) {
                return absint( $attachment_id );
            }
        }

        return 0;
    }
}
