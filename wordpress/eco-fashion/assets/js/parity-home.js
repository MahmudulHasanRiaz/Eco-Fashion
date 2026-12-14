/* Eco Fashion — parity-home: reveal, hero slideshow, carousels,
   wishlist aria state, PDP gallery + sticky CTA.
   Runs after main.js (enqueue dep) and deliberately does NOT re-bind
   what main.js owns: pebble quick-add, wishlist storage, reviews
   autoplay, variation-pill/qty-stepper creation. */
(function () {
  'use strict';
  if (window.__ecoParityHome) return; window.__ecoParityHome = 1;
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  document.documentElement.classList.add('eco-js');
  /* v1.8.1: do NOT clear window.__ecoRevealFallback. It is the last
     line of defence if this init stalls; it only reveals in-view
     sections at 1.2s, so keeping it costs nothing. */
  function scrollBehavior() { return reduced.matches ? 'auto' : 'smooth'; }

  /* ---------- Reveal on scroll (fail-safe, v1.8.1) ----------
     Only below-fold sections stay hidden. In-view = is-in immediately.
     IO threshold 0 + rootMargin +12% (pre-reveal), scroll/resize sweep,
     600ms/1.5s in-view sweeps, CSS opacity failsafe at 1.6s, and the
     inline 1.2s fallback (never cleared) all back each other up.
     Any error here removes .eco-js so nothing can stay blank. */
  var revealEls = document.querySelectorAll('.eco-reveal');
  try {
    if (revealEls.length) {
      var revealInView = function (el) {
        var r = el.getBoundingClientRect();
        return r.bottom > 0 && r.top < window.innerHeight * 1.12;
      };
      var revealSweep = function () {
        revealEls.forEach(function (el) {
          if (!el.classList.contains('is-in') && revealInView(el)) {
            el.classList.add('is-in');
          }
        });
      };
      if (reduced.matches || !('IntersectionObserver' in window)) {
        revealEls.forEach(function (el) { el.classList.add('is-in'); });
      } else {
        revealSweep(); /* in-view now, before IO even fires */
        var revealIO = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-in');
              revealIO.unobserve(entry.target);
            }
          });
        }, { threshold: 0, rootMargin: '0px 0px 12% 0px' });
        revealEls.forEach(function (el) {
          if (!el.classList.contains('is-in')) revealIO.observe(el);
        });
        var revealTick = false;
        var revealOnScroll = function () {
          if (revealTick) return;
          revealTick = true;
          requestAnimationFrame(function () {
            revealTick = false;
            revealSweep();
            if (!document.querySelector('.eco-reveal:not(.is-in)')) {
              window.removeEventListener('scroll', revealOnScroll);
              window.removeEventListener('resize', revealOnScroll);
            }
          });
        };
        window.addEventListener('scroll', revealOnScroll, { passive: true });
        window.addEventListener('resize', revealOnScroll, { passive: true });
        setTimeout(revealSweep, 600);
        setTimeout(revealSweep, 1500);
      }
    }
  } catch (revealErr) {
    document.documentElement.classList.remove('eco-js');
    revealEls.forEach(function (el) { el.classList.add('is-in'); });
  }

  /* ---------- Hero slideshow (scroll-snap track, like Next) ---------- */
  document.querySelectorAll('[data-eco-hero-slides]').forEach(function (hero) {
    var track = hero.querySelector('[data-eco-hero-track]');
    var slides = hero.querySelectorAll('.eco-hero__slide');
    var dots = hero.querySelectorAll('[data-eco-hero-dot]');
    var pauseBtn = hero.querySelector('[data-eco-hero-pause]');
    if (!track || slides.length < 2) {
      if (slides[0]) slides[0].classList.add('is-active');
      return;
    }
    var index = 0, timer = null, userPaused = reduced.matches, transientPaused = false;
    function isPaused() { return userPaused || transientPaused || document.hidden; }
    function paint() {
      slides.forEach(function (slide, i) {
        var on = i === index;
        slide.classList.toggle('is-active', on);
        if ('inert' in slide) slide.inert = !on;
        if (on) slide.removeAttribute('aria-hidden');
        else slide.setAttribute('aria-hidden', 'true');
      });
      dots.forEach(function (dot, i) {
        dot.classList.toggle('is-on', i === index);
        if (i === index) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
      hero.classList.toggle('is-playing', !isPaused());
      hero.classList.toggle('is-paused', isPaused());
      if (pauseBtn) {
        pauseBtn.innerHTML = userPaused ? '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"/></svg>' : '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="14" y="3" width="5" height="18" rx="1"/><rect x="5" y="3" width="5" height="18" rx="1"/></svg>';
        pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
        var label = userPaused
          ? pauseBtn.getAttribute('data-label-play')
          : pauseBtn.getAttribute('data-label-pause');
        if (label) pauseBtn.setAttribute('aria-label', label);
      }
    }
    function goTo(i) {
      index = ((i % slides.length) + slides.length) % slides.length;
      track.scrollTo({ left: index * track.clientWidth, behavior: scrollBehavior() });
      paint();
      restart();
    }
    function restart() {
      if (timer) clearInterval(timer);
      timer = setInterval(function () {
        if (!isPaused()) goTo(index + 1);
      }, 6000);
    }
    var scrollRaf = null;
    track.addEventListener('scroll', function () {
      if (scrollRaf) return;
      scrollRaf = requestAnimationFrame(function () {
        scrollRaf = null;
        var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
        if (i !== index && i >= 0 && i < slides.length) { index = i; paint(); }
      });
    }, { passive: true });
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        goTo(parseInt(dot.getAttribute('data-eco-hero-dot'), 10) || 0);
      });
    });
    if (pauseBtn) {
      pauseBtn.addEventListener('click', function () {
        userPaused = !userPaused;
        paint();
        restart();
      });
    }
    ['mouseenter', 'focusin', 'pointerdown'].forEach(function (ev) {
      hero.addEventListener(ev, function () { transientPaused = true; paint(); });
    });
    ['mouseleave', 'focusout', 'pointerup', 'pointercancel'].forEach(function (ev) {
      hero.addEventListener(ev, function () { transientPaused = false; paint(); });
    });
    document.addEventListener('visibilitychange', paint);
    hero.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') goTo(index + 1);
      if (e.key === 'ArrowLeft') goTo(index - 1);
    });
    paint();
    restart();
  });

  /* ---------- Generic carousels: arrows, overflow state, page dots ---------- */
  document.querySelectorAll('[data-eco-carousel]').forEach(function (track) {
    var wrap = track.closest('.eco-carousel-wrap') || track.parentElement;
    var buttons = document.querySelectorAll(
      '[data-eco-carousel-btn][data-eco-carousel-target="' + track.id + '"]');
    var dotsBox = document.querySelector(
      '[data-eco-carousel-dots="' + track.id + '"]');
    function maxScroll() { return track.scrollWidth - track.clientWidth; }
    function pageCount() {
      if (track.clientWidth === 0 || maxScroll() <= 4) return 1;
      return Math.round(maxScroll() / track.clientWidth) + 1;
    }
    function currentPage() {
      if (track.clientWidth === 0) return 0;
      return Math.min(pageCount() - 1, Math.round(track.scrollLeft / track.clientWidth));
    }
    function paint() {
      var overflows = maxScroll() > 4;
      if (wrap) wrap.classList.toggle('is-scrollable', overflows);
      buttons.forEach(function (btn) {
        var dir = parseInt(btn.getAttribute('data-eco-carousel-btn'), 10) || 1;
        btn.disabled = !overflows ||
          (dir < 0 ? track.scrollLeft <= 4 : track.scrollLeft >= maxScroll() - 4);
      });
      if (dotsBox) {
        var pages = pageCount(), page = currentPage();
        if (dotsBox.children.length !== pages) {
          dotsBox.innerHTML = '';
          for (var i = 0; i < pages; i++) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', 'Page ' + (i + 1));
            dot.innerHTML = '<span aria-hidden="true"></span>';
            (function (target) {
              dot.addEventListener('click', function () {
                track.scrollTo({
                  left: Math.min(target * track.clientWidth, maxScroll()),
                  behavior: scrollBehavior()
                });
              });
            })(i);
            dotsBox.appendChild(dot);
          }
        }
        Array.prototype.forEach.call(dotsBox.children, function (dot, i) {
          dot.classList.toggle('is-on', i === page);
          if (i === page) dot.setAttribute('aria-current', 'true');
          else dot.removeAttribute('aria-current');
        });
      }
    }
    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dir = parseInt(btn.getAttribute('data-eco-carousel-btn'), 10) || 1;
        track.scrollBy({ left: dir * track.clientWidth * 0.8, behavior: scrollBehavior() });
      });
    });
    var raf = null;
    track.addEventListener('scroll', function () {
      if (raf) return;
      raf = requestAnimationFrame(function () { raf = null; paint(); });
    }, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(paint).observe(track);
    window.addEventListener('resize', paint);
    paint();
  });

  /* ---------- Wishlist: aria state + pop (storage owned by main.js) ---------- */
  function paintWishlist(btn) {
    var on = btn.classList.contains('is-on');
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    var label = on ? btn.getAttribute('data-label-remove')
                   : btn.getAttribute('data-label-add');
    if (label) btn.setAttribute('aria-label', label);
  }
  document.querySelectorAll('[data-eco-wishlist]').forEach(paintWishlist);
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-eco-wishlist]');
    if (!btn) return;
    /* main.js delegation was registered first, so is-on is already toggled. */
    paintWishlist(btn);
    if (btn.classList.contains('is-on')) {
      btn.classList.remove('is-pop');
      void btn.offsetWidth;
      btn.classList.add('is-pop');
      setTimeout(function () { btn.classList.remove('is-pop'); }, 420);
    }
  });

  /* ---------- PDP gallery thumb switch ---------- */
  document.querySelectorAll('[data-eco-gallery]').forEach(function (gallery) {
    var main = gallery.querySelector('[data-eco-gallery-img]');
    var wrap = gallery.closest('.eco-pdp-gallery-wrap') || gallery.parentNode;
    var thumbs = wrap.querySelectorAll('[data-eco-thumb]');
    var count = gallery.querySelector('[data-eco-gallery-count]');
    var prev = gallery.querySelector('[data-eco-gallery-prev]');
    var next = gallery.querySelector('[data-eco-gallery-next]');
    if (!main || !thumbs.length) return;
    var index = 0;
    var original = { src: main.src, srcset: main.getAttribute('srcset') || '', alt: main.alt };
    function show(i, focusThumb) {
      index = Math.max(0, Math.min(thumbs.length - 1, i));
      var thumb = thumbs[index];
      var src = thumb.getAttribute('data-full');
      if (src && main.src !== src) {
        main.src = src;
        var srcset = thumb.getAttribute('data-srcset');
        if (srcset) main.setAttribute('srcset', srcset);
        else main.removeAttribute('srcset');
        main.alt = thumb.getAttribute('data-alt') || main.alt;
        var zoomSrc = thumb.getAttribute('data-zoom');
        if (zoomSrc) main.setAttribute('data-zoom', zoomSrc);
        main.classList.remove('is-switching');
        void main.offsetWidth;
        main.classList.add('is-switching');
      }
      thumbs.forEach(function (t, j) {
        t.classList.toggle('is-on', j === index);
        t.setAttribute('aria-pressed', j === index ? 'true' : 'false');
      });
      if (count) count.textContent = (index + 1) + '/' + thumbs.length;
      if (prev) prev.disabled = index <= 0;
      if (next) next.disabled = index >= thumbs.length - 1;
      if (focusThumb) thumb.focus();
    }
    thumbs.forEach(function (thumb, i) {
      thumb.addEventListener('click', function (e) {
        e.preventDefault();
        show(i, false);
      });
      /* Preload on intent so switching never flashes. */
      ['mouseenter', 'focus'].forEach(function (ev) {
        thumb.addEventListener(ev, function () {
          var src = thumb.getAttribute('data-full');
          if (src) { var img = new Image(); img.src = src; }
        }, { once: true });
      });
    });
    if (prev) prev.addEventListener('click', function () { show(index - 1, false); });
    if (next) next.addEventListener('click', function () { show(index + 1, false); });
    gallery.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') show(index + 1, false);
      if (e.key === 'ArrowLeft') show(index - 1, false);
    });
    show(0, false);

    /* Variation image follows the chosen variation (Woo jQuery events);
       restore the gallery image when the selection is reset. */
    var form = document.querySelector('.eco-pdp form.variations_form');
    if (form && window.jQuery) {
      var $form = window.jQuery(form);
      $form.on('found_variation', function (event, variation) {
        if (variation && variation.image && variation.image.src) {
          main.src = variation.image.full_src || variation.image.src;
          if (variation.image.srcset) main.setAttribute('srcset', variation.image.srcset);
          else main.removeAttribute('srcset');
          if (variation.image.alt) main.alt = variation.image.alt;
        }
      });
      $form.on('reset_data hide_variation', function () {
        main.src = original.src;
        if (original.srcset) main.setAttribute('srcset', original.srcset);
        main.alt = original.alt;
        show(index, false);
      });
    }
  });

  /* ---------- PDP: dedupe Order now, pill sync, qty clamp, sticky CTA ---------- */
  var pdp = document.querySelector('.eco-pdp');
  if (pdp) {
    /* Server renders Order now inside the Woo form; main.js also injects
       one — drop the injected duplicate (no data-eco-order-now). */
    pdp.querySelectorAll('.eco-order-now:not([data-eco-order-now])').forEach(function (el) {
      el.remove();
    });

    var form = pdp.querySelector('form.cart');
    var addBtn = pdp.querySelector('.single_add_to_cart_button');
    var orderBtn = pdp.querySelector('[data-eco-order-now]');

    /* Keep main.js pills in sync with the hidden Woo selects, including
       options Woo disables for unavailable combinations. */
    pdp.querySelectorAll('form.variations_form select, form.cart table.variations select')
      .forEach(function (sel) {
        var pills = sel.parentNode.querySelectorAll('.eco-size-pill');
        if (!pills.length) return;
        function sync() {
          var byText = {};
          Array.prototype.forEach.call(sel.options, function (o) {
            if (o.value) byText[o.textContent.trim()] = o;
          });
          pills.forEach(function (pill) {
            var opt = pill.dataset.value
              ? Array.prototype.find.call(sel.options, function (o) { return o.value === pill.dataset.value; })
              : byText[pill.textContent.trim()];
            if (!opt) return;
            pill.classList.toggle('is-on', sel.value === opt.value);
            pill.classList.toggle('is-disabled', !!opt.disabled);
            pill.disabled = !!opt.disabled;
            pill.setAttribute('aria-pressed', sel.value === opt.value ? 'true' : 'false');
          });
        }
        sel.addEventListener('change', sync);
        if (window.jQuery && form) {
          window.jQuery(form).on(
            'woocommerce_variation_has_changed check_variations found_variation reset_data',
            function () { setTimeout(sync, 0); });
        }
        sync();
      });

    /* Clamp qty to the input's own min/max (stepper itself is main.js). */
    var qty = form ? form.querySelector('.qty') : null;
    if (qty) {
      qty.addEventListener('change', function () {
        var min = parseInt(qty.getAttribute('min'), 10) || 1;
        var max = parseInt(qty.getAttribute('max'), 10) || 0;
        var value = parseInt(qty.value, 10) || min;
        value = Math.max(min, max > 0 ? Math.min(max, value) : value);
        qty.value = value;
      });
    }


    /* PDP add-to-bag AJAX (no reload, no Woo success notice): intercept
       only the Add submitter; Order now submits normally to checkout.
       Sticky Add requestSubmit()s the same button, so it lands here too. */
    if (form && addBtn) {
      var mainPrice = pdp.querySelector('.summary p.price');
      var basePriceHtml = mainPrice ? mainPrice.innerHTML : '';
      if (window.jQuery) {
        window.jQuery(form).on('found_variation', function (event, variation) {
          if (mainPrice && variation && variation.price_html) mainPrice.innerHTML = variation.price_html;
        });
        window.jQuery(form).on('reset_data', function () {
          if (mainPrice) mainPrice.innerHTML = basePriceHtml;
        });
      }
      /* Non-JS fallback landed here with a success notice: hide it and
         open the drawer with a fresh bag instead of leaving it on PDP. */
      var successNotice = pdp.querySelector('.woocommerce-message');
      if (successNotice) {
        successNotice.remove();
        var refreshSend = window.ecoAjaxPost
          ? window.ecoAjaxPost(function (nonce) {
              var refresh = new FormData();
              refresh.append('action', 'eco_fashion_bag_refresh');
              refresh.append('nonce', nonce);
              return refresh;
            })
          : fetch(window.ecoFashion ? ecoFashion.ajaxUrl : '/wp-admin/admin-ajax.php',
              { method: 'POST', credentials: 'same-origin', body: (function () {
                  var refresh = new FormData();
                  refresh.append('action', 'eco_fashion_bag_refresh');
                  refresh.append('nonce', window.ecoFashion ? ecoFashion.nonce : '');
                  return refresh;
                })() })
              .then(function (r) { return r.json(); });
        refreshSend
          .then(function (res) {
            if (res && res.success && res.data) {
              var bb = document.querySelector('.eco-bag-body');
              if (bb) bb.innerHTML = res.data.body;
              document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
                el.textContent = res.data.count;
                el.classList.toggle('is-empty', !res.data.count);
              });
              var bagBtn = document.querySelector('[data-eco-cart]');
              if (bagBtn) bagBtn.click();
            }
          }).catch(function () {});
      }
      if (form.dataset.ecoAddBound) return; form.dataset.ecoAddBound = '1';
      form.addEventListener('submit', function (e) {
        var submitter = e.submitter || document.activeElement;
        if (submitter !== addBtn) return; /* Order now: normal submit. */
        e.preventDefault();
        if (addBtn.disabled || addBtn.classList.contains('is-loading')) return;
        var data = new FormData(form);
        /* Capture IDs BEFORE stripping add-to-cart. Variable PDPs carry
           the parent ID only in that hidden field (the submit button has
           no value), so reading it after delete() sent product_id=""
           and the endpoint correctly answered "Product unavailable." */
        var productIdField = form.querySelector('input[name="product_id"]');
        var variationIdField = form.querySelector('input[name="variation_id"]');
        var productId = data.get('product_id') || data.get('add-to-cart') ||
          form.getAttribute('data-product_id') ||
          (productIdField ? productIdField.value : '') ||
          addBtn.value || addBtn.getAttribute('data-product_id') || '';
        var variationId = data.get('variation_id') ||
          (variationIdField ? variationIdField.value : '') || '';
        var variationSelects = form.querySelectorAll('table.variations select');
        var missingOption = Array.prototype.some.call(variationSelects, function (sel) {
          return sel.name && !sel.value;
        });
        if (!productId || (form.classList.contains('variations_form') &&
            (missingOption || !variationId || variationId === '0'))) {
          var toast = document.getElementById('eco-toast');
          if (toast) {
            toast.textContent = productId ? 'Please choose options first.' : 'Product unavailable.';
            toast.hidden = false;
            setTimeout(function () { toast.hidden = true; }, 3000);
          }
          return;
        }
        /* CRITICAL: Woo form's hidden add-to-cart field would trigger
           Woo core's wp_loaded add handler inside this AJAX request,
           then our endpoint adds again = double quantity. Strip it —
           product_id above is the explicit replacement. */
        data.delete('add-to-cart');
        data.delete('eco_order_now');
        data.set('eco_idem', (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random());
        data.set('action', 'eco_fashion_pdp_add');
        data.set('nonce', window.ecoFashion ? ecoFashion.nonce : '');
        data.set('product_id', productId);
        data.set('variation_id', variationId || '0');
        data.set('quantity', (qty && qty.value) || data.get('quantity') || '1');
        /* Variation attributes as variation[attribute_x]=value. */
        variationSelects.forEach(function (sel) {
          if (sel.name) data.set('variation[' + sel.name + ']', sel.value);
        });
        var label = addBtn.textContent;
        addBtn.disabled = true;
        addBtn.classList.add('is-loading');
        addBtn.textContent = '…';
        /* ecoAjaxPost: stale-nonce refresh + retry (same eco_idem in
           the captured entries), tolerant parse, 15s timeout so the
           disabled/is-loading latch can never stick on a hung fetch. */
        var entries = [];
        data.forEach(function (value, key) { entries.push([key, value]); });
        var send = window.ecoAjaxPost
          ? window.ecoAjaxPost(function (nonce) {
              var body = new FormData();
              entries.forEach(function (pair) { body.append(pair[0], pair[1]); });
              body.set('nonce', nonce);
              return body;
            })
          : fetch(window.ecoFashion ? ecoFashion.ajaxUrl : '/wp-admin/admin-ajax.php',
              { method: 'POST', body: data, credentials: 'same-origin' })
              .then(function (r) { return r.json(); });
        send
          .then(function (res) {
            if (res && res.success && res.data) {
              var bb = document.querySelector('.eco-bag-body');
              if (bb && res.data.body) bb.innerHTML = res.data.body;
              document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
                el.textContent = res.data.count;
                el.classList.toggle('is-empty', !res.data.count);
              });
              pdp.querySelectorAll('.woocommerce-message').forEach(function (n) { n.remove(); });
              var bagBtn = document.querySelector('[data-eco-cart]');
              if (bagBtn) bagBtn.click();
            } else {
              var t=document.getElementById('eco-toast');if(t){t.textContent=(res&&res.data&&res.data.message)||'Could not add to bag';t.hidden=false;setTimeout(function(){t.hidden=true;},3000);}
            }
          })
          .catch(function () { var t=document.getElementById('eco-toast');if(t){t.textContent='Could not add to bag';t.hidden=false;setTimeout(function(){t.hidden=true;},3000);} })
          .then(function () {
            addBtn.disabled = false;
            addBtn.classList.remove('is-loading');
            addBtn.textContent = label;
          });
      });
    }

    /* Sticky CTA (mobile + desktop) — state machine (v1.8.3).
       SHOW  <=> main CTA scrolled above viewport
                 AND footer not in view
                 AND no drawer/modal/sheet/zoom/search-suggest open
                 AND software keyboard closed.
       v1.8.3 root fix: upsell/related/reviews are NOT end-zones.
       On desktop the upsell enters the viewport (~222px scroll)
       before the main CTA leaves it (~285px), so treating those
       sections as end-zones made the show window exactly zero and
       the bar never appeared. Footer is the only end-zone (same
       fix as the Shopify theme).
       Hidden state is inert (not focusable). IO + rootMargin hysteresis
       + rAF paint = no flicker at boundaries. */
    var sticky = pdp.querySelector('[data-eco-pdp-sticky]');
    if (sticky) {
      var stickyAdd = sticky.querySelector('[data-eco-sticky-add]');
      var stickyOrder = sticky.querySelector('[data-eco-sticky-order]');
      var stickyName = sticky.querySelector('[data-eco-sticky-name]');
      var stickyPrice = sticky.querySelector('[data-eco-sticky-price]');
      var baseName = stickyName ? stickyName.textContent : '';
      var basePriceHtml = stickyPrice ? stickyPrice.innerHTML : '';
      var baseAddLabel = stickyAdd ? stickyAdd.textContent : '';
      var baseOrderLabel = stickyOrder ? stickyOrder.textContent : '';
      var serverBuyable = !(stickyAdd && stickyAdd.disabled);
      var state = { ctaAbove: false, endVisible: false, overlay: false,
                    keyboard: false, shown: false };
      var paintQueued = false, painting = false;
      function overlayOpen() {
        var els = document.querySelectorAll(
          '#eco-cart-drawer,.eco-drawer-menu,.eco-sheet,.eco-zoom,.eco-suggest');
        for (var i = 0; i < els.length; i++) {
          /* offsetParent is null for position:fixed overlays (cart
             drawer/menu/sheet), so visibility is style-based. Strict:
             an overlay hidden by opacity/visibility/zero-size (some
             layers hide that way instead of [hidden]) must NOT count
             as open, or the bar would never show on live. */
          if (els[i].hidden) continue;
          var cs = getComputedStyle(els[i]);
          if (cs.display === 'none' || cs.visibility === 'hidden' ||
              parseFloat(cs.opacity) === 0) continue;
          var r = els[i].getBoundingClientRect();
          if (r.width > 0 && r.height > 0) return true;
        }
        var scrim = document.querySelector('.eco-scrim:not([hidden])');
        return !!(scrim && getComputedStyle(scrim).display !== 'none');
      }
      function paintSticky() {
        paintQueued = false;
        if (painting) return;
        painting = true;
        try { paintStickyInner(); } finally { painting = false; }
      }
      function paintStickyInner() {
        state.overlay = overlayOpen();
        var show = state.ctaAbove && !state.endVisible && !state.overlay &&
                   !state.keyboard;
        if (show === state.shown) return;
        state.shown = show;
        sticky.classList.toggle('is-shown', show);
        sticky.setAttribute('aria-hidden', show ? 'false' : 'true');
        if ('inert' in sticky) sticky.inert = !show;
        sticky.querySelectorAll('button').forEach(function (b) {
          b.tabIndex = show ? 0 : -1;
        });
      }
      function queuePaint() {
        if (!paintQueued) { paintQueued = true; requestAnimationFrame(paintSticky); }
      }
      /* Main CTA itself (not the whole tall form): above-viewport only. */
      var ctaTarget = addBtn || orderBtn || form;
      if (ctaTarget && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
          var e = entries[0];
          state.ctaAbove = !e.isIntersecting && e.boundingClientRect.top < 0;
          queuePaint();
        }, { threshold: 0, rootMargin: '-56px 0px 0px 0px' }).observe(ctaTarget);
      }
      /* Footer entering => hide (only end-zone, see note above).
         Negative bottom margin = hysteresis, no boundary flicker. */
      var endTargets = document.querySelectorAll('.eco-footer');
      if (endTargets.length && 'IntersectionObserver' in window) {
        var seen = new Map();
        var endIO = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) { seen.set(entry.target, entry.isIntersecting); });
          state.endVisible = Array.from(seen.values()).some(Boolean);
          queuePaint();
        }, { threshold: 0, rootMargin: '0px 0px -18% 0px' });
        endTargets.forEach(function (el) { endIO.observe(el); });
      }
      /* Drawer/modal open-close (v1.8.1): watch hidden/class flips but
         only react when the mutated node IS an overlay/scrim — reveal,
         bag-count and other class churn must not repaint the CTA.
         queuePaint is rAF-throttled on top of this cheap filter. */
      if (window.MutationObserver) {
        new MutationObserver(function (muts) {
          for (var i = 0; i < muts.length; i++) {
            var t = muts[i].target;
            if (t && t.classList && (t.id === 'eco-cart-drawer' ||
                t.classList.contains('eco-drawer-menu') ||
                t.classList.contains('eco-sheet') ||
                t.classList.contains('eco-zoom') ||
                t.classList.contains('eco-suggest') ||
                t.classList.contains('eco-scrim'))) { queuePaint(); return; }
          }
        }).observe(document.body, {
          attributes: true, attributeFilter: ['hidden', 'class'], subtree: true
        });
      }
      /* Software keyboard (v1.8.3): only coarse-pointer devices have
         one, and only text-like fields open it. Desktop qty/select
         focus must never block the bar (focus stays on the select
         while wheel-scrolling, which previously hid it forever). */
      var coarsePointer = window.matchMedia &&
        window.matchMedia('(pointer: coarse)').matches;
      function opensKeyboard(t) {
        if (!t || !coarsePointer) return false;
        if (t.tagName === 'TEXTAREA') return true;
        return t.tagName === 'INPUT' &&
          /^(text|email|tel|search|password|url|number|)$/.test(t.type || '');
      }
      if (window.visualViewport && coarsePointer) {
        var vvBase = window.visualViewport.height;
        window.visualViewport.addEventListener('resize', function () {
          var h = window.visualViewport.height;
          if (h > vvBase) vvBase = h;
          state.keyboard = h < vvBase * 0.78;
          queuePaint();
        });
      }
      document.addEventListener('focusin', function (e) {
        if (opensKeyboard(e.target) && !sticky.contains(e.target)) {
          state.keyboard = true; queuePaint();
        }
      });
      document.addEventListener('focusout', function () {
        setTimeout(function () {
          if (!opensKeyboard(document.activeElement)) {
            if (!window.visualViewport ||
                window.visualViewport.height >= window.innerHeight * 0.78) {
              state.keyboard = false; queuePaint();
            }
          }
        }, 60);
      });
      /* Geometry sync ALWAYS (v1.9.2), IO is only an accelerator.
         Live desktop never showed the bar while headless IO passed:
         IO state can go stale when layout shifts after observe
         (images/fonts/reveal transforms/admin bar) or an entry is
         missed, and then nothing ever repaints. Recomputing from
         geometry on scroll/resize (rAF-throttled) cannot go stale:
         CTA bottom above the sticky header => show, footer top
         inside the lower viewport => hide. */
      var footerEl = document.querySelector('.eco-footer');
      var geoTick = false;
      var syncFromGeometry = function () {
        if (geoTick) return;
        geoTick = true;
        requestAnimationFrame(function () {
          geoTick = false;
          if (ctaTarget) {
            state.ctaAbove = ctaTarget.getBoundingClientRect().bottom < 56;
          }
          if (footerEl) {
            state.endVisible =
              footerEl.getBoundingClientRect().top < window.innerHeight * 0.82;
          }
          queuePaint();
        });
      };
      window.addEventListener('scroll', syncFromGeometry, { passive: true });
      window.addEventListener('resize', syncFromGeometry, { passive: true });
      window.addEventListener('load', syncFromGeometry);
      syncFromGeometry();

      function submitWith(submitter) {
        if (!form || !submitter) return;
        if (form.requestSubmit) form.requestSubmit(submitter);
        else submitter.click();
      }
      if (stickyAdd) stickyAdd.addEventListener('click', function () { submitWith(addBtn); });
      if (stickyOrder) stickyOrder.addEventListener('click', function () { submitWith(orderBtn); });

      /* Variant/stock sync: name, price, buyable state. */
      function formatPrice(amount) {
        var decimals = parseInt(sticky.getAttribute('data-decimals'), 10) || 0;
        var decSep = sticky.getAttribute('data-decimal-sep') || '.';
        var thouSep = sticky.getAttribute('data-thousand-sep') || ',';
        var symbol = sticky.getAttribute('data-currency-symbol') || '';
        var pos = sticky.getAttribute('data-currency-pos') || 'left';
        var parts = amount.toFixed(decimals).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thouSep);
        var num = parts.join(decSep);
        if (pos === 'right') return num + symbol;
        if (pos === 'right_space') return num + ' ' + symbol;
        if (pos === 'left_space') return symbol + ' ' + num;
        return symbol + num;
      }
      function syncStickyMeta() {
        if (!stickyName || !form) return;
        var chosen = [];
        form.querySelectorAll('table.variations select').forEach(function (sel) {
          if (sel.value) {
            var opt = sel.options[sel.selectedIndex];
            if (opt) chosen.push(opt.textContent.trim());
          }
        });
        stickyName.textContent = chosen.length ? chosen.join(' · ') : baseName;
      }
      function setBuyable(buyable) {
        [stickyAdd, stickyOrder].forEach(function (b) {
          if (b) b.disabled = !buyable;
        });
        if (stickyAdd) stickyAdd.textContent = buyable ? baseAddLabel : 'Out of stock';
        if (stickyOrder) stickyOrder.textContent = buyable ? baseOrderLabel : 'Out of stock';
      }
      if (form) {
        form.addEventListener('change', syncStickyMeta);
        if (window.jQuery) {
          window.jQuery(form).on('found_variation', function (event, variation) {
            syncStickyMeta();
            if (stickyPrice && variation && typeof variation.display_price === 'number') {
              stickyPrice.textContent = formatPrice(variation.display_price);
            }
            if (variation) {
              setBuyable(serverBuyable && variation.is_purchasable !== false &&
                         variation.is_in_stock !== false);
            }
          });
          window.jQuery(form).on('reset_data hide_variation', function () {
            syncStickyMeta();
            if (stickyPrice) stickyPrice.innerHTML = basePriceHtml;
            setBuyable(serverBuyable);
          });
        }
      }
      /* Buttons stay enabled while a variation is unchosen: Woo prompts
         "select options" instead of dead-ending. Disabled only when the
         server or the chosen variation says out of stock. */
      if ('inert' in sticky) sticky.inert = true;
      sticky.querySelectorAll('button').forEach(function (b) { b.tabIndex = -1; });
      queuePaint();
    }
  }
})();
