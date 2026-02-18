/**
 * Starter Shopify Importer – Admin JS
 */
(function ($) {
    'use strict';

    var SSI = {
        storeUrl: '',
        products: [],
        selectedIds: new Set(),
        currentPage: 1,
        hasMore: false,
        jobId: null,
        pollTimer: null,

        init: function () {
            this.bindEvents();
        },

        bindEvents: function () {
            // Step 1: Fetch products.
            $('#ssi-fetch-btn').on('click', this.fetchProducts.bind(this));
            $('#ssi-store-url').on('keypress', function (e) {
                if (e.which === 13) {
                    e.preventDefault();
                    SSI.fetchProducts();
                }
            });

            // Step 2: Product selection.
            $('#ssi-select-all').on('change', this.toggleSelectAll.bind(this));
            $('#ssi-search').on('input', this.filterProducts.bind(this));
            $('#ssi-load-more-btn').on('click', this.loadMore.bind(this));
            $('#ssi-start-import').on('click', this.startImport.bind(this));
            $('#ssi-back-to-1').on('click', function () { SSI.goToStep(1); });

            // Step 3: Import progress.
            $('#ssi-cancel-import').on('click', this.cancelImport.bind(this));

            // Step 4: Complete.
            $('#ssi-new-import').on('click', this.resetImporter.bind(this));
        },

        /* ---------------------------------------------------------
         * Navigation
         * --------------------------------------------------------- */

        goToStep: function (step) {
            $('.ssi-step-content').removeClass('active');
            $('#ssi-step-' + step).addClass('active');

            $('.ssi-step').each(function () {
                var s = parseInt($(this).data('step'), 10);
                $(this).toggleClass('active', s === step);
                $(this).toggleClass('completed', s < step);
            });
        },

        /* ---------------------------------------------------------
         * Step 1: Fetch Products
         * --------------------------------------------------------- */

        fetchProducts: function () {
            var url = $.trim($('#ssi-store-url').val());
            if (!url) {
                this.showError('#ssi-fetch-error', 'Please enter a Shopify store URL.');
                return;
            }

            this.storeUrl = url;
            this.products = [];
            this.selectedIds.clear();
            this.currentPage = 1;

            this.hideNotices();

            var $btn = $('#ssi-fetch-btn');
            $btn.addClass('loading').prop('disabled', true);

            this.doFetch(1, function (data) {
                $btn.removeClass('loading').prop('disabled', false);

                SSI.products = data.products;
                SSI.hasMore = data.has_more;
                SSI.currentPage = data.page;

                if (!SSI.products.length) {
                    SSI.showError('#ssi-fetch-error', 'No products found at this store. Please check the URL.');
                    return;
                }

                SSI.showInfo('#ssi-fetch-info', 'Found ' + SSI.products.length + ' product(s). Loading selection screen...');

                setTimeout(function () {
                    SSI.renderProductGrid();
                    SSI.goToStep(2);
                }, 600);

            }, function (msg) {
                $btn.removeClass('loading').prop('disabled', false);
                SSI.showError('#ssi-fetch-error', msg);
            });
        },

        doFetch: function (page, onSuccess, onError) {
            $.ajax({
                url: ssiData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ssi_fetch_products',
                    nonce: ssiData.nonce,
                    store_url: this.storeUrl,
                    page: page
                },
                success: function (res) {
                    if (res.success) {
                        onSuccess(res.data);
                    } else {
                        onError(res.data || 'Unknown error.');
                    }
                },
                error: function () {
                    onError('Network error. Please try again.');
                }
            });
        },

        /* ---------------------------------------------------------
         * Step 2: Product Selection
         * --------------------------------------------------------- */

        renderProductGrid: function () {
            var $grid = $('#ssi-product-grid');
            $grid.empty();

            if (!this.products.length) {
                $grid.html('<div class="ssi-no-products"><span class="dashicons dashicons-products"></span><p>No products to display.</p></div>');
                return;
            }

            this.products.forEach(function (product, index) {
                $grid.append(SSI.buildProductCard(product, index));
            });

            this.updateCounts();

            // Show/hide load more.
            if (this.hasMore) {
                $('#ssi-load-more-wrap').show();
            } else {
                $('#ssi-load-more-wrap').hide();
            }
        },

        buildProductCard: function (product, index) {
            var isSelected = this.selectedIds.has(index);
            var imageHtml;

            if (product.featured_image) {
                imageHtml = '<img class="ssi-card-image" src="' + this.escHtml(product.featured_image) + '" alt="' + this.escHtml(product.title) + '" loading="lazy" />';
            } else {
                imageHtml = '<div class="ssi-card-image-placeholder"><span class="dashicons dashicons-format-image"></span></div>';
            }

            var priceText = '';
            if (product.price_min && product.price_max) {
                priceText = product.price_min === product.price_max
                    ? '$' + product.price_min
                    : '$' + product.price_min + ' - $' + product.price_max;
            }

            var variantCount = product.variants ? product.variants.length : 0;
            var variantText = variantCount > 1 ? variantCount + ' variants' : '';

            var card = $(
                '<div class="ssi-product-card' + (isSelected ? ' selected' : '') + '" data-index="' + index + '">' +
                    '<div class="ssi-card-check"></div>' +
                    imageHtml +
                    '<div class="ssi-card-body">' +
                        '<h4 class="ssi-card-title">' + this.escHtml(product.title) + '</h4>' +
                        (product.vendor ? '<p class="ssi-card-meta">' + this.escHtml(product.vendor) + '</p>' : '') +
                        (priceText ? '<div class="ssi-card-price">' + priceText + '</div>' : '') +
                        (variantText ? '<div class="ssi-card-variants">' + variantText + '</div>' : '') +
                    '</div>' +
                '</div>'
            );

            card.on('click', function () {
                SSI.toggleProduct(index, $(this));
            });

            return card;
        },

        toggleProduct: function (index, $card) {
            if (this.selectedIds.has(index)) {
                this.selectedIds.delete(index);
                $card.removeClass('selected');
            } else {
                this.selectedIds.add(index);
                $card.addClass('selected');
            }
            this.updateCounts();
        },

        toggleSelectAll: function () {
            var checked = $('#ssi-select-all').is(':checked');
            var self = this;

            // Only toggle visible (non-hidden) cards.
            $('.ssi-product-card:visible').each(function () {
                var idx = parseInt($(this).data('index'), 10);
                if (checked) {
                    self.selectedIds.add(idx);
                    $(this).addClass('selected');
                } else {
                    self.selectedIds.delete(idx);
                    $(this).removeClass('selected');
                }
            });

            this.updateCounts();
        },

        filterProducts: function () {
            var query = $.trim($('#ssi-search').val()).toLowerCase();

            $('.ssi-product-card').each(function () {
                var idx = parseInt($(this).data('index'), 10);
                var product = SSI.products[idx];
                if (!product) return;

                var text = (product.title + ' ' + product.vendor + ' ' + product.product_type + ' ' + (product.tags || []).join(' ')).toLowerCase();
                var match = !query || text.indexOf(query) !== -1;
                $(this).toggle(match);
            });
        },

        loadMore: function () {
            var $btn = $('#ssi-load-more-btn');
            $btn.addClass('loading').prop('disabled', true);

            this.doFetch(this.currentPage + 1, function (data) {
                $btn.removeClass('loading').prop('disabled', false);

                SSI.currentPage = data.page;
                SSI.hasMore = data.has_more;

                // Append new products.
                var $grid = $('#ssi-product-grid');
                data.products.forEach(function (product) {
                    var index = SSI.products.length;
                    SSI.products.push(product);
                    $grid.append(SSI.buildProductCard(product, index));
                });

                if (!SSI.hasMore) {
                    $('#ssi-load-more-wrap').hide();
                }

                SSI.updateCounts();

            }, function (msg) {
                $btn.removeClass('loading').prop('disabled', false);
                alert(msg);
            });
        },

        updateCounts: function () {
            var count = this.selectedIds.size;
            $('#ssi-selected-count').text(count + ' selected');
            $('#ssi-product-count').text('(' + this.products.length + ' products found)');
            $('#ssi-start-import').prop('disabled', count === 0);

            // Update select all checkbox state.
            var visibleCount = $('.ssi-product-card:visible').length;
            var selectedVisible = 0;
            $('.ssi-product-card:visible').each(function () {
                if ($(this).hasClass('selected')) selectedVisible++;
            });
            $('#ssi-select-all').prop('checked', visibleCount > 0 && selectedVisible === visibleCount);
        },

        /* ---------------------------------------------------------
         * Step 3: Import
         * --------------------------------------------------------- */

        startImport: function () {
            if (!this.selectedIds.size) return;

            var selectedProducts = [];
            this.selectedIds.forEach(function (idx) {
                if (SSI.products[idx]) {
                    selectedProducts.push(SSI.products[idx]);
                }
            });

            // Clear previous state.
            $('#ssi-import-log').empty();
            $('#ssi-progress-fill').css('width', '0%');
            $('#ssi-progress-text').text('0%');
            $('#ssi-progress-detail').text('0 / ' + selectedProducts.length);
            $('#ssi-import-current').text('Starting import...');

            this.goToStep(3);

            $.ajax({
                url: ssiData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ssi_import_products',
                    nonce: ssiData.nonce,
                    store_url: SSI.storeUrl,
                    products: JSON.stringify(selectedProducts)
                },
                success: function (res) {
                    if (res.success) {
                        SSI.jobId = res.data.job_id;
                        SSI.pollStatus();
                    } else {
                        SSI.addLog('Import failed: ' + (res.data || 'Unknown error'), 'error');
                    }
                },
                error: function () {
                    SSI.addLog('Network error starting import.', 'error');
                }
            });
        },

        pollStatus: function () {
            if (!this.jobId) return;

            $.ajax({
                url: ssiData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ssi_import_status',
                    nonce: ssiData.nonce,
                    job_id: SSI.jobId
                },
                success: function (res) {
                    if (!res.success) {
                        SSI.addLog('Error checking status.', 'error');
                        return;
                    }

                    var status = res.data;
                    SSI.updateProgress(status);

                    if (status.status === 'completed' || status.status === 'cancelled') {
                        SSI.onImportComplete(status);
                        return;
                    }

                    // Keep polling.
                    SSI.pollTimer = setTimeout(function () {
                        SSI.pollStatus();
                    }, 2000);
                },
                error: function () {
                    // Retry on network error.
                    SSI.pollTimer = setTimeout(function () {
                        SSI.pollStatus();
                    }, 3000);
                }
            });
        },

        updateProgress: function (status) {
            var percent = status.percent || 0;
            $('#ssi-progress-fill').css('width', percent + '%');
            $('#ssi-progress-text').text(percent + '%');
            $('#ssi-progress-detail').text(status.processed + ' / ' + status.total);

            if (status.current) {
                $('#ssi-import-current').text('Importing: ' + status.current);
            }

            // Update log with new results.
            var $log = $('#ssi-import-log');
            var existingCount = $log.find('.ssi-log-entry').length;

            var allEntries = [];
            if (status.results) {
                status.results.forEach(function (r) {
                    allEntries.push({ type: 'success', text: r.title + ' - imported successfully' });
                });
            }
            if (status.errors) {
                status.errors.forEach(function (e) {
                    allEntries.push({ type: 'error', text: e.title + ' - ' + e.message });
                });
            }

            // Only add new entries.
            for (var i = existingCount; i < allEntries.length; i++) {
                var entry = allEntries[i];
                $log.append(
                    '<div class="ssi-log-entry ssi-log-' + entry.type + '">' +
                    SSI.escHtml(entry.text) +
                    '</div>'
                );
            }

            // Auto-scroll log.
            $log.scrollTop($log[0].scrollHeight);
        },

        cancelImport: function () {
            if (!this.jobId) return;

            if (!confirm('Are you sure you want to cancel the import? Products already imported will remain.')) {
                return;
            }

            clearTimeout(this.pollTimer);

            $.ajax({
                url: ssiData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ssi_cancel_import',
                    nonce: ssiData.nonce,
                    job_id: SSI.jobId
                },
                success: function () {
                    SSI.addLog('Import cancelled by user.', 'error');
                    // Poll one more time to get final status.
                    SSI.pollStatus();
                }
            });
        },

        /* ---------------------------------------------------------
         * Step 4: Complete
         * --------------------------------------------------------- */

        onImportComplete: function (status) {
            clearTimeout(this.pollTimer);

            // Fill summary numbers.
            $('#ssi-sum-success').text(status.succeeded);
            $('#ssi-sum-failed').text(status.failed);
            $('#ssi-sum-total').text(status.total);

            if (status.status === 'cancelled') {
                $('#ssi-complete-title').text('Import Cancelled');
            } else {
                $('#ssi-complete-title').text('Import Complete');
            }

            // Show success results.
            var $successList = $('#ssi-results-success-list');
            $successList.empty();

            if (status.results && status.results.length) {
                status.results.forEach(function (r) {
                    $successList.append(
                        '<div class="ssi-result-item">' +
                            '<span>' + SSI.escHtml(r.title) + '</span>' +
                            '<a href="' + SSI.escHtml(r.edit_url) + '" target="_blank">Edit</a>' +
                        '</div>'
                    );
                });
                $('#ssi-results-success').show();
            } else {
                $('#ssi-results-success').hide();
            }

            // Show errors.
            var $errorsList = $('#ssi-results-errors-list');
            $errorsList.empty();

            if (status.errors && status.errors.length) {
                status.errors.forEach(function (e) {
                    $errorsList.append(
                        '<div class="ssi-result-item">' +
                            '<span>' + SSI.escHtml(e.title) + '</span>' +
                            '<span class="ssi-result-error">' + SSI.escHtml(e.message) + '</span>' +
                        '</div>'
                    );
                });
                $('#ssi-results-errors').show();
            } else {
                $('#ssi-results-errors').hide();
            }

            SSI.goToStep(4);
        },

        resetImporter: function () {
            this.storeUrl = '';
            this.products = [];
            this.selectedIds.clear();
            this.currentPage = 1;
            this.hasMore = false;
            this.jobId = null;

            $('#ssi-store-url').val('');
            $('#ssi-product-grid').empty();
            $('#ssi-import-log').empty();
            this.hideNotices();

            this.goToStep(1);
        },

        /* ---------------------------------------------------------
         * Helpers
         * --------------------------------------------------------- */

        addLog: function (text, type) {
            var $log = $('#ssi-import-log');
            $log.append(
                '<div class="ssi-log-entry ssi-log-' + (type || 'info') + '">' +
                this.escHtml(text) +
                '</div>'
            );
            $log.scrollTop($log[0].scrollHeight);
        },

        showError: function (selector, msg) {
            $(selector).text(msg).show();
        },

        showInfo: function (selector, msg) {
            $(selector).text(msg).show();
        },

        hideNotices: function () {
            $('.ssi-notice').hide();
        },

        escHtml: function (str) {
            if (!str) return '';
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        }
    };

    $(document).ready(function () {
        SSI.init();
    });

})(jQuery);
