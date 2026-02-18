/**
 * WooCommerce Scripts
 *
 * Handles AJAX add to cart, quick view modal, wishlist toggle,
 * cart quantity controls, grid/list view toggle, and gallery.
 *
 * @package Starter_Starter
 */

(function ($) {
	'use strict';

	var StarterWoo = {

		init: function () {
			this.bindEvents();
			this.initQuickViewModal();
		},

		bindEvents: function () {
			// AJAX add to cart (product cards).
			$(document).on('click', '.js-add-to-cart', this.handleAddToCart);

			// Quick view.
			$(document).on('click', '.js-quick-view', this.handleQuickView);

			// Wishlist toggle.
			$(document).on('click', '.js-toggle-wishlist', this.handleWishlistToggle);

			// Cart quantity controls.
			$(document).on('click', '.js-quantity-minus', this.handleQuantityMinus);
			$(document).on('click', '.js-quantity-plus', this.handleQuantityPlus);

			// Cart item removal.
			$(document).on('click', '.js-remove-cart-item', this.handleRemoveCartItem);

			// Grid/List view toggle.
			$(document).on('click', '.js-view-toggle', this.handleViewToggle);

			// Gallery thumbnail click.
			$(document).on('click', '.js-gallery-thumb', this.handleGalleryThumb);

			// Close quick view.
			$(document).on('click', '.quick-view-overlay, .quick-view-modal__close', this.closeQuickView);
			$(document).on('keydown', function (e) {
				if (e.key === 'Escape') {
					StarterWoo.closeQuickView();
				}
			});
		},

		// =====================================================================
		// AJAX Add to Cart
		// =====================================================================

		handleAddToCart: function (e) {
			e.preventDefault();

			var $btn = $(this);
			var productId = $btn.data('product-id');

			if ($btn.hasClass('is-loading')) {
				return;
			}

			$btn.addClass('is-loading');

			$.ajax({
				url: starterWoo.ajaxUrl,
				type: 'POST',
				data: {
					action: 'starter_add_to_cart',
					product_id: productId,
					quantity: 1,
					nonce: starterWoo.nonce
				},
				success: function (response) {
					$btn.removeClass('is-loading');

					if (response.success) {
						// Update cart fragments.
						if (response.data.fragments) {
							$.each(response.data.fragments, function (key, value) {
								$(key).replaceWith(value);
							});
						}

						// Update cart count.
						if (response.data.cart_count !== undefined) {
							$('.header-cart-count')
								.attr('data-count', response.data.cart_count)
								.text(response.data.cart_count);
						}

						StarterWoo.showToast(
							starterWoo.i18n.addedToCart +
							' <a href="' + starterWoo.cartUrl + '" class="woo-toast__link">' +
							starterWoo.i18n.viewCart + '</a>',
							'success'
						);
					} else {
						StarterWoo.showToast(response.data.message || 'Error', 'error');
					}
				},
				error: function () {
					$btn.removeClass('is-loading');
					StarterWoo.showToast('An error occurred.', 'error');
				}
			});
		},

		// =====================================================================
		// Quick View
		// =====================================================================

		initQuickViewModal: function () {
			if ($('.quick-view-overlay').length === 0) {
				$('body').append(
					'<div class="quick-view-overlay"></div>' +
					'<div class="quick-view-modal" role="dialog" aria-modal="true">' +
						'<button type="button" class="quick-view-modal__close" aria-label="Close">&times;</button>' +
						'<div class="quick-view-modal__body"></div>' +
					'</div>'
				);
			}
		},

		handleQuickView: function (e) {
			e.preventDefault();

			var productId = $(this).data('product-id');
			var $modal = $('.quick-view-modal');
			var $overlay = $('.quick-view-overlay');
			var $body = $modal.find('.quick-view-modal__body');

			$body.html('<div style="text-align:center;padding:40px;">' + starterWoo.i18n.loading + '</div>');
			$modal.addClass('is-active');
			$overlay.addClass('is-active');
			$('body').css('overflow', 'hidden');

			$.ajax({
				url: starterWoo.ajaxUrl,
				type: 'POST',
				data: {
					action: 'starter_quick_view',
					product_id: productId,
					nonce: starterWoo.nonce
				},
				success: function (response) {
					if (response.success) {
						var data = response.data;
						var stockHtml = data.in_stock
							? '<span style="color:var(--woo-success);">' + starterWoo.i18n.addToCart + '</span>'
							: '<span style="color:var(--woo-accent);">' + starterWoo.i18n.outOfStock + '</span>';

						var ratingHtml = '';
						if (data.average_rating > 0) {
							var width = (parseFloat(data.average_rating) / 5) * 100;
							ratingHtml = '<div class="star-rating"><span style="width:' + width + '%"></span></div>' +
								'<span style="font-size:12px;color:var(--woo-text-light);">(' + data.review_count + ')</span>';
						}

						var html =
							'<div class="quick-view-modal__content">' +
								'<div class="quick-view-modal__image">' +
									'<img src="' + data.image + '" alt="' + StarterWoo.escAttr(data.name) + '">' +
								'</div>' +
								'<div class="quick-view-modal__info">' +
									'<h2>' + StarterWoo.escHtml(data.name) + '</h2>' +
									(ratingHtml ? '<div style="display:flex;align-items:center;gap:6px;margin-bottom:12px;">' + ratingHtml + '</div>' : '') +
									'<div class="quick-view-modal__price">' + data.price_html + '</div>' +
									'<div class="quick-view-modal__description">' + data.description + '</div>' +
									'<p>' + stockHtml + '</p>' +
									(data.in_stock && !data.is_variable ?
										'<button type="button" class="btn btn--primary js-add-to-cart" data-product-id="' + data.id + '">' + starterWoo.i18n.addToCart + '</button> ' : '') +
									'<a href="' + data.permalink + '" class="quick-view-modal__link">View full details &rarr;</a>' +
								'</div>' +
							'</div>';

						$body.html(html);
					} else {
						$body.html('<p style="text-align:center;padding:40px;">Product not found.</p>');
					}
				},
				error: function () {
					$body.html('<p style="text-align:center;padding:40px;">An error occurred.</p>');
				}
			});
		},

		closeQuickView: function () {
			$('.quick-view-modal').removeClass('is-active');
			$('.quick-view-overlay').removeClass('is-active');
			$('body').css('overflow', '');
		},

		// =====================================================================
		// Wishlist
		// =====================================================================

		handleWishlistToggle: function (e) {
			e.preventDefault();

			var $btn = $(this);
			var productId = $btn.data('product-id');

			$.ajax({
				url: starterWoo.ajaxUrl,
				type: 'POST',
				data: {
					action: 'starter_toggle_wishlist',
					product_id: productId,
					nonce: starterWoo.nonce
				},
				success: function (response) {
					if (response.success) {
						var isAdded = response.data.action === 'added';

						// Update all wishlist buttons for this product.
						$('.js-toggle-wishlist[data-product-id="' + productId + '"]').each(function () {
							var $el = $(this);
							$el.toggleClass('is-active', isAdded);

							// Update SVG fill.
							$el.find('svg').attr('fill', isAdded ? 'currentColor' : 'none');

							// Update label text if present.
							var $label = $el.find('span');
							if ($label.length) {
								$label.text(isAdded ? 'In wishlist' : 'Add to wishlist');
							}
						});

						StarterWoo.showToast(response.data.message, 'success');
					}
				}
			});
		},

		// =====================================================================
		// Cart Quantity Controls
		// =====================================================================

		handleQuantityMinus: function () {
			var $input = $(this).closest('.quantity-control').find('input[type="number"]');
			var val = parseInt($input.val(), 10) || 1;
			var min = parseInt($input.attr('min'), 10) || 0;
			if (val > min) {
				$input.val(val - 1).trigger('change');
			}
		},

		handleQuantityPlus: function () {
			var $input = $(this).closest('.quantity-control').find('input[type="number"]');
			var val = parseInt($input.val(), 10) || 0;
			var max = parseInt($input.attr('max'), 10) || 9999;
			if (val < max) {
				$input.val(val + 1).trigger('change');
			}
		},

		// =====================================================================
		// Remove Cart Item
		// =====================================================================

		handleRemoveCartItem: function (e) {
			e.preventDefault();

			var $btn = $(this);
			var cartItemKey = $btn.data('cart-item-key');
			var $cartItem = $btn.closest('.cart-item');

			$cartItem.css('opacity', '0.5');

			$.ajax({
				url: starterWoo.ajaxUrl,
				type: 'POST',
				data: {
					action: 'starter_remove_cart_item',
					cart_item_key: cartItemKey,
					nonce: starterWoo.nonce
				},
				success: function (response) {
					if (response.success) {
						$cartItem.slideUp(300, function () {
							$(this).remove();

							// If cart is now empty, reload page.
							if ($('.cart-item').length === 0) {
								window.location.reload();
							}
						});

						// Update cart count.
						$('.header-cart-count')
							.attr('data-count', response.data.cart_count)
							.text(response.data.cart_count);

						// Update fragments.
						if (response.data.fragments) {
							$.each(response.data.fragments, function (key, value) {
								$(key).replaceWith(value);
							});
						}
					} else {
						$cartItem.css('opacity', '1');
						StarterWoo.showToast(response.data.message || 'Error', 'error');
					}
				},
				error: function () {
					$cartItem.css('opacity', '1');
					StarterWoo.showToast('An error occurred.', 'error');
				}
			});
		},

		// =====================================================================
		// Grid / List View Toggle
		// =====================================================================

		handleViewToggle: function () {
			var $btn = $(this);
			var view = $btn.data('view');

			$('.js-view-toggle').removeClass('is-active');
			$btn.addClass('is-active');

			var $products = $('ul.products');
			if (view === 'list') {
				$products.addClass('list-view');
			} else {
				$products.removeClass('list-view');
			}

			// Persist preference.
			try {
				localStorage.setItem('starter_shop_view', view);
			} catch (e) {
				// localStorage not available.
			}
		},

		// =====================================================================
		// Gallery Thumbnail
		// =====================================================================

		handleGalleryThumb: function () {
			var $thumb = $(this);
			var largeUrl = $thumb.data('large');
			var fullUrl = $thumb.data('full');

			$('.js-gallery-thumb').removeClass('is-active');
			$thumb.addClass('is-active');

			var $mainImage = $('.single-product__gallery-main');
			var $img = $mainImage.find('.single-product__image');
			var $link = $mainImage.find('.single-product__main-image');

			if ($img.length) {
				$img.attr('src', largeUrl);
			}
			if ($link.length && fullUrl) {
				$link.attr('href', fullUrl);
			}
		},

		// =====================================================================
		// Toast Notifications
		// =====================================================================

		showToast: function (message, type) {
			var $existing = $('.woo-toast');
			if ($existing.length) {
				$existing.remove();
			}

			var typeClass = type === 'error' ? 'woo-toast--error' : 'woo-toast--success';
			var $toast = $('<div class="woo-toast ' + typeClass + '">' + message + '</div>');

			$('body').append($toast);

			// Trigger reflow for CSS transition.
			$toast[0].offsetHeight;
			$toast.addClass('is-visible');

			setTimeout(function () {
				$toast.removeClass('is-visible');
				setTimeout(function () {
					$toast.remove();
				}, 300);
			}, 4000);
		},

		// =====================================================================
		// Utility: Escape HTML
		// =====================================================================

		escHtml: function (str) {
			var div = document.createElement('div');
			div.appendChild(document.createTextNode(str));
			return div.innerHTML;
		},

		escAttr: function (str) {
			return StarterWoo.escHtml(str).replace(/"/g, '&quot;');
		}
	};

	// Initialize on DOM ready.
	$(function () {
		StarterWoo.init();

		// Restore shop view preference.
		try {
			var savedView = localStorage.getItem('starter_shop_view');
			if (savedView === 'list') {
				$('.js-view-toggle[data-view="list"]').trigger('click');
			}
		} catch (e) {
			// localStorage not available.
		}
	});

})(jQuery);
