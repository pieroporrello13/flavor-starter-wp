<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$history = get_option( 'slc_clone_history', array() );
$history = array_reverse( $history );
?>
<div class="wrap slc-wrap">
    <h1><?php esc_html_e( 'Landing Page Cloner', 'starter-landing-cloner' ); ?></h1>
    <p class="slc-subtitle"><?php esc_html_e( 'Clone any landing page and recreate it as a WordPress page with Gutenberg blocks.', 'starter-landing-cloner' ); ?></p>

    <!-- Steps Navigation -->
    <div class="slc-steps">
        <div class="slc-step active" data-step="1">
            <span class="slc-step-number">1</span>
            <span class="slc-step-label"><?php esc_html_e( 'Enter URL', 'starter-landing-cloner' ); ?></span>
        </div>
        <div class="slc-step-divider"></div>
        <div class="slc-step" data-step="2">
            <span class="slc-step-number">2</span>
            <span class="slc-step-label"><?php esc_html_e( 'Select Sections', 'starter-landing-cloner' ); ?></span>
        </div>
        <div class="slc-step-divider"></div>
        <div class="slc-step" data-step="3">
            <span class="slc-step-number">3</span>
            <span class="slc-step-label"><?php esc_html_e( 'Customize', 'starter-landing-cloner' ); ?></span>
        </div>
        <div class="slc-step-divider"></div>
        <div class="slc-step" data-step="4">
            <span class="slc-step-number">4</span>
            <span class="slc-step-label"><?php esc_html_e( 'Generate', 'starter-landing-cloner' ); ?></span>
        </div>
    </div>

    <!-- Step 1: Enter URL -->
    <div class="slc-panel slc-step-panel active" id="slc-step-1">
        <h2><?php esc_html_e( 'Enter the URL to Clone', 'starter-landing-cloner' ); ?></h2>
        <div class="slc-url-input-wrap">
            <input type="url" id="slc-url" class="slc-url-input" placeholder="https://example.com/landing-page" />
            <button type="button" id="slc-scan-btn" class="button button-primary button-hero">
                <span class="dashicons dashicons-search"></span>
                <?php esc_html_e( 'Scan Page', 'starter-landing-cloner' ); ?>
            </button>
        </div>
        <div id="slc-scan-progress" class="slc-progress" style="display:none;">
            <div class="slc-progress-bar"><div class="slc-progress-fill"></div></div>
            <p class="slc-progress-text"><?php esc_html_e( 'Scanning page...', 'starter-landing-cloner' ); ?></p>
        </div>
        <div id="slc-scan-error" class="slc-error" style="display:none;"></div>
    </div>

    <!-- Step 2: Select Sections -->
    <div class="slc-panel slc-step-panel" id="slc-step-2" style="display:none;">
        <div class="slc-step2-header">
            <h2><?php esc_html_e( 'Detected Sections', 'starter-landing-cloner' ); ?></h2>
            <div class="slc-step2-actions">
                <button type="button" class="button" id="slc-select-all"><?php esc_html_e( 'Select All', 'starter-landing-cloner' ); ?></button>
                <button type="button" class="button" id="slc-deselect-all"><?php esc_html_e( 'Deselect All', 'starter-landing-cloner' ); ?></button>
            </div>
        </div>
        <p class="slc-hint"><?php esc_html_e( 'Drag to reorder sections. Uncheck sections you do not want to include.', 'starter-landing-cloner' ); ?></p>
        <div id="slc-sections-list" class="slc-sections-list">
            <!-- Sections populated by JS -->
        </div>
        <div class="slc-meta-info" id="slc-meta-info" style="display:none;">
            <h3><?php esc_html_e( 'Page Info', 'starter-landing-cloner' ); ?></h3>
            <div class="slc-meta-grid">
                <div class="slc-meta-item">
                    <strong><?php esc_html_e( 'Colors:', 'starter-landing-cloner' ); ?></strong>
                    <span id="slc-detected-colors"></span>
                </div>
                <div class="slc-meta-item">
                    <strong><?php esc_html_e( 'Fonts:', 'starter-landing-cloner' ); ?></strong>
                    <span id="slc-detected-fonts"></span>
                </div>
            </div>
        </div>
        <div class="slc-nav-buttons">
            <button type="button" class="button slc-prev-btn" data-target="1"><?php esc_html_e( 'Back', 'starter-landing-cloner' ); ?></button>
            <button type="button" class="button button-primary slc-next-btn" data-target="3"><?php esc_html_e( 'Continue to Customize', 'starter-landing-cloner' ); ?></button>
        </div>
    </div>

    <!-- Step 3: Customize -->
    <div class="slc-panel slc-step-panel" id="slc-step-3" style="display:none;">
        <h2><?php esc_html_e( 'Customize Content', 'starter-landing-cloner' ); ?></h2>
        <p class="slc-hint"><?php esc_html_e( 'Edit text and page title before generating. Click any text field to edit.', 'starter-landing-cloner' ); ?></p>

        <div class="slc-customize-field">
            <label for="slc-page-title"><?php esc_html_e( 'Page Title', 'starter-landing-cloner' ); ?></label>
            <input type="text" id="slc-page-title" class="regular-text" />
        </div>

        <div id="slc-customize-sections" class="slc-customize-sections">
            <!-- Editable sections populated by JS -->
        </div>

        <div class="slc-nav-buttons">
            <button type="button" class="button slc-prev-btn" data-target="2"><?php esc_html_e( 'Back', 'starter-landing-cloner' ); ?></button>
            <button type="button" class="button button-primary" id="slc-generate-btn">
                <span class="dashicons dashicons-admin-page"></span>
                <?php esc_html_e( 'Generate Page', 'starter-landing-cloner' ); ?>
            </button>
        </div>
    </div>

    <!-- Step 4: Result -->
    <div class="slc-panel slc-step-panel" id="slc-step-4" style="display:none;">
        <div id="slc-generate-progress" class="slc-progress" style="display:none;">
            <div class="slc-progress-bar"><div class="slc-progress-fill"></div></div>
            <p class="slc-progress-text"><?php esc_html_e( 'Generating page...', 'starter-landing-cloner' ); ?></p>
        </div>
        <div id="slc-result" style="display:none;">
            <div class="slc-success-icon">
                <span class="dashicons dashicons-yes-alt"></span>
            </div>
            <h2><?php esc_html_e( 'Page Generated Successfully!', 'starter-landing-cloner' ); ?></h2>
            <p class="slc-result-info"></p>
            <div class="slc-result-actions">
                <a href="#" id="slc-edit-page" class="button button-primary button-hero" target="_blank">
                    <span class="dashicons dashicons-edit"></span>
                    <?php esc_html_e( 'Edit in Block Editor', 'starter-landing-cloner' ); ?>
                </a>
                <a href="#" id="slc-view-page" class="button button-hero" target="_blank">
                    <span class="dashicons dashicons-visibility"></span>
                    <?php esc_html_e( 'Preview Page', 'starter-landing-cloner' ); ?>
                </a>
                <button type="button" class="button button-hero" id="slc-clone-another">
                    <span class="dashicons dashicons-plus-alt"></span>
                    <?php esc_html_e( 'Clone Another Page', 'starter-landing-cloner' ); ?>
                </button>
            </div>
        </div>
        <div id="slc-generate-error" class="slc-error" style="display:none;"></div>
    </div>

    <!-- Clone History -->
    <div class="slc-panel slc-history-panel">
        <h2><?php esc_html_e( 'Clone History', 'starter-landing-cloner' ); ?></h2>
        <?php if ( empty( $history ) ) : ?>
            <p class="slc-empty"><?php esc_html_e( 'No pages cloned yet.', 'starter-landing-cloner' ); ?></p>
        <?php else : ?>
            <table class="wp-list-table widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Title', 'starter-landing-cloner' ); ?></th>
                        <th><?php esc_html_e( 'Source URL', 'starter-landing-cloner' ); ?></th>
                        <th><?php esc_html_e( 'Date', 'starter-landing-cloner' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'starter-landing-cloner' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $history as $item ) : ?>
                        <tr data-page-id="<?php echo esc_attr( $item['page_id'] ); ?>">
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'post.php?action=edit&post=' . $item['page_id'] ) ); ?>" target="_blank">
                                    <?php echo esc_html( $item['title'] ); ?>
                                </a>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( $item['source_url'] ); ?>" target="_blank" rel="noopener">
                                    <?php echo esc_html( wp_parse_url( $item['source_url'], PHP_URL_HOST ) ); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html( $item['date'] ); ?></td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'post.php?action=edit&post=' . $item['page_id'] ) ); ?>" class="button button-small" target="_blank">
                                    <?php esc_html_e( 'Edit', 'starter-landing-cloner' ); ?>
                                </a>
                                <button type="button" class="button button-small button-link-delete slc-delete-clone" data-page-id="<?php echo esc_attr( $item['page_id'] ); ?>">
                                    <?php esc_html_e( 'Delete', 'starter-landing-cloner' ); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
