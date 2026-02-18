/**
 * STARTER STARTER - WooCommerce Shop JavaScript
 * AJAX cart, filters, quick view, wishlist, variations
 *
 * @package Starter_Starter
 */

(function () {
  'use strict';

  /* ==========================================================================
     Helpers
     ========================================================================== */

  function qs(selector, parent) {
    return (parent || document).querySelector(selector);
  }

  function qsa(selector, parent) {
    return Array.from((parent || document).querySelectorAll(selector));
  }

  function on(el, event, handler, opts) {
    if (el) el.addEventListener(event, handler, opts || false);
  }

  function delegate(parent, selector, event, handler) {
    on(parent, event, function (e) {
      var target = e.target.closest(selector);
      if (target && parent.contains(target)) {
        handler.call(target, e);
      }
    });
  }

  /**
   * WP AJAX helper.
   * Expects a global `starterData` object with ajaxUrl and nonce.
   */
  function wpAjax(action, data) {
    var config = window.starterData || {};
    var url = config.ajaxUrl || '/wp-admin/admin-ajax.php';
    var fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', config.nonce || '');
    if (data) {
      Object.keys(data).forEach(function (key) {
        fd.append(key, data[key]);
      });
    }
    return fetch(url, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); });
  }

  /* ==========================================================================
     1. AJAX Add to Cart
     ========================================================================== */

  function initAjaxAddToCart() {
    delegate(document, '.ajax-add-to-cart, .add_to_cart_button, .product-card__action[data-action="add-to-cart"]', 'click', function (e) {
      e.preventDefault();
      var btn = this;
      var productId = btn.dataset.productId || btn.dataset.product_id;
      var quantity = 1;

      // Check nearby quantity selector
      var form = btn.closest('form');
      var qtyInput = form ? qs('.quantity-input, input[type="number"][name="quantity"]', form) : null;
      if (qtyInput) quantity = parseInt(qtyInput.value, 10) || 1;

      if (!productId) return;

      // Loading state
      btn.classList.add('loading', 'is-loading');
      var originalText = btn.innerHTML;
      btn.innerHTML = '<span class="loading-spinner"></span>';
      btn.disabled = true;

      wpAjax('starter_add_to_cart', {
        product_id: productId,
        quantity: quantity
      })
        .then(function (res) {
          if (res.success) {
            // Update cart count
            qsa('.cart-count, .header-cart-count').forEach(function (el) {
              el.textContent = res.data.cart_count || '';
              if (el.dataset) el.dataset.count = res.data.cart_count || '0';
            });

            // Update mini cart HTML
            var miniCartItems = qs('.mini-cart-items, .header-cart__dropdown .cart-items');
            if (miniCartItems && res.data.mini_cart_html) {
              miniCartItems.innerHTML = res.data.mini_cart_html;
            }

            // Update cart total
            var miniCartTotal = qs('.mini-cart-total .amount');
            if (miniCartTotal && res.data.cart_total) {
              miniCartTotal.textContent = res.data.cart_total;
            }

            // Fly to cart animation
            flyToCart(btn);

            // Toast notification
            if (window.StarterToast) {
              window.StarterToast.show('Product added to cart!', 'success');
            }

            // Trigger custom event
            document.body.dispatchEvent(new CustomEvent('added_to_cart', {
              detail: { productId: productId, quantity: quantity }
            }));
          } else {
            if (window.StarterToast) {
              window.StarterToast.show(res.data || 'Could not add to cart.', 'error');
            }
          }
        })
        .catch(function () {
          if (window.StarterToast) {
            window.StarterToast.show('Network error. Please try again.', 'error');
          }
        })
        .finally(function () {
          btn.classList.remove('loading', 'is-loading');
          btn.innerHTML = originalText;
          btn.disabled = false;
        });
    });
  }

  /**
   * Fly-to-cart animation: clone the product image and animate toward the cart icon.
   */
  function flyToCart(btn) {
    var cartIcon = qs('.header-action-btn[data-toggle="mini-cart"], .header-cart__link, .cart-icon');
    if (!cartIcon) return;

    var card = btn.closest('.product-card, .product-card__inner, .product');
    var img = card ? qs('img', card) : null;
    if (!img) return;

    var imgRect = img.getBoundingClientRect();
    var cartRect = cartIcon.getBoundingClientRect();

    var clone = document.createElement('img');
    clone.src = img.src;
    clone.style.cssText =
      'position:fixed;z-index:99999;pointer-events:none;border-radius:8px;' +
      'width:' + imgRect.width + 'px;height:' + imgRect.height + 'px;' +
      'top:' + imgRect.top + 'px;left:' + imgRect.left + 'px;' +
      'transition:all 0.7s cubic-bezier(0.2,1,0.3,1);opacity:1;';
    document.body.appendChild(clone);

    // Force reflow then animate
    clone.offsetHeight; // eslint-disable-line no-unused-expressions

    requestAnimationFrame(function () {
      clone.style.top = cartRect.top + 'px';
      clone.style.left = cartRect.left + 'px';
      clone.style.width = '30px';
      clone.style.height = '30px';
      clone.style.opacity = '0.3';
    });

    setTimeout(function () {
      if (clone.parentNode) clone.parentNode.removeChild(clone);
      // Bounce cart icon
      cartIcon.style.transform = 'scale(1.3)';
      setTimeout(function () { cartIcon.style.transform = ''; }, 200);
    }, 750);
  }

  /* ==========================================================================
     2. Product Filters (AJAX)
     ========================================================================== */

  function initProductFilters() {
    var sidebar = qs('.shop-sidebar');
    var productsContainer = qs('.products-grid, ul.products');
    var resultCount = qs('.shop-result-count, .woocommerce-result-count, .shop-toolbar__count');
    if (!sidebar || !productsContainer) return;

    var filterTimeout;

    function collectFilters() {
      var filters = {};

      // Category checkboxes
      var cats = qsa('input[name="product_cat[]"]:checked', sidebar);
      if (cats.length) {
        filters.product_cat = cats.map(function (cb) { return cb.value; }).join(',');
      }

      // Attribute checkboxes
      qsa('[data-attribute]', sidebar).forEach(function (group) {
        var attr = group.dataset.attribute;
        var checked = qsa('input:checked', group);
        if (checked.length) {
          filters['filter_' + attr] = checked.map(function (cb) { return cb.value; }).join(',');
        }
      });

      // Price range
      var minPrice = qs('[name="min_price"]', sidebar);
      var maxPrice = qs('[name="max_price"]', sidebar);
      if (minPrice && minPrice.value) filters.min_price = minPrice.value;
      if (maxPrice && maxPrice.value) filters.max_price = maxPrice.value;

      // Sort
      var sortSelect = qs('.woocommerce-ordering select, .shop-sort select, .shop-toolbar__sort select');
      if (sortSelect) filters.orderby = sortSelect.value;

      return filters;
    }

    function applyFilters() {
      var filters = collectFilters();

      productsContainer.style.opacity = '0.5';
      productsContainer.style.pointerEvents = 'none';

      wpAjax('starter_filter_products', filters)
        .then(function (res) {
          if (res.success) {
            productsContainer.innerHTML = res.data.html || '';
            if (resultCount && res.data.count !== undefined) {
              var countText = res.data.count + ' product' + (res.data.count !== 1 ? 's' : '') + ' found';
              var countInner = qs('.woocommerce-result-count', resultCount);
              if (countInner) {
                countInner.textContent = countText;
              } else {
                resultCount.textContent = countText;
              }
            }

            // Update URL without reload
            var params = new URLSearchParams(filters);
            var newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            history.replaceState(null, '', newUrl);

            // Reinit scroll animations for new cards
            animateNewElements(productsContainer);
          }
        })
        .catch(function () {
          if (window.StarterToast) {
            window.StarterToast.show('Error loading products. Please try again.', 'error');
          }
        })
        .finally(function () {
          productsContainer.style.opacity = '';
          productsContainer.style.pointerEvents = '';
        });
    }

    // Listen for filter changes (debounced)
    delegate(sidebar, 'input[type="checkbox"]', 'change', function () {
      clearTimeout(filterTimeout);
      filterTimeout = setTimeout(applyFilters, 300);
    });

    // Price range inputs
    on(qs('[name="min_price"]', sidebar), 'change', function () {
      clearTimeout(filterTimeout);
      filterTimeout = setTimeout(applyFilters, 300);
    });
    on(qs('[name="max_price"]', sidebar), 'change', function () {
      clearTimeout(filterTimeout);
      filterTimeout = setTimeout(applyFilters, 300);
    });

    // Sort change
    var sortEl = qs('.woocommerce-ordering select, .shop-sort select, .shop-toolbar__sort select');
    on(sortEl, 'change', function () {
      applyFilters();
    });

    // Active filter remove
    delegate(document, '.active-filter-remove', 'click', function () {
      var filterEl = this.closest('.active-filter');
      if (!filterEl) return;
      var name = filterEl.dataset.filterName;
      var value = filterEl.dataset.filterValue;
      if (name && value) {
        var cb = qs('input[name="' + name + '"][value="' + value + '"]', sidebar);
        if (cb) cb.checked = false;
      }
      filterEl.remove();
      applyFilters();
    });

    // Clear all filters
    delegate(document, '.clear-filters', 'click', function (e) {
      e.preventDefault();
      qsa('input[type="checkbox"]', sidebar).forEach(function (cb) { cb.checked = false; });
      var minP = qs('[name="min_price"]', sidebar);
      var maxP = qs('[name="max_price"]', sidebar);
      if (minP) minP.value = '';
      if (maxP) maxP.value = '';
      qsa('.active-filter').forEach(function (af) { af.remove(); });
      applyFilters();
    });

    // Mobile filter panel
    var filterToggle = qs('.filter-toggle');
    on(filterToggle, 'click', function () {
      sidebar.classList.toggle('open');
      document.body.classList.toggle('menu-open', sidebar.classList.contains('open'));
    });

    var filterClose = qs('.filter-close', sidebar);
    on(filterClose, 'click', function () {
      sidebar.classList.remove('open');
      document.body.classList.remove('menu-open');
    });
  }

  /**
   * Animate newly added elements with IntersectionObserver.
   */
  function animateNewElements(container) {
    var cards = qsa('.animate-on-scroll:not(.animated)', container);
    if ('IntersectionObserver' in window && cards.length) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('animated');
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.15 });
      cards.forEach(function (el) { observer.observe(el); });
    }
  }

  /* ==========================================================================
     3. Grid / List View Toggle
     ========================================================================== */

  function initViewToggle() {
    var viewBtns = qsa('.view-toggle-btn, .shop-toolbar__view-btn');
    var productsContainer = qs('.products-grid, ul.products');
    if (!viewBtns.length || !productsContainer) return;

    viewBtns.forEach(function (btn) {
      on(btn, 'click', function () {
        viewBtns.forEach(function (b) { b.classList.remove('active', 'is-active'); });
        btn.classList.add('active', 'is-active');

        var view = btn.dataset.view;
        if (view === 'list') {
          productsContainer.classList.add('products-list', 'list-view');
          productsContainer.classList.remove('products-grid');
        } else {
          productsContainer.classList.add('products-grid');
          productsContainer.classList.remove('products-list', 'list-view');
        }

        try { localStorage.setItem('starter_product_view', view); } catch (e) { /* noop */ }
      });
    });

    // Restore preference
    try {
      var saved = localStorage.getItem('starter_product_view');
      if (saved) {
        var btn = qs('.view-toggle-btn[data-view="' + saved + '"], .shop-toolbar__view-btn[data-view="' + saved + '"]');
        if (btn) btn.click();
      }
    } catch (e) { /* noop */ }
  }

  /* ==========================================================================
     4. Infinite Scroll / Load More
     ========================================================================== */

  function initLoadMore() {
    var loadMoreBtn = qs('.load-more-btn');
    var productsContainer = qs('.products-grid, ul.products');
    var infiniteTrigger = qs('.infinite-scroll-trigger');
    if (!productsContainer) return;

    var currentPage = 1;
    var loading = false;

    function loadNextPage() {
      if (loading) return;
      loading = true;
      currentPage++;

      if (loadMoreBtn) loadMoreBtn.classList.add('loading');

      var filters = {};
      var params = new URLSearchParams(window.location.search);
      params.forEach(function (val, key) { filters[key] = val; });
      filters.page = currentPage;

      wpAjax('starter_load_more_products', filters)
        .then(function (res) {
          if (res.success && res.data.html) {
            var temp = document.createElement('div');
            temp.innerHTML = res.data.html;
            var newCards = temp.children;
            while (newCards.length) {
              productsContainer.appendChild(newCards[0]);
            }

            if (!res.data.has_more) {
              if (loadMoreBtn) loadMoreBtn.style.display = 'none';
              if (infiniteTrigger) infiniteTrigger.style.display = 'none';
            }

            animateNewElements(productsContainer);
          } else {
            if (loadMoreBtn) loadMoreBtn.style.display = 'none';
            if (infiniteTrigger) infiniteTrigger.style.display = 'none';
          }
        })
        .catch(function () {
          currentPage--;
          if (window.StarterToast) {
            window.StarterToast.show('Error loading more products.', 'error');
          }
        })
        .finally(function () {
          loading = false;
          if (loadMoreBtn) loadMoreBtn.classList.remove('loading');
        });
    }

    on(loadMoreBtn, 'click', function (e) {
      e.preventDefault();
      loadNextPage();
    });

    // Infinite scroll via IntersectionObserver
    if (infiniteTrigger && 'IntersectionObserver' in window) {
      var scrollObserver = new IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting) {
          loadNextPage();
        }
      }, { rootMargin: '200px' });
      scrollObserver.observe(infiniteTrigger);
    }
  }

  /* ==========================================================================
     5. Quick View (Shop enhancements)
     ========================================================================== */

  function initShopQuickView() {
    // Variation swatches inside quick view
    delegate(document, '.quick-view-modal__content .variation-swatch, .quick-view-content .variation-swatch', 'click', function () {
      var row = this.closest('.variation-row');
      if (!row) return;
      qsa('.variation-swatch', row).forEach(function (s) { s.classList.remove('selected'); });
      this.classList.add('selected');

      var label = qs('.variation-label span', row);
      if (label) label.textContent = this.dataset.value || this.title || '';

      var container = this.closest('.quick-view-modal__content, .quick-view-content');
      if (!container) return;
      var allRows = qsa('.variation-row', container);
      var allSelected = allRows.every(function (r) {
        return qs('.variation-swatch.selected', r);
      });

      if (allSelected) {
        updateQuickViewVariation(container);
      }
    });
  }

  function updateQuickViewVariation(container) {
    var selected = {};
    qsa('.variation-row', container).forEach(function (row) {
      var attr = row.dataset.attribute;
      var swatch = qs('.variation-swatch.selected', row);
      if (attr && swatch) {
        selected[attr] = swatch.dataset.value;
      }
    });

    var variationsData = container.dataset.variations;
    if (!variationsData) return;

    try {
      var variations = JSON.parse(variationsData);
      var match = variations.find(function (v) {
        return Object.keys(selected).every(function (attr) {
          return v.attributes['attribute_' + attr] === selected[attr] ||
                 v.attributes['attribute_' + attr] === '';
        });
      });

      if (match) {
        var priceEl = qs('.product-price, .quick-view-modal__price', container);
        if (priceEl && match.price_html) {
          priceEl.innerHTML = match.price_html;
        }
        var imgEl = qs('.quick-view-gallery img, .quick-view-modal__image img', container);
        if (imgEl && match.image && match.image.url) {
          imgEl.src = match.image.url;
        }
        var addBtn = qs('.ajax-add-to-cart, .add_to_cart_button', container);
        if (addBtn) {
          addBtn.dataset.productId = match.variation_id;
          addBtn.disabled = !match.is_in_stock;
        }
      }
    } catch (e) {
      // Invalid JSON
    }
  }

  /* ==========================================================================
     6. Wishlist Toggle
     ========================================================================== */

  function initWishlist() {
    delegate(document, '.wishlist-btn, .product-card__wishlist, .single-product__wishlist', 'click', function (e) {
      e.preventDefault();
      var btn = this;
      var productId = btn.dataset.productId;
      if (!productId) return;

      var isActive = btn.classList.contains('active') || btn.classList.contains('is-active');
      var action = isActive ? 'starter_remove_wishlist' : 'starter_add_wishlist';

      btn.classList.toggle('active');
      btn.classList.toggle('is-active');

      wpAjax(action, { product_id: productId })
        .then(function (res) {
          if (!res.success) {
            btn.classList.toggle('active');
            btn.classList.toggle('is-active');
            if (window.StarterToast) {
              window.StarterToast.show(res.data || 'Error updating wishlist.', 'error');
            }
          } else {
            if (window.StarterToast) {
              window.StarterToast.show(
                isActive ? 'Removed from wishlist.' : 'Added to wishlist!',
                isActive ? 'info' : 'success'
              );
            }

            var countEls = qsa('.wishlist-count');
            if (res.data && res.data.count !== undefined) {
              countEls.forEach(function (el) { el.textContent = res.data.count; });
            }
          }
        })
        .catch(function () {
          btn.classList.toggle('active');
          btn.classList.toggle('is-active');
        });
    });
  }

  /* ==========================================================================
     7. Product Gallery Slider (Swipe Support)
     ========================================================================== */

  function initProductGallery() {
    var galleries = qsa('.product-gallery, .single-product__gallery');
    galleries.forEach(function (gallery) {
      var mainContainer = qs('.product-gallery-main, .single-product__gallery-main', gallery);
      var mainImg = qs('img', mainContainer);
      var thumbs = qsa('.product-gallery-thumb, .single-product__thumb', gallery);
      if (!mainImg || thumbs.length < 2) return;

      var images = thumbs.map(function (thumb) {
        var img = qs('img', thumb);
        return img ? (img.dataset.full || img.src) : '';
      });
      var currentIndex = 0;

      // Swipe support
      var startX = 0;
      var diffX = 0;

      on(mainContainer, 'touchstart', function (e) {
        startX = e.touches[0].clientX;
        diffX = 0;
      }, { passive: true });

      on(mainContainer, 'touchmove', function (e) {
        diffX = e.touches[0].clientX - startX;
      }, { passive: true });

      on(mainContainer, 'touchend', function () {
        if (Math.abs(diffX) > 50) {
          if (diffX < 0) {
            currentIndex = Math.min(currentIndex + 1, images.length - 1);
          } else {
            currentIndex = Math.max(currentIndex - 1, 0);
          }
          mainImg.src = images[currentIndex];
          thumbs.forEach(function (t, i) {
            t.classList.toggle('active', i === currentIndex);
            t.classList.toggle('is-active', i === currentIndex);
          });
        }
      });
    });
  }

  /* ==========================================================================
     8. Variation Swatches (Single Product Page)
     ========================================================================== */

  function initVariationSwatches() {
    var variationForm = qs('.variations_form, .product-variations, .single-product__variations');
    if (!variationForm) return;

    delegate(variationForm, '.variation-swatch', 'click', function () {
      var row = this.closest('.variation-row');
      if (!row) return;

      if (this.classList.contains('selected')) {
        this.classList.remove('selected');
        var label = qs('.variation-label span', row);
        if (label) label.textContent = '';
      } else {
        qsa('.variation-swatch', row).forEach(function (s) { s.classList.remove('selected'); });
        this.classList.add('selected');
        var label2 = qs('.variation-label span', row);
        if (label2) label2.textContent = this.dataset.value || this.title || '';
      }

      // Sync with native WooCommerce select
      var attrName = row.dataset.attribute;
      if (attrName) {
        var nativeSelect = qs('select[name="attribute_' + attrName + '"]', variationForm);
        if (nativeSelect) {
          nativeSelect.value = this.classList.contains('selected') ? this.dataset.value : '';
          nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }

      updateVariationState(variationForm);
    });
  }

  function updateVariationState(form) {
    var variationsData = form.dataset.productVariations || form.dataset.variations;
    if (!variationsData) return;

    var selected = {};
    qsa('.variation-row', form).forEach(function (row) {
      var attr = row.dataset.attribute;
      var swatch = qs('.variation-swatch.selected', row);
      if (attr) {
        selected[attr] = swatch ? swatch.dataset.value : '';
      }
    });

    try {
      var variations = JSON.parse(variationsData);

      // Update available swatches
      qsa('.variation-row', form).forEach(function (row) {
        var attr = row.dataset.attribute;
        qsa('.variation-swatch', row).forEach(function (swatch) {
          var testSelected = {};
          Object.keys(selected).forEach(function (k) { testSelected[k] = selected[k]; });
          testSelected[attr] = swatch.dataset.value;

          var isAvailable = variations.some(function (v) {
            return Object.keys(testSelected).every(function (a) {
              if (!testSelected[a]) return true;
              return v.attributes['attribute_' + a] === testSelected[a] ||
                     v.attributes['attribute_' + a] === '';
            }) && v.is_in_stock;
          });

          swatch.classList.toggle('disabled', !isAvailable);
        });
      });

      // Find matching variation
      var allSelected = Object.values(selected).every(function (v) { return v; });
      if (allSelected) {
        var match = variations.find(function (v) {
          return Object.keys(selected).every(function (attr) {
            return v.attributes['attribute_' + attr] === selected[attr] ||
                   v.attributes['attribute_' + attr] === '';
          });
        });

        if (match) {
          // Update price
          var productEl = form.closest('.product-info, .product, .single-product__summary');
          var priceEl = productEl ? qs('.product-price, .single-product__price', productEl) : null;
          if (priceEl && match.price_html) {
            priceEl.innerHTML = match.price_html;
          }

          // Update image
          if (match.image && match.image.full_src) {
            var mainImg = qs('.product-gallery-main img, .single-product__image');
            if (mainImg) mainImg.src = match.image.full_src;
          }

          // Update add to cart button
          var addBtn = qs('.single_add_to_cart_button, .product-add-to-cart .btn', productEl);
          if (addBtn) {
            addBtn.disabled = !match.is_in_stock;
            addBtn.textContent = match.is_in_stock ? 'Add to Cart' : 'Out of Stock';
          }

          // Update stock status
          var stockEl = productEl ? qs('.in-stock, .out-of-stock, .single-product__stock', productEl) : null;
          if (stockEl) {
            stockEl.className = match.is_in_stock
              ? 'single-product__stock in-stock'
              : 'single-product__stock out-of-stock';
            stockEl.textContent = match.is_in_stock ? 'In Stock' : 'Out of Stock';
          }

          form.dispatchEvent(new CustomEvent('found_variation', { detail: match }));
        }
      }
    } catch (e) {
      // Invalid JSON
    }
  }

  /* ==========================================================================
     9. Price Range Slider
     ========================================================================== */

  function initPriceRangeSlider() {
    var sliders = qsa('.price-range');
    sliders.forEach(function (container) {
      var track = qs('.price-range-slider', container);
      var fill = qs('.price-range-fill', container);
      var handles = qsa('.price-range-handle', container);
      var minInput = qs('[name="min_price"]', container);
      var maxInput = qs('[name="max_price"]', container);
      var minLabel = qs('.price-min-label', container);
      var maxLabel = qs('.price-max-label', container);

      if (!track || handles.length < 2 || !minInput || !maxInput) return;

      var min = parseInt(container.dataset.min, 10) || 0;
      var max = parseInt(container.dataset.max, 10) || 1000;
      var currentMin = parseInt(minInput.value, 10) || min;
      var currentMax = parseInt(maxInput.value, 10) || max;
      var activeHandle = null;

      function valueToPercent(val) {
        return ((val - min) / (max - min)) * 100;
      }

      function percentToValue(pct) {
        return Math.round(min + (pct / 100) * (max - min));
      }

      function updateUI() {
        var minPct = valueToPercent(currentMin);
        var maxPct = valueToPercent(currentMax);
        handles[0].style.left = minPct + '%';
        handles[1].style.left = maxPct + '%';
        fill.style.left = minPct + '%';
        fill.style.width = (maxPct - minPct) + '%';
        minInput.value = currentMin;
        maxInput.value = currentMax;
        if (minLabel) minLabel.textContent = '$' + currentMin;
        if (maxLabel) maxLabel.textContent = '$' + currentMax;
      }

      function onMove(clientX) {
        if (!activeHandle) return;
        var rect = track.getBoundingClientRect();
        var pct = Math.max(0, Math.min(100, ((clientX - rect.left) / rect.width) * 100));
        var val = percentToValue(pct);

        if (activeHandle === handles[0]) {
          currentMin = Math.min(val, currentMax - 1);
        } else {
          currentMax = Math.max(val, currentMin + 1);
        }
        updateUI();
      }

      handles.forEach(function (handle) {
        on(handle, 'mousedown', function (e) {
          e.preventDefault();
          activeHandle = handle;
          document.body.style.userSelect = 'none';
        });

        on(handle, 'touchstart', function () {
          activeHandle = handle;
        }, { passive: true });
      });

      on(document, 'mousemove', function (e) { onMove(e.clientX); });
      on(document, 'touchmove', function (e) {
        if (activeHandle) onMove(e.touches[0].clientX);
      }, { passive: true });

      on(document, 'mouseup', function () {
        if (activeHandle) {
          activeHandle = null;
          document.body.style.userSelect = '';
          minInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });
      on(document, 'touchend', function () {
        if (activeHandle) {
          activeHandle = null;
          minInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
      });

      updateUI();
    });
  }

  /* ==========================================================================
     10. Cart Page Enhancements
     ========================================================================== */

  function initCartPage() {
    // AJAX cart quantity update
    delegate(document, '.cart-item .quantity-input, .cart-item input[type="number"]', 'change', function () {
      var row = this.closest('.cart-item, tr');
      if (!row) return;
      var cartItemKey = row.dataset.cartItemKey;
      var qty = parseInt(this.value, 10) || 0;
      if (!cartItemKey) return;

      row.style.opacity = '0.5';

      wpAjax('starter_update_cart_item', {
        cart_item_key: cartItemKey,
        quantity: qty
      })
        .then(function (res) {
          if (res.success) {
            var subtotalEl = qs('.cart-item__subtotal, .cart-item-subtotal', row);
            if (subtotalEl && res.data.line_total) {
              subtotalEl.textContent = res.data.line_total;
            }

            var totalEl = qs('.cart-totals__row--total .amount, .cart-totals-row.total .amount');
            if (totalEl && res.data.cart_total) {
              totalEl.textContent = res.data.cart_total;
            }

            qsa('.cart-count, .header-cart-count').forEach(function (el) {
              el.textContent = res.data.cart_count || '';
            });

            // Remove row if qty is 0
            if (qty === 0 && row.parentNode) {
              row.style.maxHeight = row.offsetHeight + 'px';
              row.style.overflow = 'hidden';
              row.style.transition = 'all 0.3s ease';
              requestAnimationFrame(function () {
                row.style.maxHeight = '0';
                row.style.opacity = '0';
                row.style.padding = '0';
              });
              setTimeout(function () {
                if (row.parentNode) row.parentNode.removeChild(row);
              }, 350);
            }
          }
        })
        .finally(function () {
          row.style.opacity = '';
        });
    });

    // Remove cart item
    delegate(document, '.cart-item__remove, .cart-item-remove', 'click', function (e) {
      e.preventDefault();
      var row = this.closest('.cart-item, tr, .cart-mobile-card');
      if (!row) return;
      var cartItemKey = row.dataset.cartItemKey;
      if (!cartItemKey) return;

      row.style.opacity = '0.5';

      wpAjax('starter_remove_cart_item', { cart_item_key: cartItemKey })
        .then(function (res) {
          if (res.success) {
            row.style.transition = 'all 0.3s ease';
            row.style.maxHeight = row.offsetHeight + 'px';
            row.style.overflow = 'hidden';
            requestAnimationFrame(function () {
              row.style.maxHeight = '0';
              row.style.opacity = '0';
            });
            setTimeout(function () {
              if (row.parentNode) row.parentNode.removeChild(row);
            }, 350);

            var totalEl = qs('.cart-totals__row--total .amount, .cart-totals-row.total .amount');
            if (totalEl && res.data.cart_total) {
              totalEl.textContent = res.data.cart_total;
            }
            qsa('.cart-count, .header-cart-count').forEach(function (el) {
              el.textContent = res.data.cart_count || '';
            });

            if (window.StarterToast) {
              window.StarterToast.show('Item removed from cart.', 'info');
            }
          }
        });
    });

    // Coupon apply
    var couponForm = qs('.coupon-form');
    on(couponForm, 'submit', function (e) {
      e.preventDefault();
      var input = qs('input, .coupon-form__input', couponForm);
      if (!input || !input.value.trim()) return;

      wpAjax('starter_apply_coupon', { coupon_code: input.value.trim() })
        .then(function (res) {
          if (res.success) {
            if (window.StarterToast) {
              window.StarterToast.show('Coupon applied!', 'success');
            }
            if (res.data.totals_html) {
              var totalsEl = qs('.cart-totals');
              if (totalsEl) totalsEl.innerHTML = res.data.totals_html;
            }
          } else {
            if (window.StarterToast) {
              window.StarterToast.show(res.data || 'Invalid coupon code.', 'error');
            }
          }
        });
    });
  }

  /* ==========================================================================
     Init on DOM Ready
     ========================================================================== */

  function init() {
    initAjaxAddToCart();
    initProductFilters();
    initViewToggle();
    initLoadMore();
    initShopQuickView();
    initWishlist();
    initProductGallery();
    initVariationSwatches();
    initPriceRangeSlider();
    initCartPage();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();
