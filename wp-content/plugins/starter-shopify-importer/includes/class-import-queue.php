<?php
/**
 * Import Queue - Background processing for large imports with progress tracking.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSI_Import_Queue {

    /**
     * Option prefix for import jobs.
     */
    private const OPTION_PREFIX = 'ssi_job_';

    /**
     * Number of products to process per batch.
     */
    private const BATCH_SIZE = 5;

    /**
     * Create a new import job.
     *
     * @param array  $products  Array of normalized Shopify product data.
     * @param string $store_url Source store URL.
     * @return string Job ID.
     */
    public function create_job( array $products, string $store_url ): string {
        $job_id = 'ssi_' . wp_generate_password( 12, false );

        $job = array(
            'id'          => $job_id,
            'status'      => 'processing',
            'store_url'   => $store_url,
            'total'       => count( $products ),
            'processed'   => 0,
            'succeeded'   => 0,
            'failed'      => 0,
            'skipped'     => 0,
            'current'     => '',
            'products'    => $products,
            'results'     => array(),
            'errors'      => array(),
            'created_at'  => current_time( 'mysql' ),
            'updated_at'  => current_time( 'mysql' ),
        );

        update_option( self::OPTION_PREFIX . $job_id, $job, false );

        // Track this job in the history list.
        $this->add_to_history( $job_id, $store_url, count( $products ) );

        return $job_id;
    }

    /**
     * Process one batch of products from a job.
     *
     * @param string $job_id
     * @return bool True if there is more work to do.
     */
    public function process_batch( string $job_id ): bool {
        $job = get_option( self::OPTION_PREFIX . $job_id );

        if ( ! $job || 'processing' !== $job['status'] ) {
            return false;
        }

        $mapper    = new SSI_Product_Mapper();
        $products  = $job['products'];
        $start     = $job['processed'];
        $end       = min( $start + self::BATCH_SIZE, $job['total'] );
        $store_url = $job['store_url'];

        for ( $i = $start; $i < $end; $i++ ) {
            if ( ! isset( $products[ $i ] ) ) {
                $job['skipped']++;
                $job['processed']++;
                continue;
            }

            $product = $products[ $i ];
            $job['current'] = $product['title'] ?? 'Unknown';
            $this->update_job( $job_id, $job );

            $result = $mapper->import_product( $product, $store_url );

            if ( is_wp_error( $result ) ) {
                $job['failed']++;
                $job['errors'][] = array(
                    'title'   => $product['title'] ?? 'Unknown',
                    'message' => $result->get_error_message(),
                );
            } else {
                $job['succeeded']++;
                $job['results'][] = array(
                    'title'      => $product['title'] ?? 'Unknown',
                    'product_id' => $result,
                    'edit_url'   => admin_url( 'post.php?post=' . $result . '&action=edit' ),
                );
            }

            $job['processed']++;
        }

        // Check if done.
        if ( $job['processed'] >= $job['total'] ) {
            $job['status']  = 'completed';
            $job['current'] = '';

            // Clean up the bulky products data to save space.
            $job['products'] = array();
        }

        $job['updated_at'] = current_time( 'mysql' );
        $this->update_job( $job_id, $job );

        return 'processing' === $job['status'];
    }

    /**
     * Get the current status of a job.
     *
     * @param string $job_id
     * @return array|WP_Error
     */
    public function get_status( string $job_id ) {
        $job = get_option( self::OPTION_PREFIX . $job_id );

        if ( ! $job ) {
            return new WP_Error( 'ssi_job_not_found', __( 'Import job not found.', 'starter-shopify-importer' ) );
        }

        // Return status without the full products array (too large for AJAX).
        return array(
            'id'         => $job['id'],
            'status'     => $job['status'],
            'total'      => $job['total'],
            'processed'  => $job['processed'],
            'succeeded'  => $job['succeeded'],
            'failed'     => $job['failed'],
            'skipped'    => $job['skipped'],
            'current'    => $job['current'],
            'results'    => $job['results'],
            'errors'     => $job['errors'],
            'percent'    => $job['total'] > 0 ? round( ( $job['processed'] / $job['total'] ) * 100 ) : 0,
            'created_at' => $job['created_at'],
            'updated_at' => $job['updated_at'],
        );
    }

    /**
     * Cancel a running import job.
     *
     * @param string $job_id
     */
    public function cancel_job( string $job_id ): void {
        $job = get_option( self::OPTION_PREFIX . $job_id );

        if ( ! $job ) {
            return;
        }

        $job['status']   = 'cancelled';
        $job['current']  = '';
        $job['products'] = array();
        $job['updated_at'] = current_time( 'mysql' );

        $this->update_job( $job_id, $job );

        // Clear any scheduled cron events.
        wp_clear_scheduled_hook( 'ssi_process_import_batch', array( $job_id ) );
    }

    /**
     * Get import history.
     *
     * @return array
     */
    public function get_history(): array {
        return get_option( 'ssi_import_history', array() );
    }

    /**
     * Save job data.
     */
    private function update_job( string $job_id, array $job ): void {
        update_option( self::OPTION_PREFIX . $job_id, $job, false );
    }

    /**
     * Add a job to the import history.
     */
    private function add_to_history( string $job_id, string $store_url, int $total ): void {
        $history   = get_option( 'ssi_import_history', array() );
        $history[] = array(
            'job_id'    => $job_id,
            'store_url' => $store_url,
            'total'     => $total,
            'date'      => current_time( 'mysql' ),
        );

        // Keep last 50 entries.
        if ( count( $history ) > 50 ) {
            $history = array_slice( $history, -50 );
        }

        update_option( 'ssi_import_history', $history );
    }
}
