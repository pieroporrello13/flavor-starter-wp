(function ($) {
    'use strict';

    var StarterAIChat = {
        conversationId: '',
        isProcessing: false,
        pendingActions: {},

        init: function () {
            this.bindEvents();
            this.loadHistory();
            this.renderSuggestions();
            this.autoResizeTextarea();
        },

        // -------------------------------------------------------------------
        // Event Bindings
        // -------------------------------------------------------------------
        bindEvents: function () {
            var self = this;

            // Send message
            $('#chat-form').on('submit', function (e) {
                e.preventDefault();
                self.sendMessage();
            });

            // Textarea keyboard shortcuts
            $('#chat-input').on('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    self.sendMessage();
                }
            });

            // Character count & send button state
            $('#chat-input').on('input', function () {
                var len = $(this).val().length;
                $('#char-count').text(len);
                $('#send-btn').prop('disabled', len === 0);
                self.autoResizeTextarea();
            });

            // New chat
            $('#new-chat-btn').on('click', function () {
                self.newChat();
            });

            // Sidebar toggle
            $('#sidebar-toggle').on('click', function () {
                $('#starter-ai-sidebar').toggleClass('collapsed');
            });

            // Settings
            $('#settings-toggle').on('click', function () {
                $('#settings-panel').fadeIn(200);
            });

            $('#settings-close, .settings-overlay').on('click', function () {
                $('#settings-panel').fadeOut(200);
            });

            $('#save-settings').on('click', function () {
                self.saveSettings();
            });

            // API key visibility toggle
            $('#toggle-api-key').on('click', function () {
                var input = $('#api-key-input');
                var icon = $(this).find('.dashicons');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
                }
            });

            // Search history
            $('#search-history').on('input', function () {
                var query = $(this).val().toLowerCase();
                $('.history-item').each(function () {
                    var title = $(this).find('.history-item-title').text().toLowerCase();
                    $(this).toggle(title.indexOf(query) !== -1);
                });
            });

            // Modal close
            $('.modal-close, .modal-overlay, #action-cancel').on('click', function () {
                $('#action-modal').fadeOut(200);
            });

            // Modal confirm
            $('#action-confirm').on('click', function () {
                self.executeConfirmedAction();
            });

            // Global keyboard shortcuts
            $(document).on('keydown', function (e) {
                // Ctrl/Cmd + K = focus input
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    $('#chat-input').focus();
                }
                // Escape = close modals
                if (e.key === 'Escape') {
                    $('#settings-panel').fadeOut(200);
                    $('#action-modal').fadeOut(200);
                }
            });
        },

        // -------------------------------------------------------------------
        // Messages
        // -------------------------------------------------------------------
        sendMessage: function () {
            var message = $('#chat-input').val().trim();
            if (!message || this.isProcessing) return;

            this.isProcessing = true;
            this.hideWelcome();
            this.appendMessage('user', message);

            $('#chat-input').val('').trigger('input');
            $('#send-btn').prop('disabled', true);
            this.showTyping();

            var self = this;

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_chat',
                    nonce: starterAI.nonce,
                    message: message,
                    conversation_id: self.conversationId
                },
                success: function (res) {
                    self.hideTyping();
                    self.isProcessing = false;

                    if (res.success && res.data) {
                        self.conversationId = res.data.conversation_id || self.conversationId;
                        self.appendMessage('bot', res.data.message, res.data.actions);
                        self.loadHistory();
                    } else {
                        var errMsg = (res.data && typeof res.data === 'string') ? res.data : 'An error occurred.';
                        self.appendMessage('bot', errMsg);
                    }
                },
                error: function (xhr) {
                    self.hideTyping();
                    self.isProcessing = false;
                    self.appendMessage('bot', 'Connection error. Please try again.');
                }
            });
        },

        appendMessage: function (role, content, actions) {
            var container = $('#chat-messages');
            var isBot = role === 'bot';
            var avatarContent = isBot ? '<span class="dashicons dashicons-format-chat"></span>' : this.getUserInitial();

            // Parse markdown for bot messages.
            var renderedContent;
            if (isBot && typeof marked !== 'undefined') {
                // Strip action blocks from display.
                var cleanContent = content.replace(/```action\s*\n[\s\S]*?\n```/g, '');
                renderedContent = marked.parse(cleanContent);
            } else {
                renderedContent = $('<div>').text(content).html();
            }

            var msgId = 'msg-' + Date.now();
            var html = '<div class="message-row ' + (isBot ? 'bot-message' : 'user-message') + '" id="' + msgId + '">';
            html += '<div class="message-avatar">' + avatarContent + '</div>';
            html += '<div class="message-bubble">' + renderedContent;

            // Action buttons
            if (actions && actions.length > 0) {
                html += '<div class="action-buttons">';
                for (var i = 0; i < actions.length; i++) {
                    var a = actions[i];
                    var label = a.label || a.type;
                    html += '<button class="btn-action" data-action-id="' + a.id + '">';
                    html += '<span class="dashicons dashicons-controls-play"></span> ' + this.escapeHtml(label);
                    html += '</button>';
                    this.pendingActions[a.id] = {
                        data: a,
                        msgId: msgId
                    };
                }
                html += '</div>';
            }

            html += '</div></div>';
            container.append(html);
            this.scrollToBottom();

            // Bind action button clicks
            if (actions && actions.length > 0) {
                var self = this;
                $('#' + msgId + ' .btn-action').on('click', function () {
                    var actionId = $(this).data('action-id');
                    self.showActionConfirmation(actionId);
                });
            }
        },

        getUserInitial: function () {
            return 'U';
        },

        // -------------------------------------------------------------------
        // Action Confirmation & Execution
        // -------------------------------------------------------------------
        showActionConfirmation: function (actionId) {
            var pending = this.pendingActions[actionId];
            if (!pending) return;

            var action = pending.data;
            var body = $('#action-modal-body');
            body.empty();

            var html = '<div class="action-detail">';
            html += '<div class="action-detail-label">Action Type</div>';
            html += '<div class="action-detail-value">' + this.escapeHtml(action.type.replace(/_/g, ' ')) + '</div>';
            html += '</div>';

            if (action.label) {
                html += '<div class="action-detail">';
                html += '<div class="action-detail-label">Description</div>';
                html += '<div class="action-detail-value">' + this.escapeHtml(action.label) + '</div>';
                html += '</div>';
            }

            if (action.params) {
                html += '<div class="action-detail">';
                html += '<div class="action-detail-label">Parameters</div>';
                html += '<pre>' + this.escapeHtml(JSON.stringify(action.params, null, 2)) + '</pre>';
                html += '</div>';
            }

            body.html(html);
            $('#action-confirm').data('action-id', actionId);
            $('#action-modal').fadeIn(200);
        },

        executeConfirmedAction: function () {
            var actionId = $('#action-confirm').data('action-id');
            var pending = this.pendingActions[actionId];
            if (!pending) return;

            $('#action-modal').fadeOut(200);

            var btn = $('#' + pending.msgId + ' .btn-action[data-action-id="' + actionId + '"]');
            btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Executing...');

            var self = this;

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_execute_action',
                    nonce: starterAI.nonce,
                    action_data: JSON.stringify(pending.data)
                },
                success: function (res) {
                    if (res.success && res.data) {
                        btn.addClass('executed')
                            .html('<span class="dashicons dashicons-yes"></span> Done')
                            .prop('disabled', true);

                        var resultHtml = '<div class="action-result success">';
                        resultHtml += self.escapeHtml(res.data.message || 'Action completed.');
                        if (res.data.edit_url) {
                            resultHtml += ' <a href="' + res.data.edit_url + '" target="_blank">Edit &rarr;</a>';
                        }
                        resultHtml += '</div>';
                        btn.after(resultHtml);
                    } else {
                        btn.addClass('failed')
                            .html('<span class="dashicons dashicons-no"></span> Failed')
                            .prop('disabled', true);

                        var errMsg = (res.data && typeof res.data === 'string') ? res.data : 'Action failed.';
                        btn.after('<div class="action-result error">' + self.escapeHtml(errMsg) + '</div>');
                    }
                },
                error: function () {
                    btn.addClass('failed')
                        .html('<span class="dashicons dashicons-no"></span> Error')
                        .prop('disabled', true);
                    btn.after('<div class="action-result error">Connection error.</div>');
                }
            });
        },

        // -------------------------------------------------------------------
        // History
        // -------------------------------------------------------------------
        loadHistory: function () {
            var self = this;

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_get_history',
                    nonce: starterAI.nonce
                },
                success: function (res) {
                    if (res.success && res.data) {
                        self.renderHistory(res.data);
                    }
                }
            });
        },

        renderHistory: function (items) {
            var list = $('#history-list');
            list.empty();

            if (items.length === 0) {
                list.html('<div style="padding:20px;text-align:center;color:var(--ai-text-muted);font-size:13px;">No conversations yet</div>');
                return;
            }

            var self = this;

            for (var i = 0; i < items.length; i++) {
                var item = items[i];
                var isActive = item.id === self.conversationId ? ' active' : '';
                var html = '<div class="history-item' + isActive + '" data-id="' + item.id + '">';
                html += '<div class="history-item-text">';
                html += '<div class="history-item-title">' + this.escapeHtml(item.title) + '</div>';
                html += '<div class="history-item-date">' + this.escapeHtml(item.date) + '</div>';
                html += '</div>';
                html += '<button class="history-item-delete" data-id="' + item.id + '" title="Delete">';
                html += '<span class="dashicons dashicons-trash"></span>';
                html += '</button>';
                html += '</div>';
                list.append(html);
            }

            // Click to load conversation
            list.find('.history-item').on('click', function (e) {
                if ($(e.target).closest('.history-item-delete').length) return;
                var convId = $(this).data('id');
                self.loadConversation(convId);
            });

            // Delete
            list.find('.history-item-delete').on('click', function (e) {
                e.stopPropagation();
                var convId = $(this).data('id');
                self.deleteConversation(convId);
            });
        },

        loadConversation: function (convId) {
            this.conversationId = convId;

            // Reload messages from stored conversation via a dedicated AJAX
            // For simplicity, we re-fetch history and rebuild. In production,
            // a dedicated endpoint would be cleaner.
            var self = this;

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_get_history',
                    nonce: starterAI.nonce
                },
                success: function () {
                    // Highlight active
                    $('.history-item').removeClass('active');
                    $('.history-item[data-id="' + convId + '"]').addClass('active');
                }
            });

            // For now, start fresh display with this conversation
            this.clearMessages();
            this.hideWelcome();

            // We need the actual conversation messages. Let's send a dummy
            // message to re-sync or simply show a notice.
            var messagesDiv = $('#chat-messages');
            messagesDiv.html('<div style="padding:40px;text-align:center;color:var(--ai-text-muted);">Conversation loaded. Send a message to continue.</div>');
        },

        deleteConversation: function (convId) {
            if (!confirm('Delete this conversation?')) return;

            var self = this;

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_delete_conversation',
                    nonce: starterAI.nonce,
                    conversation_id: convId
                },
                success: function (res) {
                    if (res.success) {
                        if (self.conversationId === convId) {
                            self.newChat();
                        }
                        self.loadHistory();
                    }
                }
            });
        },

        newChat: function () {
            this.conversationId = '';
            this.pendingActions = {};
            this.clearMessages();
            this.showWelcome();
            $('.history-item').removeClass('active');
            $('#chat-input').focus();
        },

        // -------------------------------------------------------------------
        // Settings
        // -------------------------------------------------------------------
        saveSettings: function () {
            var self = this;
            var btn = $('#save-settings');
            btn.text('Saving...').prop('disabled', true);

            $.ajax({
                url: starterAI.ajax_url,
                method: 'POST',
                data: {
                    action: 'starter_ai_save_settings',
                    nonce: starterAI.nonce,
                    api_key: $('#api-key-input').val(),
                    model: $('#model-select').val()
                },
                success: function (res) {
                    if (res.success) {
                        btn.text('Saved!');
                        $('#model-badge').text($('#model-select').val());
                        starterAI.has_api_key = $('#api-key-input').val().length > 0;
                        setTimeout(function () {
                            btn.text('Save Settings').prop('disabled', false);
                            $('#settings-panel').fadeOut(200);
                        }, 1000);
                    } else {
                        btn.text('Error').prop('disabled', false);
                    }
                },
                error: function () {
                    btn.text('Error').prop('disabled', false);
                }
            });
        },

        // -------------------------------------------------------------------
        // UI Helpers
        // -------------------------------------------------------------------
        showTyping: function () {
            $('#typing-indicator').show();
            this.scrollToBottom();
        },

        hideTyping: function () {
            $('#typing-indicator').hide();
        },

        scrollToBottom: function () {
            var el = document.getElementById('chat-messages');
            if (el) {
                el.scrollTop = el.scrollHeight;
            }
        },

        hideWelcome: function () {
            $('#welcome-screen').hide();
        },

        showWelcome: function () {
            this.clearMessages();
            $('#welcome-screen').show();
        },

        clearMessages: function () {
            var welcome = $('#welcome-screen').detach();
            $('#chat-messages').empty().append(welcome);
        },

        renderSuggestions: function () {
            var grid = $('#suggestions');
            if (!starterAI.suggestions) return;

            var self = this;
            for (var i = 0; i < starterAI.suggestions.length; i++) {
                var text = starterAI.suggestions[i];
                var btn = $('<button class="suggestion-btn" type="button">').text(text);
                btn.on('click', function () {
                    var msg = $(this).text();
                    $('#chat-input').val(msg).trigger('input');
                    self.sendMessage();
                });
                grid.append(btn);
            }
        },

        autoResizeTextarea: function () {
            var textarea = document.getElementById('chat-input');
            if (!textarea) return;
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 150) + 'px';
        },

        escapeHtml: function (str) {
            if (!str) return '';
            var div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    };

    // Initialize on DOM ready
    $(function () {
        StarterAIChat.init();

        // Open settings on first load if no API key
        if (!starterAI.has_api_key) {
            setTimeout(function () {
                $('#settings-panel').fadeIn(200);
            }, 500);
        }
    });

})(jQuery);
