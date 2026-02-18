<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SLC_Asset_Handler {

    private $downloaded = array();

    /**
     * Download an image from a URL and add it to the WordPress Media Library.
     *
     * @param string $url Remote image URL.
     * @param string $alt Alt text.
     * @return int|WP_Error Attachment ID or error.
     */
    public function download_image( $url, $alt = '' ) {
        if ( empty( $url ) ) {
            return new WP_Error( 'empty_url', 'Image URL is empty.' );
        }

        // Return cached attachment if already downloaded
        if ( isset( $this->downloaded[ $url ] ) ) {
            return $this->downloaded[ $url ];
        }

        // Skip data URIs and SVG data
        if ( preg_match( '/^data:/i', $url ) ) {
            return new WP_Error( 'data_uri', 'Data URIs are not supported.' );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        // Download to temp file
        $tmp_file = download_url( $url, 30 );

        if ( is_wp_error( $tmp_file ) ) {
            return $tmp_file;
        }

        // Determine filename
        $filename = $this->get_filename_from_url( $url );

        // Handle SVGs
        $is_svg = $this->is_svg( $url, $tmp_file );
        if ( $is_svg ) {
            $filename = pathinfo( $filename, PATHINFO_FILENAME ) . '.svg';
        }

        $file_array = array(
            'name'     => sanitize_file_name( $filename ),
            'tmp_name' => $tmp_file,
        );

        // Upload to media library
        $attachment_id = media_handle_sideload( $file_array, 0 );

        // Clean up temp file on failure
        if ( is_wp_error( $attachment_id ) ) {
            @unlink( $tmp_file );
            return $attachment_id;
        }

        // Set alt text
        if ( ! empty( $alt ) ) {
            update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
        }

        // Tag as imported by cloner
        update_post_meta( $attachment_id, '_slc_imported', true );
        update_post_meta( $attachment_id, '_slc_source_url', esc_url_raw( $url ) );

        $this->downloaded[ $url ] = $attachment_id;

        return $attachment_id;
    }

    /**
     * Get the WordPress URL for a downloaded attachment.
     *
     * @param int $attachment_id Attachment ID.
     * @return string
     */
    public function get_attachment_url( $attachment_id ) {
        return wp_get_attachment_url( $attachment_id );
    }

    /**
     * Download an image and return its local URL, or return the original on failure.
     *
     * @param string $url    Remote image URL.
     * @param string $alt    Alt text.
     * @return array { 'url': string, 'id': int|0 }
     */
    public function process_image( $url, $alt = '' ) {
        $attachment_id = $this->download_image( $url, $alt );

        if ( is_wp_error( $attachment_id ) ) {
            return array(
                'url' => $url,
                'id'  => 0,
            );
        }

        return array(
            'url' => $this->get_attachment_url( $attachment_id ),
            'id'  => $attachment_id,
        );
    }

    /**
     * Replace all external image URLs in content with local copies.
     *
     * @param string $content  HTML content.
     * @return string
     */
    public function replace_urls_in_content( $content ) {
        foreach ( $this->downloaded as $remote_url => $attachment_id ) {
            $local_url = wp_get_attachment_url( $attachment_id );
            if ( $local_url ) {
                $content = str_replace( $remote_url, $local_url, $content );
            }
        }
        return $content;
    }

    private function get_filename_from_url( $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );

        if ( empty( $path ) ) {
            return 'cloned-image-' . wp_generate_password( 6, false ) . '.jpg';
        }

        $basename = basename( $path );

        // If no extension, add one
        if ( ! pathinfo( $basename, PATHINFO_EXTENSION ) ) {
            $basename .= '.jpg';
        }

        // Limit length
        if ( strlen( $basename ) > 100 ) {
            $ext      = pathinfo( $basename, PATHINFO_EXTENSION );
            $basename = substr( pathinfo( $basename, PATHINFO_FILENAME ), 0, 90 ) . '.' . $ext;
        }

        return $basename;
    }

    private function is_svg( $url, $file_path ) {
        if ( preg_match( '/\.svg(\?|$)/i', $url ) ) {
            return true;
        }

        $mime = wp_check_filetype( $file_path );
        if ( ! empty( $mime['type'] ) && 'image/svg+xml' === $mime['type'] ) {
            return true;
        }

        // Check file content
        $content = file_get_contents( $file_path, false, null, 0, 256 );
        if ( false !== strpos( $content, '<svg' ) ) {
            return true;
        }

        return false;
    }
}
