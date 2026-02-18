<?php
/**
 * Setup wizard full-screen UI.
 *
 * @package Starter_Auto_Setup
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$completed = get_option( 'starter_setup_completed', false );
?>
<div id="starter-wizard" class="starter-wizard-wrap">

    <!-- Progress Bar -->
    <div class="starter-wizard-header">
        <div class="starter-wizard-logo">
            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><rect width="32" height="32" rx="8" fill="#4f46e5"/><path d="M10 22V10l6 4-6 4v4zm6-8l6 4-6 4v-8z" fill="#fff"/></svg>
            <span>Starter</span>
        </div>
        <div class="starter-wizard-steps">
            <div class="wizard-step-indicator" data-step="1"><span class="step-num">1</span><span class="step-label">Store Info</span></div>
            <div class="wizard-step-connector"></div>
            <div class="wizard-step-indicator" data-step="2"><span class="step-num">2</span><span class="step-label">Store Type</span></div>
            <div class="wizard-step-connector"></div>
            <div class="wizard-step-indicator" data-step="3"><span class="step-num">3</span><span class="step-label">Payments</span></div>
            <div class="wizard-step-connector"></div>
            <div class="wizard-step-indicator" data-step="4"><span class="step-num">4</span><span class="step-label">Shipping</span></div>
            <div class="wizard-step-connector"></div>
            <div class="wizard-step-indicator" data-step="5"><span class="step-num">5</span><span class="step-label">Demo Content</span></div>
            <div class="wizard-step-connector"></div>
            <div class="wizard-step-indicator" data-step="6"><span class="step-num">6</span><span class="step-label">AI Assistant</span></div>
        </div>
        <a href="<?php echo esc_url( admin_url() ); ?>" class="starter-wizard-skip">Skip Setup</a>
    </div>

    <!-- Step 1: Store Info -->
    <div class="starter-wizard-step active" data-step="1">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#eef2ff"/><path d="M14 34V20l10-8 10 8v14H14z" stroke="#4f46e5" stroke-width="2" fill="none"/><rect x="20" y="26" width="8" height="8" rx="1" stroke="#4f46e5" stroke-width="2" fill="none"/></svg>
            </div>
            <h1>Let's set up your store</h1>
            <p class="wizard-step-desc">Tell us a bit about your business. This information will be used across your site.</p>

            <div class="wizard-form">
                <div class="wizard-field">
                    <label for="store_name">Store Name</label>
                    <input type="text" id="store_name" name="store_name" value="<?php echo esc_attr( get_option( 'blogname', '' ) ); ?>" placeholder="My Awesome Store">
                </div>

                <div class="wizard-field">
                    <label for="store_tagline">Tagline</label>
                    <input type="text" id="store_tagline" name="store_tagline" value="<?php echo esc_attr( get_option( 'blogdescription', '' ) ); ?>" placeholder="Quality products, delivered to your door">
                </div>

                <div class="wizard-field-row">
                    <div class="wizard-field">
                        <label for="currency">Currency</label>
                        <select id="currency" name="currency">
                            <option value="USD" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'USD' ); ?>>USD ($)</option>
                            <option value="EUR" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'EUR' ); ?>>EUR (&euro;)</option>
                            <option value="GBP" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'GBP' ); ?>>GBP (&pound;)</option>
                            <option value="CAD" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'CAD' ); ?>>CAD ($)</option>
                            <option value="AUD" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'AUD' ); ?>>AUD ($)</option>
                            <option value="JPY" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'JPY' ); ?>>JPY (&yen;)</option>
                            <option value="BRL" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'BRL' ); ?>>BRL (R$)</option>
                            <option value="INR" <?php selected( get_option( 'woocommerce_currency', 'USD' ), 'INR' ); ?>>INR (&#8377;)</option>
                        </select>
                    </div>

                    <div class="wizard-field">
                        <label for="country">Country / Region</label>
                        <select id="country" name="country">
                            <option value="US:CA" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'US:CA' ); ?>>United States</option>
                            <option value="GB" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'GB' ); ?>>United Kingdom</option>
                            <option value="CA:ON" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'CA:ON' ); ?>>Canada</option>
                            <option value="AU:VIC" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'AU:VIC' ); ?>>Australia</option>
                            <option value="DE" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'DE' ); ?>>Germany</option>
                            <option value="FR" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'FR' ); ?>>France</option>
                            <option value="IT" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'IT' ); ?>>Italy</option>
                            <option value="ES" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'ES' ); ?>>Spain</option>
                            <option value="BR:SP" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'BR:SP' ); ?>>Brazil</option>
                            <option value="JP" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'JP' ); ?>>Japan</option>
                            <option value="IN:MH" <?php selected( get_option( 'woocommerce_default_country', 'US:CA' ), 'IN:MH' ); ?>>India</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="wizard-step-footer">
            <div></div>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="next">
                Continue
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Step 2: Store Type -->
    <div class="starter-wizard-step" data-step="2">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#f0fdf4"/><path d="M14 20h20M14 28h20M14 20l4-6h12l4 6M18 28v8h12v-8" stroke="#059669" stroke-width="2" fill="none"/></svg>
            </div>
            <h1>What are you selling?</h1>
            <p class="wizard-step-desc">Choose your store type so we can optimize settings and suggest the best configuration.</p>

            <div class="wizard-type-grid">
                <label class="wizard-type-card">
                    <input type="radio" name="store_type" value="fashion" checked>
                    <div class="type-card-inner">
                        <div class="type-card-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><path d="M8 8l4-3h8l4 3-2 6H10L8 8z" stroke="currentColor" stroke-width="1.5" fill="none"/><path d="M10 14v14h12V14" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
                        </div>
                        <div class="type-card-title">Fashion</div>
                        <div class="type-card-desc">Clothing, shoes, and apparel</div>
                    </div>
                </label>

                <label class="wizard-type-card">
                    <input type="radio" name="store_type" value="electronics">
                    <div class="type-card-inner">
                        <div class="type-card-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><rect x="6" y="8" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5" fill="none"/><path d="M12 26h8M16 22v4" stroke="currentColor" stroke-width="1.5"/></svg>
                        </div>
                        <div class="type-card-title">Electronics</div>
                        <div class="type-card-desc">Gadgets, tech, and devices</div>
                    </div>
                </label>

                <label class="wizard-type-card">
                    <input type="radio" name="store_type" value="food">
                    <div class="type-card-inner">
                        <div class="type-card-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><circle cx="16" cy="18" r="8" stroke="currentColor" stroke-width="1.5" fill="none"/><path d="M12 8c0 3 2 5 4 6 2-1 4-3 4-6" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
                        </div>
                        <div class="type-card-title">Food & Drink</div>
                        <div class="type-card-desc">Groceries, meals, beverages</div>
                    </div>
                </label>

                <label class="wizard-type-card">
                    <input type="radio" name="store_type" value="beauty">
                    <div class="type-card-inner">
                        <div class="type-card-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><path d="M16 6c-3 4-6 8-6 13a6 6 0 0012 0c0-5-3-9-6-13z" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
                        </div>
                        <div class="type-card-title">Beauty</div>
                        <div class="type-card-desc">Skincare, makeup, wellness</div>
                    </div>
                </label>

                <label class="wizard-type-card">
                    <input type="radio" name="store_type" value="general">
                    <div class="type-card-inner">
                        <div class="type-card-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none"><rect x="6" y="6" width="8" height="8" rx="2" stroke="currentColor" stroke-width="1.5" fill="none"/><rect x="18" y="6" width="8" height="8" rx="2" stroke="currentColor" stroke-width="1.5" fill="none"/><rect x="6" y="18" width="8" height="8" rx="2" stroke="currentColor" stroke-width="1.5" fill="none"/><rect x="18" y="18" width="8" height="8" rx="2" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
                        </div>
                        <div class="type-card-title">General</div>
                        <div class="type-card-desc">A mix of everything</div>
                    </div>
                </label>
            </div>
        </div>
        <div class="wizard-step-footer">
            <button type="button" class="wizard-btn wizard-btn-secondary" data-action="prev">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M10 3l-5 5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back
            </button>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="next">
                Continue
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Step 3: Payments -->
    <div class="starter-wizard-step" data-step="3">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#fef3c7"/><rect x="10" y="16" width="28" height="18" rx="3" stroke="#d97706" stroke-width="2" fill="none"/><path d="M10 22h28" stroke="#d97706" stroke-width="2"/><rect x="14" y="28" width="8" height="3" rx="1" fill="#d97706" opacity="0.3"/></svg>
            </div>
            <h1>How will you get paid?</h1>
            <p class="wizard-step-desc">Select one or more payment gateways. You can always change this later.</p>

            <div class="wizard-payment-grid">
                <label class="wizard-payment-card">
                    <input type="checkbox" name="gateway" value="stripe" checked>
                    <div class="payment-card-inner">
                        <div class="payment-card-header">
                            <strong>Stripe</strong>
                            <span class="payment-badge recommended">Recommended</span>
                        </div>
                        <p>Accept credit cards, debit cards, Apple Pay, and Google Pay.</p>
                    </div>
                </label>

                <label class="wizard-payment-card">
                    <input type="checkbox" name="gateway" value="paypal">
                    <div class="payment-card-inner">
                        <div class="payment-card-header">
                            <strong>PayPal</strong>
                            <span class="payment-badge">Popular</span>
                        </div>
                        <p>Let customers pay with their PayPal account or credit card via PayPal.</p>
                    </div>
                </label>

                <label class="wizard-payment-card">
                    <input type="checkbox" name="gateway" value="cod">
                    <div class="payment-card-inner">
                        <div class="payment-card-header">
                            <strong>Cash on Delivery</strong>
                        </div>
                        <p>Accept cash payments when the order is delivered to the customer.</p>
                    </div>
                </label>
            </div>
        </div>
        <div class="wizard-step-footer">
            <button type="button" class="wizard-btn wizard-btn-secondary" data-action="prev">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M10 3l-5 5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back
            </button>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="next">
                Continue
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Step 4: Shipping -->
    <div class="starter-wizard-step" data-step="4">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#ede9fe"/><path d="M10 30h8M30 30h8M18 30h12" stroke="#7c3aed" stroke-width="2"/><path d="M10 26l2-10h16l4 4v6H10z" stroke="#7c3aed" stroke-width="2" fill="none"/><circle cx="14" cy="30" r="3" stroke="#7c3aed" stroke-width="2" fill="none"/><circle cx="34" cy="30" r="3" stroke="#7c3aed" stroke-width="2" fill="none"/></svg>
            </div>
            <h1>Set up shipping</h1>
            <p class="wizard-step-desc">Configure shipping rates for your domestic market. You can add more zones later.</p>

            <div class="wizard-form">
                <div class="wizard-field">
                    <label for="flat_rate">Standard Shipping Rate</label>
                    <div class="wizard-input-group">
                        <span class="input-prefix">$</span>
                        <input type="number" id="flat_rate" name="flat_rate" value="5.99" min="0" step="0.01" placeholder="5.99">
                    </div>
                    <span class="wizard-field-hint">The flat rate charged for standard shipping.</span>
                </div>

                <div class="wizard-field">
                    <label for="free_shipping_threshold">Free Shipping Threshold</label>
                    <div class="wizard-input-group">
                        <span class="input-prefix">$</span>
                        <input type="number" id="free_shipping_threshold" name="free_shipping_threshold" value="50" min="0" step="1" placeholder="50">
                    </div>
                    <span class="wizard-field-hint">Orders above this amount get free shipping. Set to 0 for always free.</span>
                </div>

                <div class="wizard-info-box">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="8" stroke="#4f46e5" stroke-width="1.5" fill="none"/><path d="M10 9v4M10 7h.01" stroke="#4f46e5" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <div>
                        <strong>Tip:</strong> We'll create a "Domestic" shipping zone for your country with flat rate and free shipping options. You can add international shipping zones later in WooCommerce settings.
                    </div>
                </div>
            </div>
        </div>
        <div class="wizard-step-footer">
            <button type="button" class="wizard-btn wizard-btn-secondary" data-action="prev">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M10 3l-5 5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back
            </button>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="next">
                Continue
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Step 5: Demo Content -->
    <div class="starter-wizard-step" data-step="5">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#fce7f3"/><path d="M14 14h20v20H14z" stroke="#db2777" stroke-width="2" fill="none"/><path d="M14 20h20M22 14v20" stroke="#db2777" stroke-width="2"/><circle cx="18" cy="17" r="1" fill="#db2777"/><circle cx="18" cy="24" r="1" fill="#db2777"/><circle cx="18" cy="30" r="1" fill="#db2777"/></svg>
            </div>
            <h1>Import demo content?</h1>
            <p class="wizard-step-desc">We can populate your store with sample products, categories, and blog posts so you can see it in action right away.</p>

            <div class="wizard-demo-options">
                <label class="wizard-demo-card selected">
                    <input type="radio" name="import_demo" value="yes" checked>
                    <div class="demo-card-inner">
                        <div class="demo-card-check">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/><path d="M8 12l3 3 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <h3>Yes, import demo content</h3>
                        <p>12 sample products, 5 categories, 3 blog posts, and all essential pages. You can edit or delete them later.</p>
                        <ul class="demo-includes">
                            <li>12 products with descriptions and prices</li>
                            <li>5 product categories</li>
                            <li>3 blog posts</li>
                            <li>Product variations (size, color)</li>
                        </ul>
                    </div>
                </label>

                <label class="wizard-demo-card">
                    <input type="radio" name="import_demo" value="no">
                    <div class="demo-card-inner">
                        <div class="demo-card-check">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/><path d="M15 9l-6 6M9 9l6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </div>
                        <h3>No, start from scratch</h3>
                        <p>Skip demo content and add your own products manually or import from Shopify.</p>
                    </div>
                </label>
            </div>

            <div class="wizard-import-progress" style="display:none;">
                <div class="import-progress-bar">
                    <div class="import-progress-fill"></div>
                </div>
                <p class="import-progress-text">Importing demo content...</p>
            </div>
        </div>
        <div class="wizard-step-footer">
            <button type="button" class="wizard-btn wizard-btn-secondary" data-action="prev">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M10 3l-5 5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back
            </button>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="next">
                Continue
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Step 6: AI Assistant -->
    <div class="starter-wizard-step" data-step="6">
        <div class="wizard-step-content">
            <div class="wizard-step-icon">
                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="12" fill="#ecfdf5"/><path d="M16 18c0-4.4 3.6-8 8-8s8 3.6 8 8-3.6 8-8 8" stroke="#059669" stroke-width="2" fill="none"/><path d="M16 26h4l2 8h4l2-8h4" stroke="#059669" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/><circle cx="20" cy="16" r="1.5" fill="#059669"/><circle cx="28" cy="16" r="1.5" fill="#059669"/></svg>
            </div>
            <h1>Connect AI Assistant</h1>
            <p class="wizard-step-desc">Connect the Starter AI Assistant to get smart product descriptions, SEO content, and customer support powered by AI.</p>

            <div class="wizard-form">
                <div class="wizard-field">
                    <label for="api_key">OpenAI API Key <span class="field-optional">(optional)</span></label>
                    <input type="password" id="api_key" name="api_key" placeholder="sk-..." autocomplete="off">
                    <span class="wizard-field-hint">Enter your OpenAI API key to enable AI-powered features. You can add this later in the AI Assistant settings.</span>
                </div>

                <div class="wizard-info-box">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="8" stroke="#059669" stroke-width="1.5" fill="none"/><path d="M10 9v4M10 7h.01" stroke="#059669" stroke-width="1.5" stroke-linecap="round"/></svg>
                    <div>
                        <strong>AI Assistant features:</strong>
                        <ul style="margin: 8px 0 0; padding-left: 20px; font-size: 13px;">
                            <li>Generate product descriptions from images or keywords</li>
                            <li>Write SEO-optimized content automatically</li>
                            <li>Smart customer support chatbot</li>
                            <li>Product recommendation engine</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="wizard-step-footer">
            <button type="button" class="wizard-btn wizard-btn-secondary" data-action="prev">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M10 3l-5 5 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Back
            </button>
            <button type="button" class="wizard-btn wizard-btn-primary" data-action="finish">
                Finish Setup
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M4 8l3 3 5-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

    <!-- Completion Screen -->
    <div class="starter-wizard-step wizard-complete-screen" data-step="complete">
        <div class="wizard-step-content wizard-complete-content">
            <div class="wizard-celebration">
                <div class="celebration-icon">
                    <svg width="80" height="80" viewBox="0 0 80 80" fill="none">
                        <circle cx="40" cy="40" r="36" fill="#ecfdf5" stroke="#10b981" stroke-width="3"/>
                        <path d="M26 40l10 10 18-20" stroke="#10b981" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h1>Your store is ready!</h1>
                <p class="wizard-step-desc">Congratulations! Your store has been configured and is ready to go. Here's what we set up for you:</p>

                <div class="wizard-summary-grid">
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>WordPress configured</span>
                    </div>
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>WooCommerce set up</span>
                    </div>
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>Essential pages created</span>
                    </div>
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>Payment gateways ready</span>
                    </div>
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>Shipping zones configured</span>
                    </div>
                    <div class="summary-item">
                        <div class="summary-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 12l2 2 4-4" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" stroke="#10b981" stroke-width="2" fill="none"/></svg>
                        </div>
                        <span>Security hardened</span>
                    </div>
                </div>

                <div class="wizard-complete-actions">
                    <a href="<?php echo esc_url( admin_url() ); ?>" class="wizard-btn wizard-btn-primary wizard-btn-large">
                        Go to Dashboard
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3l5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="wizard-btn wizard-btn-secondary wizard-btn-large" target="_blank">
                        View Store
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 3h7v7M13 3L6 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="starter-wizard-loading" style="display:none;">
        <div class="wizard-spinner"></div>
        <p class="wizard-loading-text">Configuring your store...</p>
    </div>
</div>
