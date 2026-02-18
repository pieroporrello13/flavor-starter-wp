/**
 * STARTER STARTER - Main Theme JavaScript
 * Vanilla JS, no jQuery dependency
 *
 * @package Starter_Starter
 */

(function () {
  'use strict';

  /* ==========================================================================
     Utility Helpers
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

  function throttle(fn, ms) {
    var last = 0;
    return function () {
      var now = Date.now();
      if (now - last >= (ms || 100)) {
        last = now;
        fn.apply(this, arguments);
      }
    };
  }

  /* ==========================================================================
     1. Sticky Header
     ========================================================================== */

  function initStickyHeader() {
    var header = qs('.site-header');
    if (!header) return;

    var scrollThreshold = 50;

    function handleScroll() {
      if (window.scrollY > scrollThreshold) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    }

    window.addEventListener('scroll', throttle(handleScroll, 50), { passive: true });
    handleScroll();
  }

  /* ==========================================================================
     2. Mobile Menu
     ========================================================================== */

  function initMobileMenu() {
    var toggle = qs('.menu-toggle');
    var menu = qs('.mobile-menu, .mobile-navigation');
    if (!toggle || !menu) return;

    on(toggle, 'click', function () {
      var isOpen = menu.classList.toggle('open') || menu.classList.toggle('active');
      toggle.classList.toggle('active');
      document.body.classList.toggle('menu-open', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
      toggle.setAttribute('aria-expanded', isOpen);
    });

    // Close on link click
    qsa('a', menu).forEach(function (link) {
      on(link, 'click', function () {
        menu.classList.remove('open', 'active');
        toggle.classList.remove('active');
        document.body.classList.remove('menu-open');
        document.body.style.overflow = '';
        toggle.setAttribute('aria-expanded', 'false');
      });
    });

    // Sub-menu toggles for mobile
    qsa('.menu-item-has-children > a', menu).forEach(function (link) {
      on(link, 'click', function (e) {
        var subMenu = this.nextElementSibling;
        if (subMenu && (subMenu.classList.contains('sub-menu') || subMenu.classList.contains('mega-menu'))) {
          e.preventDefault();
          this.parentElement.classList.toggle('open');
        }
      });
    });
  }

  /* ==========================================================================
     3. Search Overlay
     ========================================================================== */

  function initSearchOverlay() {
    var overlay = qs('.search-overlay');
    var searchToggle = qs('.search-toggle');
    var headerSearch = document.getElementById('header-search');

    // Full overlay search
    if (overlay) {
      var searchInput = qs('.search-field', overlay);
      var openBtns = qsa('[data-toggle="search"]');
      var closeBtn = qs('.search-close', overlay);

      function openSearch() {
        overlay.classList.add('open');
        document.body.classList.add('search-open');
        if (searchInput) {
          setTimeout(function () { searchInput.focus(); }, 300);
        }
      }

      function closeSearch() {
        overlay.classList.remove('open');
        document.body.classList.remove('search-open');
      }

      openBtns.forEach(function (btn) { on(btn, 'click', openSearch); });
      on(closeBtn, 'click', closeSearch);

      on(overlay, 'click', function (e) {
        if (e.target === overlay) closeSearch();
      });

      on(document, 'keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains('open')) {
          closeSearch();
        }
      });
    }

    // Inline search toggle
    if (searchToggle && headerSearch) {
      on(searchToggle, 'click', function () {
        headerSearch.classList.toggle('active');
        if (headerSearch.classList.contains('active')) {
          var input = qs('input[type="search"]', headerSearch);
          if (input) input.focus();
        }
      });

      on(document, 'click', function (e) {
        if (!headerSearch.contains(e.target) && !searchToggle.contains(e.target)) {
          headerSearch.classList.remove('active');
        }
      });

      on(document, 'keydown', function (e) {
        if (e.key === 'Escape') {
          headerSearch.classList.remove('active');
        }
      });
    }
  }

  /* ==========================================================================
     4. Smooth Scroll
     ========================================================================== */

  function initSmoothScroll() {
    delegate(document, 'a[href^="#"]:not([href="#"])', 'click', function (e) {
      var hash = this.getAttribute('href');
      var target = qs(hash);
      if (target) {
        e.preventDefault();
        var header = qs('.site-header');
        var headerHeight = header ? header.offsetHeight : 0;
        var top = target.getBoundingClientRect().top + window.scrollY - headerHeight - 20;
        window.scrollTo({ top: top, behavior: 'smooth' });
        history.pushState(null, null, hash);
      }
    });
  }

  /* ==========================================================================
     5. Back to Top
     ========================================================================== */

  function initBackToTop() {
    var btn = qs('.back-to-top') || document.getElementById('back-to-top');
    if (!btn) return;

    function toggle() {
      btn.classList.toggle('visible', window.scrollY > 400);
    }

    window.addEventListener('scroll', throttle(toggle, 100), { passive: true });
    toggle();

    on(btn, 'click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ==========================================================================
     6. Lazy Loading Images
     ========================================================================== */

  function initLazyLoad() {
    var images = qsa('img[data-src]');
    if (!images.length) return;

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            var img = entry.target;
            if (img.dataset.src) {
              img.src = img.dataset.src;
              if (img.dataset.srcset) img.srcset = img.dataset.srcset;
              img.removeAttribute('data-src');
              img.removeAttribute('data-srcset');
            }
            img.classList.add('loaded');
            observer.unobserve(img);
          }
        });
      }, { rootMargin: '100px 0px' });

      images.forEach(function (img) { observer.observe(img); });
    } else {
      images.forEach(function (img) {
        if (img.dataset.src) {
          img.src = img.dataset.src;
          if (img.dataset.srcset) img.srcset = img.dataset.srcset;
        }
      });
    }
  }

  /* ==========================================================================
     7. Scroll Animations
     ========================================================================== */

  function initScrollAnimations() {
    var elements = qsa('.animate-on-scroll, .stagger-children');
    if (!elements.length) return;

    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('animated');
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

      elements.forEach(function (el) { observer.observe(el); });
    } else {
      elements.forEach(function (el) { el.classList.add('animated'); });
    }
  }

  /* ==========================================================================
     8. Product Image Zoom on Hover
     ========================================================================== */

  function initImageZoom() {
    var containers = qsa('.product-gallery-main, .single-product__gallery-main');
    containers.forEach(function (container) {
      var img = qs('img', container);
      if (!img) return;

      on(container, 'mousemove', function (e) {
        var rect = container.getBoundingClientRect();
        var x = ((e.clientX - rect.left) / rect.width) * 100;
        var y = ((e.clientY - rect.top) / rect.height) * 100;
        img.style.transformOrigin = x + '% ' + y + '%';
        img.style.transform = 'scale(1.8)';
      });

      on(container, 'mouseleave', function () {
        img.style.transform = 'scale(1)';
      });
    });
  }

  /* ==========================================================================
     9. Newsletter Form
     ========================================================================== */

  function initNewsletterForm() {
    var forms = qsa('.newsletter-form');
    forms.forEach(function (form) {
      on(form, 'submit', function (e) {
        e.preventDefault();
        var emailInput = qs('input[type="email"]', form);
        var messageEl = form.nextElementSibling;
        if (!emailInput) return;

        var email = emailInput.value.trim();
        if (!email) return;

        var btn = qs('.btn, button[type="submit"]', form);
        if (btn) btn.disabled = true;

        if (typeof starterData !== 'undefined' && starterData.ajaxUrl) {
          var fd = new FormData();
          fd.append('action', 'starter_newsletter_subscribe');
          fd.append('email', email);
          fd.append('nonce', starterData.nonce || '');

          fetch(starterData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (data) {
              if (messageEl) {
                messageEl.textContent = data.success
                  ? 'Thank you for subscribing!'
                  : (data.data || 'Something went wrong.');
                messageEl.className = 'newsletter-message ' + (data.success ? 'success' : 'error');
              }
              if (data.success) emailInput.value = '';
            })
            .catch(function () {
              if (messageEl) {
                messageEl.textContent = 'Network error. Please try again.';
                messageEl.className = 'newsletter-message error';
              }
            })
            .finally(function () {
              if (btn) btn.disabled = false;
            });
        } else {
          if (messageEl) {
            messageEl.textContent = 'Thank you for subscribing!';
            messageEl.className = 'newsletter-message success';
          }
          emailInput.value = '';
          if (btn) btn.disabled = false;
        }
      });
    });
  }

  /* ==========================================================================
     10. Quantity Buttons
     ========================================================================== */

  function initQuantityButtons() {
    delegate(document, '.quantity-btn, .quantity-control__btn', 'click', function () {
      var wrapper = this.closest('.quantity-selector, .quantity-control, .quantity');
      if (!wrapper) return;
      var input = qs('.quantity-input, input[type="number"]', wrapper);
      if (!input) return;

      var current = parseInt(input.value, 10) || 1;
      var min = parseInt(input.min, 10) || 1;
      var max = parseInt(input.max, 10) || 9999;
      var step = parseInt(input.step, 10) || 1;

      if (this.classList.contains('quantity-minus') ||
          this.dataset.action === 'minus' ||
          this.textContent.trim() === '-' ||
          this.textContent.trim() === '\u2212') {
        input.value = Math.max(min, current - step);
      } else {
        input.value = Math.min(max, current + step);
      }

      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  /* ==========================================================================
     11. Mini Cart
     ========================================================================== */

  function initMiniCart() {
    var cartBtn = qs('[data-toggle="mini-cart"], .header-cart__link');
    var miniCart = qs('.mini-cart, .header-cart__dropdown');
    if (!cartBtn || !miniCart) return;

    on(cartBtn, 'click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      miniCart.classList.toggle('open');
    });

    on(document, 'click', function (e) {
      if (!miniCart.contains(e.target) && !cartBtn.contains(e.target)) {
        miniCart.classList.remove('open');
      }
    });

    on(document, 'keydown', function (e) {
      if (e.key === 'Escape') miniCart.classList.remove('open');
    });
  }

  /* ==========================================================================
     12. Quick View Modal
     ========================================================================== */

  function initQuickView() {
    var backdrop = qs('.modal-backdrop, .quick-view-overlay');
    var modal = qs('.modal, .quick-view-modal');
    if (!backdrop || !modal) return;

    function openModal() {
      backdrop.classList.add('open', 'is-active');
      modal.classList.add('open', 'is-active');
      document.body.classList.add('modal-open');
    }

    function closeModal() {
      backdrop.classList.remove('open', 'is-active');
      modal.classList.remove('open', 'is-active');
      document.body.classList.remove('modal-open');
    }

    delegate(document, '[data-quick-view]', 'click', function (e) {
      e.preventDefault();
      var productId = this.dataset.quickView;
      var modalBody = qs('.modal-body, .quick-view-modal__content', modal);

      if (typeof starterData !== 'undefined' && starterData.ajaxUrl && productId) {
        if (modalBody) {
          modalBody.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;padding:3rem;"><div class="loading-spinner"></div></div>';
        }
        openModal();

        var fd = new FormData();
        fd.append('action', 'starter_quick_view');
        fd.append('product_id', productId);
        fd.append('nonce', starterData.nonce || '');

        fetch(starterData.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (res) { return res.text(); })
          .then(function (html) {
            if (modalBody) modalBody.innerHTML = html;
            initImageZoom();
            initQuantityButtons();
          })
          .catch(function () {
            if (modalBody) {
              modalBody.innerHTML = '<p style="padding:2rem;text-align:center;">Failed to load product details.</p>';
            }
          });
      } else {
        openModal();
      }
    });

    on(backdrop, 'click', closeModal);
    delegate(modal, '.modal-close, .quick-view-modal__close', 'click', function (e) {
      e.preventDefault();
      closeModal();
    });
    on(document, 'keydown', function (e) {
      if (e.key === 'Escape') closeModal();
    });
  }

  /* ==========================================================================
     13. Image Lightbox
     ========================================================================== */

  function initLightbox() {
    var lightbox = qs('.lightbox');
    if (!lightbox) {
      lightbox = document.createElement('div');
      lightbox.className = 'lightbox';
      lightbox.innerHTML =
        '<button class="lightbox-close" aria-label="Close">&times;</button>' +
        '<button class="lightbox-nav lightbox-prev" aria-label="Previous">&lsaquo;</button>' +
        '<img src="" alt="">' +
        '<button class="lightbox-nav lightbox-next" aria-label="Next">&rsaquo;</button>';
      document.body.appendChild(lightbox);
    }

    var lightboxImg = qs('img', lightbox);
    var gallery = [];
    var currentIndex = 0;

    function openLightbox(src, images, index) {
      gallery = images || [src];
      currentIndex = index || 0;
      lightboxImg.src = gallery[currentIndex];
      lightbox.classList.add('open');
      document.body.classList.add('modal-open');
    }

    function closeLightbox() {
      lightbox.classList.remove('open');
      document.body.classList.remove('modal-open');
    }

    function navigate(dir) {
      currentIndex = (currentIndex + dir + gallery.length) % gallery.length;
      lightboxImg.src = gallery[currentIndex];
    }

    delegate(document, '[data-lightbox]', 'click', function (e) {
      e.preventDefault();
      var src = this.href || this.dataset.lightbox;
      var groupName = this.dataset.lightboxGroup;
      var images = [src];
      var index = 0;

      if (groupName) {
        var groupEls = qsa('[data-lightbox-group="' + groupName + '"]');
        images = groupEls.map(function (el) { return el.href || el.dataset.lightbox; });
        index = groupEls.indexOf(this);
      }

      openLightbox(src, images, index);
    });

    on(qs('.lightbox-close', lightbox), 'click', closeLightbox);
    on(qs('.lightbox-prev', lightbox), 'click', function () { navigate(-1); });
    on(qs('.lightbox-next', lightbox), 'click', function () { navigate(1); });
    on(lightbox, 'click', function (e) {
      if (e.target === lightbox) closeLightbox();
    });
    on(document, 'keydown', function (e) {
      if (!lightbox.classList.contains('open')) return;
      if (e.key === 'Escape') closeLightbox();
      if (e.key === 'ArrowLeft') navigate(-1);
      if (e.key === 'ArrowRight') navigate(1);
    });
  }

  /* ==========================================================================
     14. Mega Menu
     ========================================================================== */

  function initMegaMenu() {
    var items = qsa('.main-nav .menu-item-has-children');
    items.forEach(function (item) {
      var timeout;
      on(item, 'mouseenter', function () {
        clearTimeout(timeout);
        items.forEach(function (other) {
          if (other !== item) other.classList.remove('active');
        });
        item.classList.add('active');
      });
      on(item, 'mouseleave', function () {
        timeout = setTimeout(function () {
          item.classList.remove('active');
        }, 200);
      });
    });
  }

  /* ==========================================================================
     15. Tabs
     ========================================================================== */

  function initTabs() {
    var tabContainers = qsa('[data-tabs]');
    tabContainers.forEach(function (container) {
      var btns = qsa('.tab-btn', container);
      var panels = qsa('.tab-panel', container);

      btns.forEach(function (btn, i) {
        on(btn, 'click', function () {
          btns.forEach(function (b) { b.classList.remove('active'); });
          panels.forEach(function (p) { p.classList.remove('active'); });
          btn.classList.add('active');
          if (panels[i]) panels[i].classList.add('active');
        });
      });
    });

    // WooCommerce tabs support
    delegate(document, '.wc-tabs li a', 'click', function (e) {
      e.preventDefault();
      var tab = this.parentElement;
      var tabContainer = tab.closest('.woocommerce-tabs');
      if (!tabContainer) return;

      qsa('.wc-tabs li', tabContainer).forEach(function (t) { t.classList.remove('active'); });
      qsa('.woocommerce-Tabs-panel', tabContainer).forEach(function (p) {
        p.style.display = 'none';
      });

      tab.classList.add('active');
      var target = this.getAttribute('href');
      var panel = qs(target, tabContainer);
      if (panel) panel.style.display = 'block';
    });

    // data-tab-target support
    delegate(document, '[data-tab-target]', 'click', function () {
      var target = this.dataset.tabTarget;
      var container = this.closest('[data-tabs]') || document;
      qsa('.tab-btn', container).forEach(function (b) { b.classList.remove('active'); });
      qsa('.tab-panel', container).forEach(function (p) { p.classList.remove('active'); });
      this.classList.add('active');
      var panel = qs('#' + target, container);
      if (panel) panel.classList.add('active');
    });
  }

  /* ==========================================================================
     16. Accordion
     ========================================================================== */

  function initAccordion() {
    delegate(document, '.accordion-header', 'click', function () {
      var item = this.closest('.accordion-item');
      if (!item) return;

      var accordion = item.parentElement;
      var isOpen = item.classList.contains('open');

      // Close siblings (single-open mode by default)
      if (accordion && !accordion.dataset.multiOpen) {
        qsa('.accordion-item', accordion).forEach(function (sibling) {
          if (sibling !== item) {
            sibling.classList.remove('open');
            var body = qs('.accordion-body', sibling);
            if (body) body.style.maxHeight = null;
          }
        });
      }

      item.classList.toggle('open');
      var body = qs('.accordion-body', item);
      if (body) {
        if (!isOpen) {
          body.style.maxHeight = body.scrollHeight + 'px';
        } else {
          body.style.maxHeight = null;
        }
      }
    });
  }

  /* ==========================================================================
     17. Toast Notifications
     ========================================================================== */

  var toastContainer;

  window.StarterToast = {
    show: function (message, type, duration) {
      type = type || 'info';
      duration = duration || 4000;

      if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
      }

      var toast = document.createElement('div');
      toast.className = 'toast toast--' + type;
      toast.innerHTML =
        '<span>' + message + '</span>' +
        '<button class="toast-close" aria-label="Close">&times;</button>';

      toastContainer.appendChild(toast);

      var closeBtn = qs('.toast-close', toast);
      on(closeBtn, 'click', function () { removeToast(toast); });

      var autoRemove = setTimeout(function () { removeToast(toast); }, duration);

      on(toast, 'mouseenter', function () { clearTimeout(autoRemove); });
      on(toast, 'mouseleave', function () {
        autoRemove = setTimeout(function () { removeToast(toast); }, 2000);
      });
    }
  };

  function removeToast(toast) {
    toast.classList.add('toast-out');
    setTimeout(function () {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 300);
  }

  /* ==========================================================================
     18. Countdown Timer
     ========================================================================== */

  function initCountdowns() {
    var countdowns = qsa('[data-countdown]');
    countdowns.forEach(function (el) {
      var targetDate = new Date(el.dataset.countdown).getTime();
      if (isNaN(targetDate)) return;

      var daysEl = qs('[data-days]', el);
      var hoursEl = qs('[data-hours]', el);
      var minutesEl = qs('[data-minutes]', el);
      var secondsEl = qs('[data-seconds]', el);

      function update() {
        var now = Date.now();
        var diff = Math.max(0, targetDate - now);

        var days = Math.floor(diff / 86400000);
        var hours = Math.floor((diff % 86400000) / 3600000);
        var minutes = Math.floor((diff % 3600000) / 60000);
        var seconds = Math.floor((diff % 60000) / 1000);

        if (daysEl) daysEl.textContent = String(days).padStart(2, '0');
        if (hoursEl) hoursEl.textContent = String(hours).padStart(2, '0');
        if (minutesEl) minutesEl.textContent = String(minutes).padStart(2, '0');
        if (secondsEl) secondsEl.textContent = String(seconds).padStart(2, '0');

        if (diff <= 0) {
          clearInterval(interval);
          el.classList.add('countdown-expired');
        }
      }

      update();
      var interval = setInterval(update, 1000);
    });
  }

  /* ==========================================================================
     19. Product Gallery Thumbnails
     ========================================================================== */

  function initGalleryThumbs() {
    var galleries = qsa('.product-gallery, .single-product__gallery');
    galleries.forEach(function (gallery) {
      var mainImg = qs('.product-gallery-main img, .single-product__gallery-main img, .single-product__image', gallery);
      var thumbs = qsa('.product-gallery-thumb, .single-product__thumb', gallery);
      if (!mainImg || !thumbs.length) return;

      thumbs.forEach(function (thumb, i) {
        if (i === 0) thumb.classList.add('active', 'is-active');

        on(thumb, 'click', function () {
          var img = qs('img', thumb);
          if (!img) return;
          var fullSrc = img.dataset.full || img.src;
          mainImg.src = fullSrc;
          thumbs.forEach(function (t) { t.classList.remove('active', 'is-active'); });
          thumb.classList.add('active', 'is-active');
        });
      });
    });
  }

  /* ==========================================================================
     Init Everything on DOMContentLoaded
     ========================================================================== */

  function init() {
    initStickyHeader();
    initMobileMenu();
    initSearchOverlay();
    initSmoothScroll();
    initBackToTop();
    initLazyLoad();
    initScrollAnimations();
    initImageZoom();
    initNewsletterForm();
    initQuantityButtons();
    initMiniCart();
    initQuickView();
    initLightbox();
    initMegaMenu();
    initTabs();
    initAccordion();
    initCountdowns();
    initGalleryThumbs();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})();
