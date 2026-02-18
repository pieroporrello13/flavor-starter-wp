<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div id="starter-ai-app" class="starter-ai-wrap">

    <!-- Sidebar -->
    <aside id="starter-ai-sidebar" class="starter-ai-sidebar">
        <div class="sidebar-header">
            <button id="new-chat-btn" class="btn-new-chat" type="button">
                <span class="dashicons dashicons-plus-alt2"></span>
                <?php esc_html_e( 'New Chat', 'starter-ai-assistant' ); ?>
            </button>
        </div>

        <div class="sidebar-search">
            <input type="text" id="search-history" placeholder="<?php esc_attr_e( 'Search conversations...', 'starter-ai-assistant' ); ?>" />
        </div>

        <nav id="history-list" class="history-list">
            <div class="history-loading">
                <span class="spinner is-active"></span>
            </div>
        </nav>

        <div class="sidebar-footer">
            <button id="settings-toggle" class="btn-settings" type="button">
                <span class="dashicons dashicons-admin-generic"></span>
                <?php esc_html_e( 'Settings', 'starter-ai-assistant' ); ?>
            </button>
        </div>
    </aside>

    <!-- Main Chat Area -->
    <main class="starter-ai-main">

        <!-- Header -->
        <header class="chat-header">
            <button id="sidebar-toggle" class="btn-sidebar-toggle" type="button">
                <span class="dashicons dashicons-menu"></span>
            </button>
            <div class="chat-header-title">
                <h1><?php esc_html_e( 'AI Assistant', 'starter-ai-assistant' ); ?></h1>
                <span class="chat-header-model" id="model-badge"><?php echo esc_html( get_option( 'starter_ai_model', 'gpt-4' ) ); ?></span>
            </div>
        </header>

        <!-- Messages -->
        <div id="chat-messages" class="chat-messages">

            <!-- Welcome Screen -->
            <div id="welcome-screen" class="welcome-screen">
                <div class="welcome-icon">
                    <span class="dashicons dashicons-format-chat"></span>
                </div>
                <h2><?php esc_html_e( 'How can I help you manage your store?', 'starter-ai-assistant' ); ?></h2>
                <p><?php esc_html_e( 'I can create products, analyze sales, write content, optimize SEO, and more.', 'starter-ai-assistant' ); ?></p>
                <div id="suggestions" class="suggestions-grid"></div>
            </div>

        </div>

        <!-- Typing Indicator -->
        <div id="typing-indicator" class="typing-indicator" style="display:none;">
            <div class="typing-avatar">
                <span class="dashicons dashicons-format-chat"></span>
            </div>
            <div class="typing-dots">
                <span></span><span></span><span></span>
            </div>
        </div>

        <!-- Input Area -->
        <div class="chat-input-area">
            <form id="chat-form" class="chat-form">
                <div class="input-wrapper">
                    <textarea
                        id="chat-input"
                        rows="1"
                        placeholder="<?php esc_attr_e( 'Ask me anything about your store...', 'starter-ai-assistant' ); ?>"
                        maxlength="4000"
                    ></textarea>
                    <button type="submit" id="send-btn" class="btn-send" disabled>
                        <span class="dashicons dashicons-arrow-up-alt"></span>
                    </button>
                </div>
                <div class="input-footer">
                    <span class="char-count"><span id="char-count">0</span>/4000</span>
                    <span class="input-hint"><?php esc_html_e( 'Press Enter to send, Shift+Enter for new line', 'starter-ai-assistant' ); ?></span>
                </div>
            </form>
        </div>

    </main>

    <!-- Settings Panel -->
    <div id="settings-panel" class="settings-panel" style="display:none;">
        <div class="settings-overlay"></div>
        <div class="settings-content">
            <div class="settings-header">
                <h2><?php esc_html_e( 'Settings', 'starter-ai-assistant' ); ?></h2>
                <button id="settings-close" class="btn-close" type="button">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
            <div class="settings-body">
                <div class="setting-group">
                    <label for="api-key-input"><?php esc_html_e( 'OpenAI API Key', 'starter-ai-assistant' ); ?></label>
                    <div class="input-with-toggle">
                        <input type="password" id="api-key-input"
                            value="<?php echo esc_attr( get_option( 'starter_ai_api_key', '' ) ); ?>"
                            placeholder="sk-..." />
                        <button type="button" class="btn-toggle-visibility" id="toggle-api-key">
                            <span class="dashicons dashicons-visibility"></span>
                        </button>
                    </div>
                    <p class="setting-desc"><?php esc_html_e( 'Your API key is stored securely in the WordPress database.', 'starter-ai-assistant' ); ?></p>
                </div>
                <div class="setting-group">
                    <label for="model-select"><?php esc_html_e( 'AI Model', 'starter-ai-assistant' ); ?></label>
                    <select id="model-select">
                        <?php
                        $current_model = get_option( 'starter_ai_model', 'gpt-4' );
                        $models = array(
                            'gpt-4'          => 'GPT-4',
                            'gpt-4-turbo'    => 'GPT-4 Turbo',
                            'gpt-4o'         => 'GPT-4o',
                            'gpt-4o-mini'    => 'GPT-4o Mini',
                            'gpt-3.5-turbo'  => 'GPT-3.5 Turbo',
                        );
                        foreach ( $models as $value => $label ) :
                        ?>
                            <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_model, $value ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button id="save-settings" class="btn-save-settings" type="button">
                    <?php esc_html_e( 'Save Settings', 'starter-ai-assistant' ); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Action Confirmation Modal -->
    <div id="action-modal" class="action-modal" style="display:none;">
        <div class="modal-overlay"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h3><?php esc_html_e( 'Confirm Action', 'starter-ai-assistant' ); ?></h3>
                <button class="btn-close modal-close" type="button">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
            <div class="modal-body" id="action-modal-body">
            </div>
            <div class="modal-footer">
                <button id="action-cancel" class="btn-cancel" type="button">
                    <?php esc_html_e( 'Cancel', 'starter-ai-assistant' ); ?>
                </button>
                <button id="action-confirm" class="btn-confirm" type="button">
                    <?php esc_html_e( 'Execute', 'starter-ai-assistant' ); ?>
                </button>
            </div>
        </div>
    </div>

</div>
