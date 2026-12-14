/* Eco Fashion — modern layer JS (v1.8.1). Additive; no libraries.
   FAIL-SAFE: every init section runs inside safe()/try-catch. Any
   error (here or any later script error) disables the modern layer:
   .eco-modern removed, .eco-modern-off added (CSS kill-switch),
   everything revealed, image fades forced visible. Core shopping
   (main.js / parity-*) never depends on this file.
   Reveal: only below-fold elements are hidden; in-view = visible
   immediately; IO threshold 0 + rootMargin +12%; scroll/resize
   sweep; 600ms/1.5s sweeps; CSS opacity failsafe at 1.6s.
   Elements inside a .eco-reveal section are NOT re-hidden (no
   double-reveal compounding on the homepage). */
(function () {
  'use strict';
  var reduced = false;
  try {
    reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  } catch (e) { reduced = false; }
  document.documentElement.classList.add('eco-modern');

  var modernOff = false;
  function disableModern() {
    if (modernOff) return;
    modernOff = true;
    try {
      document.documentElement.classList.remove('eco-modern');
      document.documentElement.classList.add('eco-modern-off');
      document.querySelectorAll(
        '.eco-m-reveal,.eco-reveal,[data-reveal].will-reveal'
      ).forEach(function (el) { el.classList.add('is-in'); });
      document.querySelectorAll('img.eco-img-fade').forEach(function (img) {
        img.classList.add('is-loaded');
      });
      document.querySelectorAll('.is-tap,button.is-busy').forEach(function (el) {
        el.classList.remove('is-tap'); el.classList.remove('is-busy');
        el.removeAttribute('aria-busy');
      });
      var bar = document.querySelector('.eco-nav-progress');
      if (bar) bar.classList.remove('is-on');
    } catch (e) { /* nothing left to break */ }
  }
  /* Any uncaught script error kills the decorative layer, not the page.
     Resource-load errors (img etc.) have a non-window target: ignore. */
  window.addEventListener('error', function (e) {
    if (e && e.target && e.target !== window) return;
    disableModern();
  });
  function safe(fn) {
    return function () {
      if (modernOff) return;
      try { fn(); } catch (e) { disableModern(); }
    };
  }

  /* ---- Sticky header blur/shadow on scroll (rAF-throttled) ---- */
  safe(function () {
    var header = document.querySelector('.eco-header');
    if (!header) return;
    var ticking = false;
    var paintHeader = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
      ticking = false;
    };
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; requestAnimationFrame(paintHeader); }
    }, { passive: true });
    paintHeader();
  })();

  /* ---- Image fade-in + skeleton settle (never stuck invisible) ---- */
  function settle(img) {
    img.classList.add('is-loaded');
    var wrap = img.closest && img.closest(
      '.eco-card__media,.eco-cat,.eco-cat-card__media,' +
      '.eco-post-card__media,.eco-pdp-gallery,.eco-bag-row__img,.eco-cart-row__img');
    if (wrap) wrap.classList.add('is-loaded');
  }
  function armImage(img) {
    if (!img || img.dataset.ecoModernImg) return;
    img.dataset.ecoModernImg = '1';
    if (img.complete && img.naturalWidth > 0) { settle(img); return; }
    img.classList.add('eco-img-fade');
    img.addEventListener('load', function () { settle(img); }, { once: true });
    img.addEventListener('error', function () { settle(img); }, { once: true });
    /* Cached/broken images may never fire load/error: force visible. */
    setTimeout(function () { settle(img); }, 1500);
  }
  safe(function () {
    document.querySelectorAll(
      '.eco-card__media img,.eco-cat img,.eco-cat-card__media img,' +
      '.eco-post-card__media img,.eco-pdp-gallery img,ul.products li.product img,' +
      '.eco-bag-row__img img,.eco-cart-row__img img,.eco-rec-card img'
    ).forEach(armImage);
    document.addEventListener('load', function (e) {
      if (e.target && e.target.tagName === 'IMG') settle(e.target);
    }, true);
  })();

  /* ---- Stagger indices for overlay children ---- */
  function indexChildren(root, selector) {
    if (!root) return;
    root.querySelectorAll(selector).forEach(function (el, i) {
      el.style.setProperty('--eco-i', Math.min(i, 14));
    });
  }
  safe(function () {
    indexChildren(document, '.eco-drawer-menu__nav>a');
    indexChildren(document, '.eco-drawer-menu__extra a');
  })();

  /* Bag observer: rAF-throttled + re-entry guard (v1.8.1). */
  safe(function () {
    var bagBody = document.querySelector('.eco-bag-body');
    if (!bagBody || !window.MutationObserver) return;
    var tick = false, busy = false;
    new MutationObserver(function () {
      if (tick || busy || modernOff) return;
      tick = true;
      requestAnimationFrame(function () {
        tick = false;
        if (busy || modernOff) return;
        busy = true;
        try {
          indexChildren(bagBody, '.eco-bag-row');
          indexChildren(bagBody, '.eco-rec--drawer .eco-rec-card');
          bagBody.querySelectorAll('img').forEach(armImage);
        } catch (e) { disableModern(); } finally { busy = false; }
      });
    }).observe(bagBody, { childList: true, subtree: true });
  })();

  /* Body observer (v1.8.1): cheap checks only. React solely to nodes
     inside .eco-suggest/.eco-sheet (or a bare IMG); everything else
     (bag swaps, toasts, reveal classes) is ignored without scanning.
     Hosts are batched into one rAF pass. */
  safe(function () {
    if (!window.MutationObserver || !document.body) return;
    var hosts = [], tick = false, busy = false;
    function flush() {
      tick = false;
      if (busy || modernOff) { hosts = []; return; }
      busy = true;
      try {
        var seen = [];
        hosts.forEach(function (host) {
          if (seen.indexOf(host) !== -1) return;
          seen.push(host);
          if (host.classList.contains('eco-suggest') ||
              host.classList.contains('eco-sheet')) {
            indexChildren(host, '.eco-suggest a, a');
            indexChildren(host, '.eco-sheet__opts button');
          }
          /* Injected cards (load-more / wishlist / quick-view) get the
             same blur-up arming as server-rendered ones; they are
             never reveal-hidden, so they can never stick invisible. */
          host.querySelectorAll('img').forEach(armImage);
          if (host.querySelector('.eco-skel,.eco-wishlist__skeleton')) {
            host.setAttribute('aria-busy', 'true');
          } else {
            host.removeAttribute('aria-busy');
          }
        });
      } catch (e) { disableModern(); } finally { busy = false; hosts = []; }
    }
    new MutationObserver(function (muts) {
      if (modernOff) return;
      var found = false;
      for (var i = 0; i < muts.length; i++) {
        var added = muts[i].addedNodes;
        for (var j = 0; j < added.length; j++) {
          var n = added[j];
          if (!n || n.nodeType !== 1) continue;
          if (n.tagName === 'IMG') { armImage(n); continue; }
          var host = n.closest && n.closest(
            '.eco-suggest,.eco-sheet,.eco-shop-grid,.eco-wishlist__grid');
          if (host) { hosts.push(host); found = true; }
        }
      }
      if (found && !tick) { tick = true; requestAnimationFrame(flush); }
    }).observe(document.body, { childList: true, subtree: true });
  })();

  /* ---- Scroll reveal: below-fold only, never stuck (v1.8.1) ---- */
  safe(function () {
    if (reduced || !('IntersectionObserver' in window)) return;
    var revealSel = '.eco-card,.eco-rec-card,.eco-post-card,.eco-cat-card,' +
      '.eco-review,.eco-pdp-review,.eco-acct-card,.eco-order-card,' +
      '.eco-section__head,.eco-trust li,.eco-contact-card';
    var inView = function (el) {
      var r = el.getBoundingClientRect();
      return r.bottom > 0 && r.top < window.innerHeight * 1.12;
    };
    var groups = new Map();
    var pending = [];
    document.querySelectorAll(revealSel).forEach(function (el) {
      if (el.closest('.eco-drawer,.eco-drawer-menu,.eco-sheet,.eco-suggest')) return;
      /* No double-reveal: a .eco-reveal ancestor (or the element
         itself, e.g. section heads) already gates visibility. */
      if (el.closest('.eco-reveal')) return;
      var parent = el.parentElement;
      var idx = groups.get(parent) || 0;
      groups.set(parent, idx + 1);
      el.style.setProperty('--eco-i', Math.min(idx % 6, 5));
      if (inView(el)) { el.classList.add('is-in'); return; }
      el.classList.add('eco-m-reveal');
      pending.push(el);
    });
    if (!pending.length) return;
    var sweep = function () {
      pending.forEach(function (el) {
        if (!el.classList.contains('is-in') && inView(el)) {
          el.classList.add('is-in');
        }
      });
    };
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0, rootMargin: '0px 0px 12% 0px' });
    pending.forEach(function (el) { io.observe(el); });
    var tick = false;
    var onScroll = function () {
      if (tick) return;
      tick = true;
      requestAnimationFrame(function () {
        tick = false;
        sweep();
        if (!document.querySelector('.eco-m-reveal:not(.is-in)')) {
          window.removeEventListener('scroll', onScroll);
          window.removeEventListener('resize', onScroll);
        }
      });
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    setTimeout(sweep, 600);
    setTimeout(sweep, 1500);
  })();

  /* ---- Bag count bump (throttled, guarded) ---- */
  safe(function () {
    if (!window.MutationObserver) return;
    document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
      var tick = false;
      new MutationObserver(function () {
        if (tick || modernOff) return;
        tick = true;
        requestAnimationFrame(function () {
          tick = false;
          el.classList.remove('is-bump');
          void el.offsetWidth;
          el.classList.add('is-bump');
        });
      }).observe(el, { childList: true, characterData: true, subtree: true });
    });
  })();

  /* ---- Fly-to-bag + heart pop + variant/qty micro-interactions ---- */
  function flyToBag(fromEl) {
    if (reduced || modernOff || !fromEl) return;
    var card = fromEl.closest('.eco-card,.eco-rec-card,li.product,.eco-pdp');
    var img = card && card.querySelector('img');
    var bag = document.querySelector('[data-eco-cart]') ||
              document.querySelector('.eco-bottom-nav [data-eco-cart]');
    if (!img || !bag) return;
    var a = img.getBoundingClientRect();
    var b = bag.getBoundingClientRect();
    if (!a.width || !b.width) return;
    var clone = img.cloneNode();
    clone.className = 'eco-fly';
    clone.style.left = a.left + 'px';
    clone.style.top = a.top + 'px';
    clone.style.width = a.width + 'px';
    clone.style.height = a.height + 'px';
    document.body.appendChild(clone);
    var dx = (b.left + b.width / 2) - (a.left + a.width / 2);
    var dy = (b.top + b.height / 2) - (a.top + a.height / 2);
    var anim = clone.animate([
      { transform: 'translate(0,0) scale(1)', opacity: 1, borderRadius: '4px' },
      { transform: 'translate(' + dx * 0.55 + 'px,' + (dy * 0.55 - 60) + 'px) scale(.45)',
        opacity: 0.9, offset: 0.55 },
      { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.08)',
        opacity: 0.25, borderRadius: '999px' }
    ], { duration: 680, easing: 'cubic-bezier(.22,1,.36,1)' });
    anim.onfinish = function () { clone.remove(); };
    setTimeout(function () { clone.remove(); }, 900);
  }

  safe(function () {
    document.addEventListener('click', function (e) {
      if (modernOff || !e.target.closest) return;
      try {
        var quick = e.target.closest('[data-eco-quick-add],.eco-rec-add');
        if (quick && !quick.classList.contains('is-added')) flyToBag(quick);

        var heart = e.target.closest('[data-eco-wishlist],.eco-heart,.eco-pdp-wish');
        if (heart) {
          heart.classList.remove('is-pop');
          void heart.offsetWidth;
          heart.classList.add('is-pop');
          setTimeout(function () { heart.classList.remove('is-pop'); }, 550);
        }

        var pill = e.target.closest('.eco-size-pill,.eco-sheet__opts button,.eco-chip,.eco-filter-chip');
        if (pill) {
          pill.classList.remove('is-pop');
          void pill.offsetWidth;
          pill.classList.add('is-pop');
          setTimeout(function () { pill.classList.remove('is-pop'); }, 400);
        }

        var qtyBtn = e.target.closest('.eco-qty-btn,.eco-qty-pill button,.quantity button');
        if (qtyBtn) {
          var wrap = qtyBtn.closest('.eco-qty-pill,.quantity,.eco-cart-qty,.eco-bag-row__foot');
          var num = wrap && wrap.querySelector('span,.qty,input.qty');
          if (num) {
            num.classList.remove('is-qty-bump');
            void num.offsetWidth;
            num.classList.add('is-qty-bump');
            setTimeout(function () { num.classList.remove('is-qty-bump'); }, 360);
          }
        }
      } catch (err) { disableModern(); }
    });

    document.addEventListener('added_to_cart', function () {
      var btn = document.querySelector('.single_add_to_cart_button');
      if (btn) flyToBag(btn);
    });
    if (window.jQuery) {
      window.jQuery(document.body).on('added_to_cart', function () {
        var btn = document.querySelector('.single_add_to_cart_button');
        if (btn) flyToBag(btn);
      });
    }
  })();

  /* ---- Toast progress restart on every show (guarded) ---- */
  safe(function () {
    var toast = document.getElementById('eco-toast');
    if (!toast || !window.MutationObserver) return;
    var busy = false;
    new MutationObserver(function () {
      if (busy || modernOff || toast.hidden) return;
      busy = true;
      toast.style.animation = 'none';
      void toast.offsetWidth;
      toast.style.animation = '';
      busy = false;
    }).observe(toast, { attributes: true, attributeFilter: ['hidden'] });
  })();

  /* ================================================================
     v1.14.2 perceived-performance strengthening. Everything below is
     additive and fail-safe: owners stay main.js / parity-* (search
     debounce+abort+cache, optimistic add/qty, skeletons, prefetch
     fallback, PHP speculation rules); this layer only fills the
     gaps those leave, and every state it sets auto-clears.
     ================================================================ */
  var conn = navigator.connection || {};
  var saveData = !!conn.saveData || /(^|-)2g$/.test(conn.effectiveType || '');

  /* ---- Speculation rules: respect Save-Data / 2g / reduced-motion,
     and inject rules only when the PHP layer did not emit any
     (cached HTML / stripped head). Cart, checkout, account, admin,
     auth and action URLs are never speculated. Removing the script
     element withdraws its speculations before hover intent fires. */
  safe(function () {
    var existing = document.querySelectorAll('script[type="speculationrules"]');
    if (saveData || reduced) {
      existing.forEach(function (s) { s.remove(); });
      return;
    }
    if (existing.length) return;
    if (!HTMLScriptElement.supports ||
        !HTMLScriptElement.supports('speculationrules')) return;
    if (/\/(cart|checkout|my-account|wp-admin|wp-login)(\/|$)/.test(location.pathname)) return;
    var where = { and: [
      { href_matches: '/*' },
      { not: { selector_matches:
        'a[href*="/cart"],a[href*="/checkout"],a[href*="/my-account"],' +
        'a[href*="/wp-admin"],a[href*="/wp-login"],a[href*="add-to-cart"],' +
        'a[href*="logout"],a[href*="remove_item"],a[href*="wc-ajax"],' +
        'a[href*="/feed"],a[target="_blank"],a[download],' +
        '[data-eco-cart],[data-eco-no-speculate]' } }
    ] };
    var s = document.createElement('script');
    s.type = 'speculationrules';
    s.textContent = JSON.stringify({
      prerender: [{ source: 'document', where: where, eagerness: 'moderate' }],
      prefetch: [{ source: 'document', where: where, eagerness: 'moderate' }]
    });
    document.head.appendChild(s);
  })();

  /* ---- Nav progress: main.js covers ordinary links; this covers
     what it excludes (cart/checkout/account/remove links) and real
     form navigations (search/filter/sort/coupon/update-cart).
     Reuses main.js's bar element; hang-safe auto-hide. ---- */
  var barTimer = null;
  function progressBar() {
    var bar = document.querySelector('.eco-nav-progress');
    if (!bar && document.body) {
      bar = document.createElement('div');
      bar.className = 'eco-nav-progress';
      bar.setAttribute('aria-hidden', 'true');
      document.body.appendChild(bar);
    }
    return bar;
  }
  function showProgress() {
    var bar = progressBar();
    if (!bar) return;
    bar.classList.remove('is-done');
    requestAnimationFrame(function () { bar.classList.add('is-on'); });
    clearTimeout(barTimer);
    barTimer = setTimeout(hideProgress, 6000);
  }
  function hideProgress() {
    var bar = document.querySelector('.eco-nav-progress');
    if (!bar) return;
    bar.classList.remove('is-on');
    bar.classList.add('is-done');
    setTimeout(function () { bar.classList.remove('is-done'); }, 400);
  }
  safe(function () {
    document.addEventListener('click', function (e) {
      if (modernOff || e.defaultPrevented || e.button !== 0 ||
          e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || a.target === '_blank' || a.hasAttribute('download') ||
          a.hasAttribute('data-eco-cart')) return;
      var u;
      try { u = new URL(a.href, location.href); } catch (err) { return; }
      if (u.origin !== location.origin) return;
      if (u.pathname === location.pathname && u.search === location.search) return;
      showProgress();
    });
    document.addEventListener('submit', function (e) {
      if (modernOff) return;
      var form = e.target;
      var place = form.querySelector && form.querySelector('#place_order');
      if (place) { /* AJAX checkout: busy button, not a nav bar. */
        place.classList.add('is-busy');
        place.setAttribute('aria-busy', 'true');
        setTimeout(function () {
          place.classList.remove('is-busy');
          place.removeAttribute('aria-busy');
        }, 20000);
        return;
      }
      if (e.defaultPrevented) return; /* AJAX form: owner shows state */
      showProgress();
    });
    if (window.jQuery) {
      window.jQuery(document.body).on(
        'checkout_error updated_checkout', function () {
          document.querySelectorAll('#place_order.is-busy').forEach(function (b) {
            b.classList.remove('is-busy'); b.removeAttribute('aria-busy');
          });
        });
    }
  })();

  /* ---- Instant tap feedback on pointerdown (CSS :active can lag
     a frame on touch; this paints in the same frame as the tap).
     Passive, never preventDefault, auto-clears. ---- */
  safe(function () {
    var sel = 'a[href],button:not([disabled]),summary,[role="button"],' +
      '.eco-card,.eco-cat,.eco-cat-card,.eco-post-card,.eco-acct-card';
    var current = null, clearTimer = null;
    function clearTap() {
      if (current) current.classList.remove('is-tap');
      current = null;
    }
    document.addEventListener('pointerdown', function (e) {
      if (modernOff || e.button > 0 || !e.target.closest) return;
      var el = e.target.closest(sel);
      if (!el || el.closest('input,select,textarea')) return;
      /* Tapping a card's image/title link presses the whole card. */
      var card = el.closest('.eco-card,.eco-cat,.eco-cat-card,.eco-post-card,.eco-acct-card');
      if (card && el.tagName === 'A' &&
          !el.closest('.eco-pebble,.eco-heart')) el = card;
      clearTap();
      clearTimeout(clearTimer);
      current = el;
      el.classList.add('is-tap');
      clearTimer = setTimeout(clearTap, 500);
    }, { passive: true });
    ['pointerup', 'pointercancel'].forEach(function (ev) {
      document.addEventListener(ev, function () {
        clearTimeout(clearTimer);
        clearTimer = setTimeout(clearTap, 90);
      }, { passive: true });
    });
    window.addEventListener('scroll', clearTap, { passive: true });
  })();

  /* ---- Optimistic money: qty/remove already update the number and
     count instantly (main.js / parity-account); the line total and
     subtotal used to lag until the server replied / page reloaded.
     Parse the rendered amount, apply the delta, and revert if the
     owner reverts. Ambiguous formats (sale del/ins, no number)
     are left untouched — never guess money. ---- */
  var moneySnapshots = [];
  function parseMoney(el) {
    if (!el || el.querySelector('del,ins')) return null;
    var t = el.textContent.replace(/\s+/g, ' ').trim();
    var m = t.match(/\d[\d.,\s']*\d|\d/);
    if (!m) return null;
    var token = m[0].replace(/[\s']+$/, '');
    var dec = /([.,])(\d{2})$/.exec(token);
    var decimals = dec ? 2 : 0;
    var decSep = dec ? dec[1] : '.';
    var thouSep = decSep === '.' ? ',' : '.';
    var digits = token.replace(/[\s']/g, '');
    if (decimals) {
      digits = digits.slice(0, -3).split(thouSep).join('') + '.' + digits.slice(-2);
    } else {
      digits = digits.split(thouSep).join('').split(decSep).join('');
    }
    var value = parseFloat(digits);
    if (!isFinite(value)) return null;
    return {
      el: el, value: value, decimals: decimals,
      decSep: decSep, thouSep: thouSep,
      prefix: t.slice(0, m.index),
      suffix: t.slice(m.index + token.length),
      text: el.textContent
    };
  }
  function writeMoney(p, value) {
    var fixed = Math.max(0, value).toFixed(p.decimals);
    var parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, p.thouSep);
    p.el.textContent = p.prefix + parts.join(p.decSep) + p.suffix;
  }
  function applyMoneyDelta(lineEl, totalEl, prevQty, newQty) {
    if (!lineEl || prevQty <= 0 || prevQty === newQty) return null;
    var line = parseMoney(lineEl);
    if (!line) return null;
    var newLine = line.value / prevQty * newQty;
    var delta = newLine - line.value;
    writeMoney(line, newLine);
    var snap = { line: line, totalEl: totalEl || null, delta: delta };
    if (totalEl) {
      var total = parseMoney(totalEl);
      if (total) writeMoney(total, total.value + delta);
      else snap.totalEl = null;
    }
    moneySnapshots.push(snap);
    return snap;
  }
  function revertMoney(snap) {
    if (!snap) return;
    snap.line.el.textContent = snap.line.text;
    if (snap.totalEl) {
      var total = parseMoney(snap.totalEl);
      if (total) writeMoney(total, total.value - snap.delta);
    }
    var i = moneySnapshots.indexOf(snap);
    if (i !== -1) moneySnapshots.splice(i, 1);
  }
  safe(function () {
    /* Bag drawer qty/remove (main.js handler runs first: qty span,
       count and is-pending/is-removing are already updated). */
    document.addEventListener('click', function (e) {
      if (modernOff || !e.target.closest) return;
      var btn = e.target.closest('[data-eco-qty],[data-eco-remove]');
      var row = btn && btn.closest('.eco-bag-row');
      if (!row || row.dataset.ecoMoneyBusy) return;
      if (!row.classList.contains('is-pending') &&
          !row.classList.contains('is-removing')) return;
      var span = row.querySelector('.eco-qty-pill span');
      var cur = span ? parseInt(span.textContent, 10) || 0 : 0;
      /* main.js adds is-removing for remove AND qty-to-zero; in both
         the span still shows the old qty. */
      var removing = row.classList.contains('is-removing');
      var step = parseInt(btn.getAttribute('data-eco-qty'), 10) || 0;
      var prevQty = removing ? cur : cur - step;
      var newQty = removing ? 0 : cur;
      var snap = applyMoneyDelta(
        row.querySelector('.eco-bag-row__foot strong'),
        document.querySelector('.eco-bag-total strong'),
        prevQty, newQty);
      if (!snap) return;
      row.dataset.ecoMoneyBusy = '1';
      var waited = 0;
      var watch = setInterval(function () {
        waited += 300;
        if (!document.body.contains(row)) { /* server body replaced */
          clearInterval(watch);
          var i = moneySnapshots.indexOf(snap);
          if (i !== -1) moneySnapshots.splice(i, 1);
        } else if (modernOff ||
            (!row.classList.contains('is-pending') &&
             !row.classList.contains('is-removing'))) {
          clearInterval(watch); /* owner reverted: money reverts too */
          delete row.dataset.ecoMoneyBusy;
          revertMoney(snap);
        } else if (waited > 12000) {
          clearInterval(watch);
          delete row.dataset.ecoMoneyBusy;
        }
      }, 300);
    });

    /* Cart page qty step / manual edit / remove. Prev qty is
       captured on pointerdown/focus, before parity-account steps
       the input and schedules the update_cart reload. */
    var cartForm = document.querySelector('form.woocommerce-cart-form');
    if (!cartForm) return;
    function cartTotalsEl() {
      return document.querySelector(
        '.eco-cart__summary .cart-subtotal .woocommerce-Price-amount,' +
        '.cart_totals .cart-subtotal .woocommerce-Price-amount');
    }
    function cartRowMoney(row, prevQty, newQty) {
      var snap = applyMoneyDelta(
        row.querySelector('.eco-cart-row__price strong'),
        cartTotalsEl(), prevQty, newQty);
      var small = row.querySelector('.eco-cart-row__price small');
      if (snap && small) {
        small.textContent = small.textContent.replace(/×\s*\d+/, '× ' + newQty);
      }
      if (newQty === 0) row.classList.add('is-removing');
      return snap;
    }
    cartForm.addEventListener('pointerdown', function (e) {
      var step = e.target.closest && e.target.closest('[data-eco-step]');
      var wrap = step && step.closest('[data-eco-cart-qty]');
      var input = wrap && wrap.querySelector('input.qty');
      if (input) input.dataset.ecoPrevQty = input.value;
    }, true);
    cartForm.addEventListener('focusin', function (e) {
      if (e.target.matches && e.target.matches('input.qty')) {
        e.target.dataset.ecoPrevQty = e.target.value;
      }
    });
    cartForm.addEventListener('click', function (e) {
      if (modernOff || !e.target.closest) return;
      var remove = e.target.closest('.eco-cart-row__remove');
      if (remove) {
        var rRow = remove.closest('.eco-cart-row');
        var rInput = rRow && rRow.querySelector('input.qty');
        if (rRow) {
          cartRowMoney(rRow, rInput ? parseInt(rInput.value, 10) || 1 : 1, 0);
          rRow.classList.add('is-removing');
        }
        return;
      }
      var step = e.target.closest('[data-eco-step]');
      var row = step && step.closest('.eco-cart-row');
      var input = row && row.querySelector('input.qty');
      if (!input) return;
      var prev = parseInt(input.dataset.ecoPrevQty, 10);
      var next = parseInt(input.value, 10) || 0;
      input.dataset.ecoPrevQty = next;
      if (isFinite(prev)) cartRowMoney(row, prev, next);
    });
    cartForm.addEventListener('change', function (e) {
      if (modernOff || !e.target.matches || !e.target.matches('input.qty')) return;
      var row = e.target.closest('.eco-cart-row');
      var prev = parseInt(e.target.dataset.ecoPrevQty, 10);
      var next = parseInt(e.target.value, 10) || 0;
      e.target.dataset.ecoPrevQty = next;
      if (row && isFinite(prev)) cartRowMoney(row, prev, next);
    });
  })();

  /* ---- Busy state for sheet / quick-view add (sheet had no
     double-tap guard at all; quick-view disabled with no visual).
     Clears on drawer open, sheet close, error message, or 8s. ---- */
  safe(function () {
    document.addEventListener('click', function (e) {
      if (modernOff || !e.target.closest) return;
      var btn = e.target.closest(
        '[data-eco-sheet-add],[data-eco-sheet-order],' +
        '[data-eco-qv-add],[data-eco-qv-order]');
      if (!btn || btn.disabled || btn.classList.contains('is-busy')) return;
      var panel = btn.closest('.eco-sheet__panel');
      var msg = panel && panel.querySelector('.eco-sheet__msg');
      if (msg && msg.textContent.trim()) return; /* validation error */
      btn.classList.add('is-busy');
      btn.setAttribute('aria-busy', 'true');
      var waited = 0;
      var watch = setInterval(function () {
        waited += 300;
        var drawer = document.getElementById('eco-cart-drawer');
        var sheet = btn.closest('.eco-sheet');
        var done = modernOff || !document.body.contains(btn) ||
          (drawer && !drawer.hidden) || (sheet && sheet.hidden) ||
          (msg && msg.textContent.trim()) || waited > 8000;
        if (done) {
          clearInterval(watch);
          btn.classList.remove('is-busy');
          btn.removeAttribute('aria-busy');
        }
      }, 300);
    });
  })();

  /* ---- Skeleton watchdogs: quick-view and wishlist fetches have
     no timeout in their owners, so a hung request shimmered
     forever. Fail to a recoverable state; a late success still
     re-renders over it. ---- */
  safe(function () {
    var wishlistGrid = document.querySelector('[data-eco-wishlist-grid]');
    if (wishlistGrid && wishlistGrid.querySelector('.eco-wishlist__skeleton')) {
      wishlistGrid.setAttribute('aria-busy', 'true');
    }
    setInterval(function () {
      if (modernOff) return;
      var now = Date.now();
      var qvPanel = document.querySelector('.eco-qv__panel');
      if (qvPanel && qvPanel.querySelector('.eco-skel')) {
        if (!qvPanel.dataset.ecoSkelSince) qvPanel.dataset.ecoSkelSince = now;
        else if (now - qvPanel.dataset.ecoSkelSince > 9000) {
          delete qvPanel.dataset.ecoSkelSince;
          qvPanel.removeAttribute('aria-busy');
          qvPanel.innerHTML =
            '<p class="eco-qv__msg" style="padding:16px">Product unavailable.</p>' +
            '<div class="eco-qv__footer"><button type="button" ' +
            'class="eco-btn eco-btn--outline" data-eco-qv-close>Close</button></div>';
        }
      } else if (qvPanel) {
        delete qvPanel.dataset.ecoSkelSince;
      }
      if (wishlistGrid &&
          wishlistGrid.querySelector('.eco-wishlist__skeleton')) {
        if (!wishlistGrid.dataset.ecoSkelSince) {
          wishlistGrid.dataset.ecoSkelSince = now;
        } else if (now - wishlistGrid.dataset.ecoSkelSince > 10000) {
          delete wishlistGrid.dataset.ecoSkelSince;
          wishlistGrid.removeAttribute('aria-busy');
          wishlistGrid.hidden = true;
          var err = document.querySelector('[data-eco-wishlist-error]');
          if (err) err.hidden = false;
        }
      } else if (wishlistGrid) {
        delete wishlistGrid.dataset.ecoSkelSince;
        wishlistGrid.removeAttribute('aria-busy');
      }
    }, 1200);
  })();

  /* ---- Search stale-result guard: parity-final aborts on the next
     keystroke fetch, but clearing below 2 chars does not cancel the
     in-flight request, whose late reply reopens stale results over
     the recents panel. Detect that and re-render the idle panel.
     (Root fix belongs in parity-final: bump its seq on clear.) ---- */
  safe(function () {
    document.querySelectorAll(
      '.eco-search input[name="s"],.eco-search-row input[name="s"]'
    ).forEach(function (input) {
      var form = input.closest('form');
      var box = form && form.querySelector('.eco-suggest');
      if (!box || !window.MutationObserver) return;
      new MutationObserver(function () {
        if (modernOff || box.hidden) return;
        if (input.value.trim().length >= 2) return;
        if (/Matching (categories|products)/.test(box.textContent)) {
          input.dispatchEvent(new Event('focus'));
        }
      }).observe(box, { childList: true });
    });
  })();

  /* ---- Reveal / state fail-safes on return: bfcache restore and
     tab refocus sweep anything still gated, and clear transient
     pending states a restored page would otherwise keep forever. */
  safe(function () {
    function sweepReveal() {
      document.querySelectorAll('.eco-m-reveal:not(.is-in)').forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.bottom > 0 && r.top < window.innerHeight * 1.12) {
          el.classList.add('is-in');
        }
      });
      document.querySelectorAll('img.eco-img-fade:not(.is-loaded)').forEach(function (img) {
        if (img.complete) settle(img);
      });
    }
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) sweepReveal();
    });
    window.addEventListener('focus', sweepReveal);
    window.addEventListener('pageshow', function (e) {
      hideProgress();
      sweepReveal();
      if (!e.persisted) return;
      document.querySelectorAll(
        '.is-pending,.is-removing,.is-filtering,.is-tap,button.is-busy'
      ).forEach(function (el) {
        el.classList.remove('is-pending', 'is-removing', 'is-filtering',
          'is-tap', 'is-busy');
        el.removeAttribute('aria-busy');
      });
      document.querySelectorAll('.eco-skel-grid').forEach(function (el) {
        el.remove();
      });
      var more = document.querySelector('[data-eco-load-more]');
      if (more && more.disabled && /Loading/.test(more.textContent)) {
        more.disabled = false;
        more.textContent = 'Load more products';
      }
      moneySnapshots.slice().forEach(revertMoney);
    });
  })();
})();
