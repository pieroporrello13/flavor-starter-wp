(function ($) {
    'use strict';

    var SLC = {
        currentStep: 1,
        scannedData: null,
        sections: [],

        init: function () {
            this.bindEvents();
        },

        bindEvents: function () {
            $('#slc-scan-btn').on('click', this.scanUrl.bind(this));
            $('#slc-url').on('keypress', function (e) {
                if (e.which === 13) {
                    e.preventDefault();
                    SLC.scanUrl();
                }
            });

            $(document).on('click', '.slc-next-btn', function () {
                SLC.goToStep(parseInt($(this).data('target'), 10));
            });
            $(document).on('click', '.slc-prev-btn', function () {
                SLC.goToStep(parseInt($(this).data('target'), 10));
            });

            $('#slc-select-all').on('click', function () {
                $('.slc-section-item input[type="checkbox"]').prop('checked', true).trigger('change');
            });
            $('#slc-deselect-all').on('click', function () {
                $('.slc-section-item input[type="checkbox"]').prop('checked', false).trigger('change');
            });

            $(document).on('change', '.slc-section-item input[type="checkbox"]', function () {
                var $item = $(this).closest('.slc-section-item');
                var idx = $item.data('index');
                var checked = $(this).is(':checked');
                $item.toggleClass('slc-disabled', !checked);
                SLC.updateSectionEnabled(idx, checked);
            });

            $('#slc-generate-btn').on('click', this.generatePage.bind(this));
            $('#slc-clone-another').on('click', this.reset.bind(this));

            $(document).on('click', '.slc-delete-clone', this.deleteClone.bind(this));
        },

        /* -----------------------------------------------------------
         * Step Navigation
         * --------------------------------------------------------- */
        goToStep: function (step) {
            if (step === 3) {
                this.buildCustomizePanel();
            }

            this.currentStep = step;

            $('.slc-step-panel').hide();
            $('#slc-step-' + step).show();

            $('.slc-step').removeClass('active completed');
            $('.slc-step').each(function () {
                var s = parseInt($(this).data('step'), 10);
                if (s < step) {
                    $(this).addClass('completed');
                } else if (s === step) {
                    $(this).addClass('active');
                }
            });
        },

        /* -----------------------------------------------------------
         * Step 1: Scan URL
         * --------------------------------------------------------- */
        scanUrl: function () {
            var url = $.trim($('#slc-url').val());
            if (!url) {
                this.showError('#slc-scan-error', 'Please enter a URL.');
                return;
            }

            // Basic URL validation
            if (!/^https?:\/\/.+/i.test(url)) {
                url = 'https://' + url;
                $('#slc-url').val(url);
            }

            this.hideError('#slc-scan-error');
            this.showProgress('#slc-scan-progress', 'Scanning page...');
            $('#slc-scan-btn').prop('disabled', true);

            $.ajax({
                url: slcData.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'slc_scrape_url',
                    nonce: slcData.nonce,
                    url: url
                },
                success: function (res) {
                    SLC.hideProgress('#slc-scan-progress');
                    $('#slc-scan-btn').prop('disabled', false);

                    if (res.success) {
                        SLC.scannedData = res.data;
                        SLC.sections = res.data.sections || [];
                        SLC.renderSections();
                        SLC.renderMetaInfo(res.data);
                        SLC.goToStep(2);
                    } else {
                        SLC.showError('#slc-scan-error', res.data || 'Scan failed.');
                    }
                },
                error: function () {
                    SLC.hideProgress('#slc-scan-progress');
                    $('#slc-scan-btn').prop('disabled', false);
                    SLC.showError('#slc-scan-error', 'Request failed. Please try again.');
                }
            });
        },

        /* -----------------------------------------------------------
         * Step 2: Render Sections
         * --------------------------------------------------------- */
        renderSections: function () {
            var $list = $('#slc-sections-list').empty();

            if (!this.sections.length) {
                $list.html('<p class="slc-empty">No sections detected on this page.</p>');
                return;
            }

            $.each(this.sections, function (i, section) {
                var detail = SLC.getSectionDetail(section);
                var $item = $(
                    '<div class="slc-section-item" data-index="' + i + '">' +
                        '<span class="slc-section-drag"><span class="dashicons dashicons-menu"></span></span>' +
                        '<span class="slc-section-check"><input type="checkbox" checked /></span>' +
                        '<span class="slc-section-icon"><span class="dashicons dashicons-' + (section.icon || 'editor-table') + '"></span></span>' +
                        '<span class="slc-section-info">' +
                            '<div class="slc-section-label">' + SLC.escHtml(section.label || section.type) + '</div>' +
                            '<div class="slc-section-detail">' + SLC.escHtml(detail) + '</div>' +
                        '</span>' +
                        '<span class="slc-section-badge">' + SLC.escHtml(section.type) + '</span>' +
                    '</div>'
                );
                $list.append($item);
            });

            // Enable drag and drop reordering
            $list.sortable({
                handle: '.slc-section-drag',
                placeholder: 'slc-section-placeholder',
                tolerance: 'pointer',
                update: function () {
                    SLC.reorderSections();
                }
            });
        },

        getSectionDetail: function (section) {
            var parts = [];
            var content = section.content || {};
            var hCount = (content.headings || []).length;
            var pCount = (content.paragraphs || []).length;
            var imgCount = (section.images || []).length;
            var btnCount = (content.buttons || []).length;

            if (hCount) parts.push(hCount + ' heading' + (hCount > 1 ? 's' : ''));
            if (pCount) parts.push(pCount + ' paragraph' + (pCount > 1 ? 's' : ''));
            if (imgCount) parts.push(imgCount + ' image' + (imgCount > 1 ? 's' : ''));
            if (btnCount) parts.push(btnCount + ' button' + (btnCount > 1 ? 's' : ''));

            return parts.join(', ') || 'Empty section';
        },

        reorderSections: function () {
            var newOrder = [];
            $('#slc-sections-list .slc-section-item').each(function () {
                var idx = parseInt($(this).data('index'), 10);
                newOrder.push(SLC.sections[idx]);
            });
            SLC.sections = newOrder;

            // Update data-index attributes
            $('#slc-sections-list .slc-section-item').each(function (i) {
                $(this).data('index', i).attr('data-index', i);
            });
        },

        updateSectionEnabled: function (index, enabled) {
            if (this.sections[index]) {
                this.sections[index].enabled = enabled;
            }
        },

        renderMetaInfo: function (data) {
            var $colors = $('#slc-detected-colors').empty();
            var $fonts = $('#slc-detected-fonts').empty();

            if (data.colors && data.colors.length) {
                $.each(data.colors.slice(0, 8), function (i, color) {
                    $colors.append('<span class="slc-color-swatch" style="background:' + color + '" title="' + SLC.escAttr(color) + '"></span>');
                });
                $('#slc-meta-info').show();
            }

            if (data.fonts && data.fonts.length) {
                $fonts.text(data.fonts.join(', '));
                $('#slc-meta-info').show();
            }
        },

        /* -----------------------------------------------------------
         * Step 3: Customize
         * --------------------------------------------------------- */
        buildCustomizePanel: function () {
            var $container = $('#slc-customize-sections').empty();

            // Set page title
            var title = (this.scannedData && this.scannedData.title) ? this.scannedData.title : '';
            $('#slc-page-title').val(title);

            $.each(this.sections, function (i, section) {
                if (!section.enabled) return;

                var $sec = $('<div class="slc-customize-section" data-index="' + i + '">');
                $sec.append('<h3>' + SLC.escHtml(section.label || section.type) + '</h3>');

                var content = section.content || {};

                // Editable headings
                $.each(content.headings || [], function (j, heading) {
                    $sec.append(
                        '<div class="slc-edit-field">' +
                            '<label>Heading (H' + heading.level + ')</label>' +
                            '<input type="text" data-section="' + i + '" data-type="heading" data-idx="' + j + '" value="' + SLC.escAttr(heading.text) + '" />' +
                        '</div>'
                    );
                });

                // Editable paragraphs
                $.each(content.paragraphs || [], function (j, text) {
                    $sec.append(
                        '<div class="slc-edit-field">' +
                            '<label>Paragraph</label>' +
                            '<textarea data-section="' + i + '" data-type="paragraph" data-idx="' + j + '">' + SLC.escHtml(text) + '</textarea>' +
                        '</div>'
                    );
                });

                // Editable buttons
                $.each(content.buttons || [], function (j, btn) {
                    $sec.append(
                        '<div class="slc-edit-field">' +
                            '<label>Button Text</label>' +
                            '<input type="text" data-section="' + i + '" data-type="button-text" data-idx="' + j + '" value="' + SLC.escAttr(btn.text) + '" />' +
                        '</div>' +
                        '<div class="slc-edit-field">' +
                            '<label>Button URL</label>' +
                            '<input type="text" data-section="' + i + '" data-type="button-href" data-idx="' + j + '" value="' + SLC.escAttr(btn.href) + '" />' +
                        '</div>'
                    );
                });

                $container.append($sec);
            });

            // Bind inline editing
            $container.find('input, textarea').on('change', function () {
                SLC.applyCustomization($(this));
            });
        },

        applyCustomization: function ($input) {
            var secIdx = parseInt($input.data('section'), 10);
            var type = $input.data('type');
            var idx = parseInt($input.data('idx'), 10);
            var val = $input.val();

            if (!SLC.sections[secIdx]) return;

            var content = SLC.sections[secIdx].content;

            switch (type) {
                case 'heading':
                    if (content.headings && content.headings[idx]) {
                        content.headings[idx].text = val;
                    }
                    break;
                case 'paragraph':
                    if (content.paragraphs) {
                        content.paragraphs[idx] = val;
                    }
                    break;
                case 'button-text':
                    if (content.buttons && content.buttons[idx]) {
                        content.buttons[idx].text = val;
                    }
                    break;
                case 'button-href':
                    if (content.buttons && content.buttons[idx]) {
                        content.buttons[idx].href = val;
                    }
                    break;
            }
        },

        /* -----------------------------------------------------------
         * Step 4: Generate Page
         * --------------------------------------------------------- */
        generatePage: function () {
            this.goToStep(4);

            var enabledSections = $.grep(this.sections, function (s) {
                return s.enabled !== false;
            });

            if (!enabledSections.length) {
                SLC.showError('#slc-generate-error', 'No sections selected.');
                return;
            }

            this.showProgress('#slc-generate-progress', 'Generating page and downloading assets...');
            $('#slc-result').hide();
            this.hideError('#slc-generate-error');

            var title = $.trim($('#slc-page-title').val()) || 'Cloned Landing Page';

            $.ajax({
                url: slcData.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'slc_generate_page',
                    nonce: slcData.nonce,
                    title: title,
                    sections: JSON.stringify(enabledSections),
                    source_url: this.scannedData ? this.scannedData.url : ''
                },
                success: function (res) {
                    SLC.hideProgress('#slc-generate-progress');

                    if (res.success) {
                        SLC.showResult(res.data);
                    } else {
                        SLC.showError('#slc-generate-error', res.data || 'Generation failed.');
                    }
                },
                error: function () {
                    SLC.hideProgress('#slc-generate-progress');
                    SLC.showError('#slc-generate-error', 'Request failed. Please try again.');
                }
            });
        },

        showResult: function (data) {
            $('#slc-result').show();
            $('.slc-result-info').text('Page "' + ($('#slc-page-title').val() || 'Cloned Landing Page') + '" has been created as a draft.');
            $('#slc-edit-page').attr('href', data.edit_url);
            $('#slc-view-page').attr('href', data.view_url);
        },

        /* -----------------------------------------------------------
         * Delete Clone
         * --------------------------------------------------------- */
        deleteClone: function (e) {
            e.preventDefault();

            if (!confirm('Are you sure you want to delete this cloned page?')) {
                return;
            }

            var $btn = $(e.currentTarget);
            var pageId = $btn.data('page-id');
            var $row = $btn.closest('tr');

            $btn.prop('disabled', true);

            $.ajax({
                url: slcData.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'slc_delete_clone',
                    nonce: slcData.nonce,
                    page_id: pageId
                },
                success: function (res) {
                    if (res.success) {
                        $row.fadeOut(300, function () { $(this).remove(); });
                    } else {
                        alert(res.data || 'Delete failed.');
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    alert('Request failed.');
                    $btn.prop('disabled', false);
                }
            });
        },

        /* -----------------------------------------------------------
         * Reset
         * --------------------------------------------------------- */
        reset: function () {
            this.scannedData = null;
            this.sections = [];
            $('#slc-url').val('');
            $('#slc-sections-list').empty();
            $('#slc-customize-sections').empty();
            $('#slc-page-title').val('');
            $('#slc-result').hide();
            $('#slc-meta-info').hide();
            this.hideError('#slc-scan-error');
            this.hideError('#slc-generate-error');
            this.goToStep(1);
        },

        /* -----------------------------------------------------------
         * Utilities
         * --------------------------------------------------------- */
        showProgress: function (selector, text) {
            var $el = $(selector);
            $el.show().addClass('indeterminate');
            $el.find('.slc-progress-text').text(text);
        },

        hideProgress: function (selector) {
            $(selector).hide().removeClass('indeterminate');
        },

        showError: function (selector, msg) {
            $(selector).text(msg).show();
        },

        hideError: function (selector) {
            $(selector).hide().text('');
        },

        escHtml: function (str) {
            if (!str) return '';
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        },

        escAttr: function (str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }
    };

    $(document).ready(function () {
        SLC.init();
    });

})(jQuery);
