/**
 * Starter Setup Wizard JS
 *
 * @package Starter_Auto_Setup
 */

(function ($) {
    'use strict';

    var Wizard = {
        currentStep: 1,
        totalSteps: 6,

        init: function () {
            this.bindEvents();
            this.updateStepIndicators();
        },

        bindEvents: function () {
            var self = this;

            // Next button.
            $(document).on('click', '[data-action="next"]', function () {
                self.nextStep();
            });

            // Previous button.
            $(document).on('click', '[data-action="prev"]', function () {
                self.prevStep();
            });

            // Finish button.
            $(document).on('click', '[data-action="finish"]', function () {
                self.finishSetup();
            });

            // Store type card selection visual.
            $(document).on('change', '.wizard-type-card input', function () {
                $('.wizard-type-card .type-card-inner').removeClass('selected');
                $(this).next('.type-card-inner').addClass('selected');
            });

            // Demo card selection visual.
            $(document).on('change', '.wizard-demo-card input', function () {
                $('.wizard-demo-card').removeClass('selected');
                $(this).closest('.wizard-demo-card').addClass('selected');
            });

            // Enter key advances on text inputs.
            $(document).on('keypress', '.wizard-field input', function (e) {
                if (e.which === 13) {
                    e.preventDefault();
                    var $step = $(this).closest('.starter-wizard-step');
                    $step.find('[data-action="next"], [data-action="finish"]').trigger('click');
                }
            });
        },

        nextStep: function () {
            var self = this;
            var $currentStep = $('.starter-wizard-step[data-step="' + this.currentStep + '"]');

            // Collect step data and save.
            var stepData = this.collectStepData(this.currentStep);
            var stepName = this.getStepName(this.currentStep);

            this.showLoading('Saving...');

            // Handle demo content import on step 5.
            if (this.currentStep === 5) {
                var importDemo = $('input[name="import_demo"]:checked').val();
                if (importDemo === 'yes') {
                    this.importDemoContent(function () {
                        self.advanceToNextStep();
                    });
                    return;
                }
            }

            // Save step data via AJAX.
            $.ajax({
                url: starterWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'starter_wizard_save_step',
                    nonce: starterWizard.nonce,
                    step: stepName,
                    data: stepData
                },
                success: function (response) {
                    self.hideLoading();
                    if (response.success) {
                        self.advanceToNextStep();
                    } else {
                        self.showError('Something went wrong. Please try again.');
                    }
                },
                error: function () {
                    self.hideLoading();
                    self.showError('Network error. Please check your connection.');
                }
            });
        },

        advanceToNextStep: function () {
            if (this.currentStep >= this.totalSteps) {
                return;
            }

            var $currentStep = $('.starter-wizard-step[data-step="' + this.currentStep + '"]');
            var nextStep = this.currentStep + 1;
            var $nextStep = $('.starter-wizard-step[data-step="' + nextStep + '"]');

            // Animate transition.
            $currentStep.css('animation', 'fadeOutLeft 0.25s ease forwards');
            setTimeout(function () {
                $currentStep.removeClass('active').css('animation', '');
                $nextStep.addClass('active').css('animation', 'fadeInRight 0.3s ease');
                setTimeout(function () {
                    $nextStep.css('animation', '');
                }, 300);
            }, 250);

            this.currentStep = nextStep;
            this.updateStepIndicators();
        },

        prevStep: function () {
            if (this.currentStep <= 1) {
                return;
            }

            var $currentStep = $('.starter-wizard-step[data-step="' + this.currentStep + '"]');
            var prevStep = this.currentStep - 1;
            var $prevStep = $('.starter-wizard-step[data-step="' + prevStep + '"]');

            $currentStep.css('animation', 'fadeOutRight 0.25s ease forwards');
            setTimeout(function () {
                $currentStep.removeClass('active').css('animation', '');
                $prevStep.addClass('active').css('animation', 'fadeInLeft 0.3s ease');
                setTimeout(function () {
                    $prevStep.css('animation', '');
                }, 300);
            }, 250);

            this.currentStep = prevStep;
            this.updateStepIndicators();
        },

        finishSetup: function () {
            var self = this;
            var stepData = this.collectStepData(this.currentStep);
            var stepName = this.getStepName(this.currentStep);

            this.showLoading('Finishing setup...');

            // Save last step data first.
            $.ajax({
                url: starterWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'starter_wizard_save_step',
                    nonce: starterWizard.nonce,
                    step: stepName,
                    data: stepData
                },
                success: function () {
                    // Then mark setup as complete.
                    $.ajax({
                        url: starterWizard.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'starter_wizard_finish',
                            nonce: starterWizard.nonce
                        },
                        success: function (response) {
                            self.hideLoading();
                            if (response.success) {
                                self.showCompletionScreen();
                            }
                        },
                        error: function () {
                            self.hideLoading();
                            self.showError('Network error. Please check your connection.');
                        }
                    });
                },
                error: function () {
                    self.hideLoading();
                    self.showError('Network error. Please check your connection.');
                }
            });
        },

        importDemoContent: function (callback) {
            var self = this;
            var $progress = $('.wizard-import-progress');
            var $fill = $progress.find('.import-progress-fill');
            var $text = $progress.find('.import-progress-text');

            $progress.show();
            $fill.css('width', '10%');
            $text.text('Creating categories...');

            // Animate progress while importing.
            var progressInterval = setInterval(function () {
                var current = parseFloat($fill.css('width')) / $fill.parent().width() * 100;
                if (current < 85) {
                    $fill.css('width', (current + 5) + '%');
                }
                if (current > 20 && current < 50) {
                    $text.text('Creating products...');
                } else if (current >= 50 && current < 75) {
                    $text.text('Adding blog posts...');
                } else if (current >= 75) {
                    $text.text('Almost done...');
                }
            }, 500);

            $.ajax({
                url: starterWizard.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'starter_wizard_import_demo',
                    nonce: starterWizard.nonce
                },
                success: function (response) {
                    clearInterval(progressInterval);
                    $fill.css('width', '100%');
                    $text.text('Demo content imported!');

                    setTimeout(function () {
                        self.hideLoading();
                        $progress.hide();
                        if (callback) {
                            callback();
                        }
                    }, 800);
                },
                error: function () {
                    clearInterval(progressInterval);
                    self.hideLoading();
                    $progress.hide();
                    self.showError('Failed to import demo content. You can try again later.');
                    if (callback) {
                        callback();
                    }
                }
            });
        },

        showCompletionScreen: function () {
            var $currentStep = $('.starter-wizard-step[data-step="' + this.currentStep + '"]');
            var $complete = $('.starter-wizard-step[data-step="complete"]');

            // Hide header steps.
            $('.starter-wizard-steps').fadeOut(200);
            $('.starter-wizard-skip').fadeOut(200);

            $currentStep.css('animation', 'fadeOutLeft 0.3s ease forwards');
            setTimeout(function () {
                $currentStep.removeClass('active').css('animation', '');
                $complete.addClass('active');
            }, 300);
        },

        collectStepData: function (step) {
            var data = {};

            switch (step) {
                case 1:
                    data.store_name = $('#store_name').val();
                    data.store_tagline = $('#store_tagline').val();
                    data.currency = $('#currency').val();
                    data.country = $('#country').val();
                    break;
                case 2:
                    data.store_type = $('input[name="store_type"]:checked').val() || 'general';
                    break;
                case 3:
                    var gateways = [];
                    $('input[name="gateway"]:checked').each(function () {
                        gateways.push($(this).val());
                    });
                    data.gateways = gateways.join(',');
                    break;
                case 4:
                    data.flat_rate = $('#flat_rate').val();
                    data.free_shipping_threshold = $('#free_shipping_threshold').val();
                    break;
                case 5:
                    data.import_demo = $('input[name="import_demo"]:checked').val();
                    break;
                case 6:
                    data.api_key = $('#api_key').val();
                    break;
            }

            return data;
        },

        getStepName: function (step) {
            var names = {
                1: 'store-info',
                2: 'store-type',
                3: 'payments',
                4: 'shipping',
                5: 'demo-content',
                6: 'ai-assistant'
            };
            return names[step] || '';
        },

        updateStepIndicators: function () {
            var self = this;

            $('.wizard-step-indicator').each(function () {
                var step = parseInt($(this).data('step'), 10);
                $(this).removeClass('active completed');

                if (step === self.currentStep) {
                    $(this).addClass('active');
                } else if (step < self.currentStep) {
                    $(this).addClass('completed');
                }
            });

            // Update connectors.
            $('.wizard-step-connector').each(function (index) {
                if (index < self.currentStep - 1) {
                    $(this).addClass('active');
                } else {
                    $(this).removeClass('active');
                }
            });
        },

        showLoading: function (text) {
            var $loading = $('.starter-wizard-loading');
            $loading.find('.wizard-loading-text').text(text || 'Configuring your store...');
            $loading.fadeIn(150);
        },

        hideLoading: function () {
            $('.starter-wizard-loading').fadeOut(150);
        },

        showError: function (message) {
            // Simple error display.
            var $error = $('<div class="wizard-error-toast">' + message + '</div>');
            $error.css({
                position: 'fixed',
                bottom: '24px',
                left: '50%',
                transform: 'translateX(-50%)',
                background: '#ef4444',
                color: '#fff',
                padding: '12px 24px',
                borderRadius: '10px',
                fontSize: '14px',
                fontWeight: '500',
                zIndex: 1000001,
                boxShadow: '0 4px 12px rgba(239, 68, 68, 0.3)',
                animation: 'fadeInUp 0.3s ease'
            });
            $('body').append($error);
            setTimeout(function () {
                $error.fadeOut(300, function () {
                    $(this).remove();
                });
            }, 4000);
        }
    };

    // Add transition animations via CSS.
    var animStyles = document.createElement('style');
    animStyles.textContent = [
        '@keyframes fadeOutLeft { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(-30px); } }',
        '@keyframes fadeInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }',
        '@keyframes fadeOutRight { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(30px); } }',
        '@keyframes fadeInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }'
    ].join('\n');
    document.head.appendChild(animStyles);

    $(document).ready(function () {
        Wizard.init();
    });

})(jQuery);
