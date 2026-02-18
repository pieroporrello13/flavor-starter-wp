<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap ssi-wrap">
    <h1 class="ssi-page-title">
        <span class="dashicons dashicons-cart"></span>
        <?php esc_html_e( 'Shopify Product Importer', 'starter-shopify-importer' ); ?>
    </h1>

    <!-- Steps indicator -->
    <div class="ssi-steps">
        <div class="ssi-step active" data-step="1">
            <span class="ssi-step-number">1</span>
            <span class="ssi-step-label"><?php esc_html_e( 'Connect Store', 'starter-shopify-importer' ); ?></span>
        </div>
        <div class="ssi-step-line"></div>
        <div class="ssi-step" data-step="2">
            <span class="ssi-step-number">2</span>
            <span class="ssi-step-label"><?php esc_html_e( 'Select Products', 'starter-shopify-importer' ); ?></span>
        </div>
        <div class="ssi-step-line"></div>
        <div class="ssi-step" data-step="3">
            <span class="ssi-step-number">3</span>
            <span class="ssi-step-label"><?php esc_html_e( 'Import', 'starter-shopify-importer' ); ?></span>
        </div>
        <div class="ssi-step-line"></div>
        <div class="ssi-step" data-step="4">
            <span class="ssi-step-number">4</span>
            <span class="ssi-step-label"><?php esc_html_e( 'Complete', 'starter-shopify-importer' ); ?></span>
        </div>
    </div>

    <!-- Step 1: Connect Store -->
    <div class="ssi-panel ssi-step-content active" id="ssi-step-1">
        <div class="ssi-panel-header">
            <h2><?php esc_html_e( 'Connect to Shopify Store', 'starter-shopify-importer' ); ?></h2>
            <p class="ssi-subtitle"><?php esc_html_e( 'Enter the URL of any Shopify store to fetch its products. Works with .myshopify.com URLs or custom domains.', 'starter-shopify-importer' ); ?></p>
        </div>
        <div class="ssi-panel-body">
            <div class="ssi-input-group">
                <label for="ssi-store-url"><?php esc_html_e( 'Store URL', 'starter-shopify-importer' ); ?></label>
                <div class="ssi-input-row">
                    <input type="url" id="ssi-store-url" class="ssi-input"
                           placeholder="https://store-name.myshopify.com"
                           autocomplete="off" />
                    <button type="button" id="ssi-fetch-btn" class="button button-primary ssi-btn-primary">
                        <span class="ssi-btn-text"><?php esc_html_e( 'Fetch Products', 'starter-shopify-importer' ); ?></span>
                        <span class="ssi-spinner"></span>
                    </button>
                </div>
                <p class="ssi-hint"><?php esc_html_e( 'Example: https://store.myshopify.com or https://www.customdomain.com', 'starter-shopify-importer' ); ?></p>
            </div>

            <div id="ssi-fetch-error" class="ssi-notice ssi-notice-error" style="display:none;"></div>
            <div id="ssi-fetch-info" class="ssi-notice ssi-notice-info" style="display:none;"></div>
        </div>
    </div>

    <!-- Step 2: Select Products -->
    <div class="ssi-panel ssi-step-content" id="ssi-step-2">
        <div class="ssi-panel-header">
            <h2><?php esc_html_e( 'Select Products to Import', 'starter-shopify-importer' ); ?></h2>
            <p class="ssi-subtitle">
                <?php esc_html_e( 'Choose which products you want to import into WooCommerce.', 'starter-shopify-importer' ); ?>
                <span id="ssi-product-count"></span>
            </p>
        </div>
        <div class="ssi-panel-body">
            <!-- Toolbar -->
            <div class="ssi-toolbar">
                <div class="ssi-toolbar-left">
                    <label class="ssi-checkbox-label">
                        <input type="checkbox" id="ssi-select-all" />
                        <span><?php esc_html_e( 'Select All', 'starter-shopify-importer' ); ?></span>
                    </label>
                    <span id="ssi-selected-count" class="ssi-badge">0 <?php esc_html_e( 'selected', 'starter-shopify-importer' ); ?></span>
                </div>
                <div class="ssi-toolbar-right">
                    <input type="search" id="ssi-search" class="ssi-input ssi-search-input"
                           placeholder="<?php esc_attr_e( 'Search products...', 'starter-shopify-importer' ); ?>" />
                </div>
            </div>

            <!-- Product Grid -->
            <div id="ssi-product-grid" class="ssi-product-grid"></div>

            <!-- Load More -->
            <div id="ssi-load-more-wrap" class="ssi-load-more" style="display:none;">
                <button type="button" id="ssi-load-more-btn" class="button ssi-btn-secondary">
                    <span class="ssi-btn-text"><?php esc_html_e( 'Load More Products', 'starter-shopify-importer' ); ?></span>
                    <span class="ssi-spinner"></span>
                </button>
            </div>

            <!-- Actions -->
            <div class="ssi-actions">
                <button type="button" id="ssi-back-to-1" class="button ssi-btn-secondary">
                    <?php esc_html_e( 'Back', 'starter-shopify-importer' ); ?>
                </button>
                <button type="button" id="ssi-start-import" class="button button-primary ssi-btn-primary" disabled>
                    <?php esc_html_e( 'Import Selected Products', 'starter-shopify-importer' ); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Step 3: Importing -->
    <div class="ssi-panel ssi-step-content" id="ssi-step-3">
        <div class="ssi-panel-header">
            <h2><?php esc_html_e( 'Importing Products', 'starter-shopify-importer' ); ?></h2>
            <p class="ssi-subtitle"><?php esc_html_e( 'Please wait while your products are being imported into WooCommerce.', 'starter-shopify-importer' ); ?></p>
        </div>
        <div class="ssi-panel-body">
            <div class="ssi-progress-wrap">
                <div class="ssi-progress-bar">
                    <div class="ssi-progress-fill" id="ssi-progress-fill"></div>
                </div>
                <div class="ssi-progress-info">
                    <span id="ssi-progress-text">0%</span>
                    <span id="ssi-progress-detail"></span>
                </div>
            </div>

            <div id="ssi-import-current" class="ssi-import-current"></div>

            <div id="ssi-import-log" class="ssi-import-log"></div>

            <div class="ssi-actions">
                <button type="button" id="ssi-cancel-import" class="button ssi-btn-danger">
                    <?php esc_html_e( 'Cancel Import', 'starter-shopify-importer' ); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Step 4: Complete -->
    <div class="ssi-panel ssi-step-content" id="ssi-step-4">
        <div class="ssi-panel-header">
            <h2 id="ssi-complete-title"><?php esc_html_e( 'Import Complete', 'starter-shopify-importer' ); ?></h2>
        </div>
        <div class="ssi-panel-body">
            <div class="ssi-summary">
                <div class="ssi-summary-grid">
                    <div class="ssi-summary-card ssi-card-success">
                        <span class="ssi-summary-number" id="ssi-sum-success">0</span>
                        <span class="ssi-summary-label"><?php esc_html_e( 'Imported', 'starter-shopify-importer' ); ?></span>
                    </div>
                    <div class="ssi-summary-card ssi-card-error">
                        <span class="ssi-summary-number" id="ssi-sum-failed">0</span>
                        <span class="ssi-summary-label"><?php esc_html_e( 'Failed', 'starter-shopify-importer' ); ?></span>
                    </div>
                    <div class="ssi-summary-card ssi-card-info">
                        <span class="ssi-summary-number" id="ssi-sum-total">0</span>
                        <span class="ssi-summary-label"><?php esc_html_e( 'Total', 'starter-shopify-importer' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- Successfully imported products -->
            <div id="ssi-results-success" class="ssi-results-section" style="display:none;">
                <h3><?php esc_html_e( 'Successfully Imported', 'starter-shopify-importer' ); ?></h3>
                <div class="ssi-results-list" id="ssi-results-success-list"></div>
            </div>

            <!-- Failed products -->
            <div id="ssi-results-errors" class="ssi-results-section" style="display:none;">
                <h3><?php esc_html_e( 'Errors', 'starter-shopify-importer' ); ?></h3>
                <div class="ssi-results-list" id="ssi-results-errors-list"></div>
            </div>

            <div class="ssi-actions">
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="button ssi-btn-secondary">
                    <?php esc_html_e( 'View Products', 'starter-shopify-importer' ); ?>
                </a>
                <button type="button" id="ssi-new-import" class="button button-primary ssi-btn-primary">
                    <?php esc_html_e( 'New Import', 'starter-shopify-importer' ); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Import History -->
    <?php
    $queue   = new SSI_Import_Queue();
    $history = $queue->get_history();
    if ( ! empty( $history ) ) :
    ?>
    <div class="ssi-panel ssi-history-panel">
        <div class="ssi-panel-header">
            <h2><?php esc_html_e( 'Import History', 'starter-shopify-importer' ); ?></h2>
        </div>
        <div class="ssi-panel-body">
            <table class="ssi-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Date', 'starter-shopify-importer' ); ?></th>
                        <th><?php esc_html_e( 'Store', 'starter-shopify-importer' ); ?></th>
                        <th><?php esc_html_e( 'Products', 'starter-shopify-importer' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( array_reverse( $history ) as $entry ) : ?>
                    <tr>
                        <td><?php echo esc_html( $entry['date'] ); ?></td>
                        <td><code><?php echo esc_html( $entry['store_url'] ); ?></code></td>
                        <td><?php echo absint( $entry['total'] ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
