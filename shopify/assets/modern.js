/* Eco Fashion — Modern layer JS (loads before theme.js; no libraries).
   View-transition fallback, image fade-in, staggered scroll reveal,
   ripple/press feedback, optimistic add-to-bag, cart badge bump,
   and the PDP sticky-bar state machine (pure decide() — unit-testable). */
(function () {
  'use strict';

  /* ---------- PDP sticky state machine (pure) ----------
     prev: previous visibility (hysteresis anchor).
     s: { blocked, keyboard, ctaBottom, ctaTop, viewportH,
          endTop }  endTop = footer top (Infinity when none in range).
     Mobile AND desktop (Boss: sticky buy bar on every screen size).
     Show only after the main CTA has scrolled ABOVE the viewport;
     hide when it re-enters, when the footer reaches the bar zone,
     when any drawer/modal/filter is open, or keyboard is up.
     Reco/reviews are NOT end zones: they follow the CTA by less than
     a viewport height on a typical PDP, so treating them as end
     zones left zero scroll range where the bar could ever show. */
  function stickyDecide(prev, s) {
    if (s.blocked || s.keyboard) return false;
    /* Strict trigger (Boss): show ONLY after the main CTA has fully
       scrolled out above; hide the instant any part re-enters.
       (Old hysteresis kept the bar up until ctaBottom>16 on scroll-back,
       so bar + main CTA were visible together.) */
    if (s.ctaBottom > (prev ? 0 : -8)) return false;
    var endLine = s.viewportH - (prev ? 64 : 120); /* hide only when footer is about to sit under the bar */
    if (s.endTop < endLine) return false;
    return true;
  }
  var EcoSticky = { decide: stickyDecide };
  if (typeof module !== 'undefined' && module.exports) module.exports = EcoSticky;
  if (typeof window !== 'undefined') { window.__ecoStickyDecide = stickyDecide; }
  if (typeof document === 'undefined') return;

  function disableModern() {
    /* Fail-safe: any modern-layer error must leave a plain, fully
       visible page and let theme.js own the sticky bar. */
    try {
      document.documentElement.classList.remove('eco-modern');
      document.querySelectorAll('.eco-reveal,.reveal').forEach(function (el) { el.classList.add('is-in'); });
      document.querySelectorAll('img').forEach(function (img) { img.classList.add('eco-loaded'); });
      if (typeof window !== 'undefined') window.__ecoModernSticky = false;
    } catch (_) {}
  }
  try { initModern(); } catch (e) { disableModern(); }

  function initModern() {

  var reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.documentElement.classList.add('eco-modern');

  /* Page transitions: cross-page View Transitions (modern.css) where
     supported; otherwise instant navigation + progress bar (theme.js).
     No click intercept / leave delay — that made every tap feel slow. */

  /* ---------- Image fade-in (incl. drawer/reco swaps) ---------- */
  function markImg(img) {
    if (img.classList.contains('eco-loaded')) return;
    if (img.complete) { img.classList.add('eco-loaded'); return; }
    var done = function () { img.classList.add('eco-loaded'); };
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
    setTimeout(done, 1600); /* never leave an image invisible */
  }
  function scanImgs(root) { var r=root||document; if(r.nodeType===1&&r.tagName==='IMG'){markImg(r);return;} if(r.querySelectorAll) r.querySelectorAll('.card__media img,.pdp__slide img,.bag-item__thumb img,.blog-card__media img,.hero img').forEach(markImg); }
  scanImgs(document);
  new MutationObserver(function (muts) {
    muts.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1 && (n.tagName === 'IMG' || n.querySelector('img'))) scanImgs(n); }); });
  }).observe(document.body, { childList: true, subtree: true });

  /* ---------- Staggered scroll reveal (once) ---------- */
  if (!reduced && 'IntersectionObserver' in window) {
    var revealSel = '.grid .card,.featured-rail .card,.cat-card,.review,.promo,.trust__pill,.section__head,.blog-card,.account-card,.result-card';
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { threshold: 0, rootMargin: '0px 0px 80px' });
    document.querySelectorAll(revealSel).forEach(function (el) {
      if (el.closest('[data-reco-section],[data-reviews-section]')) return; /* reco/reviews headings must never hide */
      if (el.getBoundingClientRect().top <= innerHeight + 40) return; /* only hide below-fold content */
      var sibs = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
      el.style.setProperty('--i', Math.min(sibs, 4));
      el.classList.add('eco-reveal');
      io.observe(el);
    });
    /* Fail-safe if IO stalls: one late sweep (CSS animation also reveals) */
    setTimeout(function () {
      document.querySelectorAll('.eco-reveal:not(.is-in)').forEach(function (el) {
        if (el.getBoundingClientRect().top < innerHeight + 80) el.classList.add('is-in');
      });
    }, 1500);
  }

  /* ---------- Header shrink/shadow (rAF-throttled) ---------- */
  var header = document.querySelector('.header'), ticking = false;
  function onScrollHeader() {
    if (ticking) return; ticking = true;
    requestAnimationFrame(function () {
      ticking = false;
      if (header) header.classList.toggle('is-scrolled', scrollY > 24);
    });
  }
  addEventListener('scroll', onScrollHeader, { passive: true });
  onScrollHeader();

  /* ---------- Ripple + optimistic add feedback ---------- */
  document.addEventListener('pointerdown', function (e) {
    if (reduced) return;
    var btn = e.target.closest('.btn,.card__action,.chip,.toolbar-btn,.icon-btn,.bottom-nav a,.drawer-link,.predictive__item,.active-filter');
    if (!btn || btn.disabled) return;
    var r = btn.getBoundingClientRect(), d = Math.max(r.width, r.height);
    var span = document.createElement('span');
    span.className = 'eco-ripple';
    span.style.width = span.style.height = d + 'px';
    span.style.left = (e.clientX - r.left - d / 2) + 'px';
    span.style.top = (e.clientY - r.top - d / 2) + 'px';
    btn.appendChild(span);
    setTimeout(function () { span.remove(); }, 600);
  }, { passive: true });

  document.addEventListener('click', function (e) {
    var q = e.target.closest('[data-qty],[data-bag-qty]');
    if (q) {
      var out = q.closest('.qty-stepper,.qty-pill') && q.closest('.qty-stepper,.qty-pill').querySelector('input,output');
      if (out) { out.classList.remove('eco-pop'); void out.offsetWidth; out.classList.add('eco-pop'); }
    }
  });

  /* Price pop on variant change */
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-option]')) return;
    setTimeout(function () {
      document.querySelectorAll('.pdp__price [data-price-value]').forEach(function (el) {
        el.classList.remove('eco-pop'); void el.offsetWidth; el.classList.add('eco-pop');
      });
    }, 0);
  });

  /* ---------- Cart / wishlist badge bump ---------- */
  document.querySelectorAll('.cart-count,.wishlist-count').forEach(function (el) {
    new MutationObserver(function () {
      el.classList.remove('eco-bump'); void el.offsetWidth; el.classList.add('eco-bump');
    }).observe(el, { childList: true, characterData: true, subtree: true });
  });

  /* ============================================================
     PDP sticky bar — state machine driver
     ============================================================ */
  var bar = document.querySelector('[data-pdp-sticky]');
  var ctaRow = document.querySelector('.pdp__cta-row');
  if (bar && ctaRow) {
    var visible = false, rafPending = false, keyboardUp = false, baseVVH = 0;
    var endZones = function () {
      return document.querySelectorAll('.footer');
    };
    function blocked() {
      return !!document.querySelector('.drawer.open,.menu-drawer.open,.filter-panel.is-open,[data-filter-panel].is-open,dialog[open]')
        || document.body.classList.contains('drawer-open');
    }
    function compute() {
      rafPending = false;
      var vh = (window.visualViewport ? visualViewport.height : innerHeight);
      var cta = ctaRow.getBoundingClientRect();
      var endTop = Infinity;
      endZones().forEach(function (el) {
        if (el.hidden || el.hasAttribute('data-reco-empty')) return;
        if (!(ctaRow.compareDocumentPosition(el) & Node.DOCUMENT_POSITION_FOLLOWING)) return; /* only zones after the CTA */
        var r = el.getBoundingClientRect();
        if (r.height > 0 && r.top < endTop && r.bottom > 0) endTop = r.top;
      });
      var next = stickyDecide(visible, {
        blocked: blocked(),
        keyboard: keyboardUp && innerWidth < 768, /* no on-screen keyboard on desktop; qty focus must not block the bar */
        ctaBottom: cta.bottom,
        ctaTop: cta.top,
        viewportH: vh,
        endTop: endTop
      });
      if (next === visible) return;
      visible = next;
      bar.classList.toggle('is-visible', visible);
      var focusables = bar.querySelectorAll('button,a,input,[tabindex]');
      if (visible) {
        bar.removeAttribute('aria-hidden');
        if ('inert' in bar) bar.inert = false;
        focusables.forEach(function (el) { el.removeAttribute('tabindex'); });
      } else {
        if (bar.contains(document.activeElement)) document.activeElement.blur();
        bar.setAttribute('aria-hidden', 'true');
        if ('inert' in bar) bar.inert = true;
        focusables.forEach(function (el) { el.setAttribute('tabindex', '-1'); });
      }
    }
    var settleTimer = null;
    function request() {
      clearTimeout(settleTimer); settleTimer = setTimeout(compute, 180); /* trailing settle: final scroll position always evaluated */
      if (rafPending) return; rafPending = true; requestAnimationFrame(compute);
      setTimeout(function () { if (rafPending) compute(); }, 120); /* rAF-stall fallback */
    }

    addEventListener('scroll', request, { passive: true });
    addEventListener('resize', request);
    if (window.visualViewport) {
      baseVVH = visualViewport.height;
      visualViewport.addEventListener('resize', function () {
        /* Keyboard: viewport shrinks a lot while layout height stays */
        keyboardUp = visualViewport.height < Math.min(baseVVH, innerHeight) * 0.78;
        if (!keyboardUp) baseVVH = Math.max(baseVVH, visualViewport.height);
        request();
      });
      visualViewport.addEventListener('scroll', request);
    }
    var textLike = 'textarea,select,[contenteditable="true"],input:not([type="radio"]):not([type="checkbox"]):not([type="button"]):not([type="submit"]):not([type="hidden"])';
    document.addEventListener('focusin', function (e) {
      /* Variant radios are <input> too: tapping a size must not read
         as "keyboard up" and block the bar for the rest of the visit. */
      if (e.target.matches && e.target.matches(textLike) && !bar.contains(e.target)) { keyboardUp = true; request(); }
    });
    document.addEventListener('focusout', function () {
      setTimeout(function () {
        var a = document.activeElement;
        if (!a || !a.matches || !a.matches(textLike)) { keyboardUp = false; request(); }
      }, 60);
    });
    /* Drawer/menu/filter open-close. Narrow targets only: observing
       body subtree re-triggered on the bar's own is-visible toggle
       and every reveal/badge class change. */
    var mo = new MutationObserver(request);
    mo.observe(document.body, { attributes: true, attributeFilter: ['class'] });
    document.querySelectorAll('.drawer,.menu-drawer,[data-filter-panel]').forEach(function (el) {
      mo.observe(el, { attributes: true, attributeFilter: ['class', 'hidden'] });
    });
    /* Sync sticky price/stock/label with main CTA (variant changes) */
    var mainAdd = ctaRow.querySelector('[data-add-btn]');
    var stickyAdd = bar.querySelector('[data-add-btn]');
    var mainBuy = ctaRow.querySelector('[data-buy-btn]');
    var stickyBuy = bar.querySelector('[data-buy-btn]');
    function syncSticky() {
      if (mainAdd && stickyAdd) { stickyAdd.disabled = mainAdd.disabled; var ml = mainAdd.querySelector('[data-add-label]'), sl = stickyAdd.querySelector('[data-add-label]'); if (ml && sl) sl.textContent = ml.textContent; }
      if (mainBuy && stickyBuy) { stickyBuy.disabled = mainBuy.disabled; }
    }
    if (mainAdd) new MutationObserver(syncSticky).observe(mainAdd, { attributes: true, attributeFilter: ['disabled'], childList: true, characterData: true, subtree: true });
    if (mainBuy) new MutationObserver(syncSticky).observe(mainBuy, { attributes: true, attributeFilter: ['disabled'] });
    syncSticky();
    bar.dataset.ecoStickyDriver = 'modern';
    window.__ecoModernSticky = true;
    compute();
    [300, 1000].forEach(function (ms) { setTimeout(compute, ms); }); /* late image/font layout shift */
  }
  }
})();

/* ===== Configurable layer JS: smart header, announcement, grid/list,
   quick view, load more. No libraries; respects reduced motion. ===== */
(function () {
  'use strict';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (cents) {
    var n = Number(cents) || 0;
    try { return new Intl.NumberFormat(document.documentElement.lang || 'en', { style: 'currency', currency: (window.Shopify && Shopify.currency && Shopify.currency.active) || 'BDT', minimumFractionDigits: n % 100 ? 2 : 0, maximumFractionDigits: 2 }).format(n / 100); }
    catch (e) { return (n / 100).toFixed(2); }
  };
  var imgUrl = function (im, w) {
    var u = typeof im === 'string' ? im : (im && (im.src || im.url)) || '';
    if (!u) return '';
    if (u.indexOf('//') === 0) u = 'https:' + u;
    return u + (u.indexOf('?') > -1 ? '&' : '?') + 'width=' + (w || 720);
  };

  /* Smart sticky header: hide scrolling down, show scrolling up / at top.
     Only when section setting = smart; never while a drawer/menu is open. */
  var header = document.querySelector('.header[data-sticky-mode="smart"]');
  if (header) {
    var lastY = window.scrollY, ticking = false;
    window.addEventListener('scroll', function () {
      if (ticking) return; ticking = true;
      requestAnimationFrame(function () {
        var y = window.scrollY;
        var blocked = document.querySelector('.drawer.open,.menu-drawer.open,[data-filter-panel].is-open,dialog[open]');
        if (!blocked) {
          if (y > 160 && y > lastY + 4) document.documentElement.dataset.headerHidden = 'true';
          else if (y < lastY - 4 || y <= 160) delete document.documentElement.dataset.headerHidden;
        }
        lastY = y; ticking = false;
      });
    }, { passive: true });
  }

  /* Dismissible announcement (remembered per text) */
  var ann = document.querySelector('[data-announcement]');
  if (ann) {
    var key = 'eco-ann:' + ann.textContent.trim().slice(0, 80);
    try { if (localStorage.getItem(key)) ann.remove(); } catch (e) {}
    ann.addEventListener('click', function (e) {
      if (e.target.closest('[data-dismiss-announcement]')) {
        try { localStorage.setItem(key, '1'); } catch (err) {}
        ann.remove();
      }
    });
  }

  /* Grid / list toggle (persisted; section default otherwise) */
  function applyView(sec, view) {
    sec.dataset.view = view;
    sec.querySelectorAll('[data-view-btn]').forEach(function (b) {
      b.setAttribute('aria-pressed', String(b.dataset.viewBtn === view));
    });
  }
  document.querySelectorAll('[data-archive]').forEach(function (sec) {
    var saved = null;
    try { saved = localStorage.getItem('eco-archive-view'); } catch (e) {}
    applyView(sec, saved === 'list' || saved === 'grid' ? saved : (sec.dataset.defaultView || 'grid'));
  });
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-view-btn]');
    if (!btn) return;
    var sec = btn.closest('[data-archive]');
    if (!sec) return;
    applyView(sec, btn.dataset.viewBtn);
    try { localStorage.setItem('eco-archive-view', btn.dataset.viewBtn); } catch (err) {}
  });
  /* AJAX archive swap replaces section HTML: re-apply view */
  new MutationObserver(function () {
    if (typeof hybridInitAll === 'function') hybridInitAll();
    document.querySelectorAll('[data-archive]:not([data-view])').forEach(function (sec) {
      var saved = null;
      try { saved = localStorage.getItem('eco-archive-view'); } catch (e) {}
      applyView(sec, saved || sec.dataset.defaultView || 'grid');
    });
  }).observe(document.body, { childList: true, subtree: true });

  /* Hybrid pagination (collection + search archives).
     Best-for-platform flow: the next 2 pages auto-load as the shopper
     scrolls (IntersectionObserver sentinel, 600px lookahead), then a
     Load more button gates every further page so the footer stays
     reachable and the shopper keeps control. Fetches use the Section
     Rendering API (?section_id=) instead of full pages when possible.
     The URL is replaceState'd to the last loaded page (filters/sort
     ride along in paginate.next.url), and page + scroll position are
     kept in sessionStorage: coming back from a product re-loads the
     earlier pages above the current one and restores the exact scroll
     spot (bfcache restores are left to the browser). Skeleton cards
     hold the grid shape while a page loads. Save-Data / 2G shoppers
     skip auto-load and get the button straight away. The button is a
     real link, so no-JS still paginates normally. */
  var hybridStates = [];
  var hybridFirstInit = true;
  var hybridSaveData = !!(navigator.connection &&
    (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType || '')));

  function hybridKey() {
    var u = new URL(location.href);
    u.searchParams.delete('page');
    u.searchParams.delete('section_id');
    return 'eco-archive:' + u.pathname + '?' + u.searchParams.toString();
  }
  function hybridStored(key) {
    try { return JSON.parse(sessionStorage.getItem(key) || 'null'); } catch (e) { return null; }
  }
  function hybridSave(st, fromProduct) {
    try {
      var prev = hybridStored(st.key) || {};
      sessionStorage.setItem(st.key, JSON.stringify({
        page: st.page, y: window.scrollY, ts: Date.now(),
        fromProduct: !!fromProduct, handle: prev.handle || null
      }));
    } catch (e) {}
  }
  function hybridCardKey(el) {
    if (el.dataset && el.dataset.productId) return 'p' + el.dataset.productId;
    var a = el.querySelector && el.querySelector('a[href]');
    return a ? 'u' + a.getAttribute('href') : null;
  }
  function hybridSkeletons(st, prepend) {
    var cols = 2;
    try { cols = getComputedStyle(st.grid).gridTemplateColumns.split(' ').length || 2; } catch (e) {}
    var list = st.sec && st.sec.dataset.view === 'list';
    var n = list ? 3 : Math.min(8, Math.max(2, cols * 2));
    var frag = document.createDocumentFragment();
    for (var i = 0; i < n; i++) {
      var card = document.createElement('div');
      card.className = 'eco-skel-card hybrid-skel';
      card.setAttribute('aria-hidden', 'true');
      card.innerHTML = '<span class="eco-skel"></span><span class="eco-skel eco-skel-line"></span><span class="eco-skel eco-skel-line eco-skel-line--short"></span>';
      frag.appendChild(card);
    }
    if (prepend && st.grid.firstChild) st.grid.insertBefore(frag, st.grid.firstChild);
    else st.grid.appendChild(frag);
    st.grid.setAttribute('aria-busy', 'true');
    return st.grid.querySelectorAll('.hybrid-skel');
  }
  function hybridClearSkeletons(st) {
    st.grid.querySelectorAll('.hybrid-skel').forEach(function (el) { el.remove(); });
    st.grid.removeAttribute('aria-busy');
  }
  function hybridFetch(st, url) {
    if (st.prefetch && st.prefetch.url === url) return st.prefetch.promise;
    var fetchUrl = url;
    var secEl = st.wrap.closest('.shopify-section');
    if (secEl && secEl.id) {
      var u = new URL(url, location.href);
      u.searchParams.set('section_id', secEl.id.replace(/^shopify-section-/, ''));
      fetchUrl = u.pathname + u.search;
    }
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 12000) : null;
    var promise = fetch(fetchUrl, {
      headers: { 'Accept': 'text/html' }, credentials: 'same-origin',
      signal: ctrl ? ctrl.signal : undefined
    }).then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return r.text();
    }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      if (!doc.querySelector('[data-archive-grid]')) throw new Error('no grid');
      return doc;
    }).finally(function () { if (timer) clearTimeout(timer); });
    /* A failed prefetch must not poison the real click: drop the cache. */
    promise.catch(function () { if (st.prefetch && st.prefetch.url === url) st.prefetch = null; });
    st.prefetch = { url: url, promise: promise };
    return promise;
  }
  function hybridGate(st) {
    if (!st.btn) return;
    var gated = st.mode !== 'hybrid' || st.autoLeft <= 0 || st.failures > 0 ||
      typeof IntersectionObserver === 'undefined';
    st.wrap.classList.toggle('is-gated', gated);
    if (!st.loading && !st.failures) st.btn.textContent = st.label;
  }
  function hybridEnd(st, doc) {
    st.nextUrl = null;
    if (st.observer) st.observer.disconnect();
    if (st.btn) st.btn.remove();
    st.btn = null;
    st.wrap.classList.add('is-end');
    var nextCount = doc && doc.querySelector('.load-more-count');
    if (nextCount && st.count) st.count.textContent = nextCount.textContent;
  }
  function hybridAppend(st, doc, prepend) {
    var nextGrid = doc.querySelector('[data-archive-grid]');
    if (!nextGrid) return 0;
    var seen = {};
    st.grid.querySelectorAll(':scope > *').forEach(function (el) {
      var k = hybridCardKey(el); if (k) seen[k] = 1;
    });
    var frag = document.createDocumentFragment();
    var added = 0;
    Array.prototype.forEach.call(nextGrid.children, function (card) {
      var k = hybridCardKey(card);
      if (k && seen[k]) return;
      if (k) seen[k] = 1;
      var node = document.importNode(card, true);
      if (!prepend) node.classList.add('hybrid-new');
      frag.appendChild(node);
      added++;
    });
    if (prepend && st.grid.firstChild) st.grid.insertBefore(frag, st.grid.firstChild);
    else st.grid.appendChild(frag);
    if (window.syncWishlistStates) window.syncWishlistStates(st.grid);
    return added;
  }
  function hybridLoadNext(st, source) {
    if (st.loading || !st.nextUrl || !st.wrap.isConnected) return;
    st.loading = true;
    var url = st.nextUrl;
    hybridSkeletons(st, false);
    if (st.btn) { st.btn.setAttribute('aria-disabled', 'true'); st.btn.textContent = 'Loading…'; }
    hybridFetch(st, url).then(function (doc) {
      if (!st.wrap.isConnected) return;
      hybridClearSkeletons(st);
      hybridAppend(st, doc, false);
      var nextWrap = doc.querySelector('[data-hybrid-pagination]');
      var nextBtn = doc.querySelector('[data-load-more]');
      st.page = nextWrap ? (parseInt(nextWrap.dataset.currentPage, 10) || st.page + 1) : st.page + 1;
      st.failures = 0;
      st.allowNav = false;
      if (source === 'auto' && st.autoLeft > 0) st.autoLeft--;
      var nextCount = doc.querySelector('.load-more-count');
      if (nextCount && st.count) st.count.textContent = nextCount.textContent;
      try { history.replaceState(history.state, '', url); } catch (e) {}
      hybridSave(st, false);
      if (nextBtn && nextBtn.dataset.nextUrl) {
        st.nextUrl = nextBtn.dataset.nextUrl;
        if (st.btn) { st.btn.href = st.nextUrl; st.btn.dataset.nextUrl = st.nextUrl; }
      } else {
        hybridEnd(st, doc);
      }
    }).catch(function () {
      if (!st.wrap.isConnected) return;
      hybridClearSkeletons(st);
      st.failures++;
      st.autoLeft = 0; /* never yank a scrolling shopper to a new page */
      if (st.btn) {
        st.btn.textContent = st.failures >= 2 ? st.label : 'Couldn’t load — try again';
        if (st.failures >= 2) st.allowNav = true; /* last resort: real link */
      }
    }).finally(function () {
      st.loading = false;
      if (st.btn) st.btn.removeAttribute('aria-disabled');
      hybridGate(st);
      /* Short page / tall screen: sentinel may still be in range and
         IntersectionObserver will not re-fire while it stays visible. */
      if (st.autoLeft > 0 && st.nextUrl && st.sentinel && st.wrap.isConnected) {
        requestAnimationFrame(function () {
          if (!st.loading && st.autoLeft > 0 && st.sentinel.getBoundingClientRect().top < window.innerHeight + 600) {
            hybridLoadNext(st, 'auto');
          }
        });
      }
    });
  }
  function hybridRestorePrev(st, isInitial) {
    var stored = hybridStored(st.key);
    var nav = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {};
    var backForward = nav.type === 'back_forward';
    var shopperLoaded = stored && stored.page >= st.page && Date.now() - (stored.ts || 0) < 30 * 60 * 1000;
    /* Direct deep links (shared ?page=20) keep normal pagination;
       only restore when this shopper actually loaded through, came
       back, or landed inside the hybrid auto range. */
    if (!shopperLoaded && !backForward && st.page > 3) return;
    if (st.page - 1 > 12 && !shopperLoaded) return;
    var urls = [];
    for (var p = 1; p < st.page; p++) {
      var u = new URL(location.href);
      u.searchParams.set('page', String(p));
      u.searchParams.delete('section_id');
      urls.push(u.pathname + u.search);
    }
    st.loading = true;
    hybridSkeletons(st, true);
    var docs = new Array(urls.length);
    var chain = Promise.resolve();
    urls.forEach(function (url, i) {
      /* Batches of 3: fast return without hammering the storefront. */
      if (i % 3 === 0) {
        chain = chain.then(function () {
          return Promise.all(urls.slice(i, i + 3).map(function (u2, j) {
            return hybridFetch(st, u2).then(function (doc) { docs[i + j] = doc; });
          }));
        });
      }
    });
    chain.then(function () {
      if (!st.wrap.isConnected) return;
      hybridClearSkeletons(st);
      /* Prepend newest-first so page order ends up 1..N top to bottom. */
      for (var i = docs.length - 1; i >= 0; i--) if (docs[i]) hybridAppend(st, docs[i], true);
      var restoreScroll = isInitial && stored && (backForward || stored.fromProduct) &&
        Date.now() - (stored.ts || 0) < 30 * 60 * 1000;
      if (restoreScroll) {
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            window.scrollTo({ top: stored.y || 0, behavior: 'instant' });
          });
        });
        hybridSave(st, false);
      }
    }).catch(function () {
      if (st.wrap.isConnected) hybridClearSkeletons(st);
    }).finally(function () {
      st.loading = false;
      st.prefetch = null;
      hybridGate(st);
      if (st.autoLeft > 0 && st.nextUrl && st.sentinel && st.wrap.isConnected &&
          st.sentinel.getBoundingClientRect().top < window.innerHeight + 600) {
        hybridLoadNext(st, 'auto');
      }
    });
  }
  function hybridInit(wrap) {
    if (wrap.dataset.hybridInit) return;
    wrap.dataset.hybridInit = '1';
    var sec = wrap.closest('[data-archive]') || document;
    var grid = sec.querySelector('[data-archive-grid]');
    if (!grid) return;
    var btn = wrap.querySelector('[data-load-more]');
    var page = parseInt(wrap.dataset.currentPage, 10) || 1;
    var mode = wrap.dataset.paginationMode || 'hybrid';
    var autoPages = parseInt(wrap.dataset.autoPages, 10) || 2;
    var st = {
      wrap: wrap, sec: sec, grid: grid, btn: btn,
      count: wrap.querySelector('.load-more-count'),
      sentinel: wrap.querySelector('[data-load-sentinel]'),
      label: btn ? btn.textContent.trim() : 'Load more',
      mode: mode, page: page,
      nextUrl: btn ? (btn.dataset.nextUrl || btn.getAttribute('href')) : null,
      autoLeft: (mode === 'hybrid' && !hybridSaveData)
        ? Math.max(0, autoPages - (page - 1)) : 0,
      loading: false, failures: 0, allowNav: false,
      observer: null, prefetch: null, key: hybridKey()
    };
    hybridStates.push(st);
    var isInitial = hybridFirstInit;
    hybridGate(st);
    if (st.sentinel && typeof IntersectionObserver !== 'undefined') {
      st.observer = new IntersectionObserver(function (entries) {
        if (entries.some(function (en) { return en.isIntersecting; }) &&
            st.autoLeft > 0 && !st.loading) {
          hybridLoadNext(st, 'auto');
        }
      }, { rootMargin: '600px 0px' });
      st.observer.observe(st.sentinel);
    }
    if (btn) {
      ['pointerenter', 'focus', 'touchstart'].forEach(function (ev) {
        btn.addEventListener(ev, function () {
          if (st.nextUrl && !st.loading) hybridFetch(st, st.nextUrl).catch(function () {});
        }, { passive: true });
      });
    }
    if (page > 1) hybridRestorePrev(st, isInitial);
    else if (!st.nextUrl) hybridEnd(st, null);
  }
  function hybridInitAll() {
    hybridStates = hybridStates.filter(function (st) {
      if (st.wrap.isConnected) return true;
      if (st.observer) st.observer.disconnect();
      return false;
    });
    document.querySelectorAll('[data-hybrid-pagination]').forEach(hybridInit);
    hybridFirstInit = false;
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-load-more]');
    if (btn) {
      var st = hybridStates.filter(function (s) { return s.btn === btn; })[0];
      if (!st || st.allowNav) return; /* allowNav: let the real link work */
      e.preventDefault();
      hybridLoadNext(st, 'button');
      return;
    }
    /* Remember the exact spot before leaving for a product page. */
    var link = e.target.closest('[data-archive-grid] a[href*="/products/"]');
    if (link && hybridStates.length) {
      var cur = hybridStates.filter(function (s) { return s.wrap.isConnected; })[0];
      if (cur) {
        hybridSave(cur, true);
        try {
          var saved = hybridStored(cur.key) || {};
          var card = link.closest('[data-handle]');
          saved.handle = card ? card.dataset.handle : null;
          sessionStorage.setItem(cur.key, JSON.stringify(saved));
        } catch (err) {}
      }
    }
  });
  var hybridScrollTick = false;
  addEventListener('scroll', function () {
    if (hybridScrollTick) return;
    hybridScrollTick = true;
    requestAnimationFrame(function () {
      hybridScrollTick = false;
      hybridStates.forEach(function (st) {
        if (st.wrap.isConnected && st.page > 1) hybridSave(st, false);
      });
    });
  }, { passive: true });
  addEventListener('pagehide', function () {
    hybridStates.forEach(function (st) {
      if (!st.wrap.isConnected) return;
      var prev = hybridStored(st.key);
      hybridSave(st, !!(prev && prev.fromProduct));
    });
  });
  addEventListener('pageshow', function (e) {
    if (!e.persisted) return; /* bfcache: DOM + scroll already restored */
    hybridStates.forEach(function (st) {
      st.loading = false;
      hybridClearSkeletons(st);
      hybridGate(st);
    });
  });
  hybridInitAll();

  /* Quick view dialog: /products/{handle}.js. Compact bottom sheet on
     mobile, centred modal on desktop. Variant pills inside (no
     "Choose options" detour, no SKU), qty + Add + Order + View in a
     sticky footer so actions are never cut off. */
  var dialog = document.querySelector('[data-quick-view]');
  var panel = dialog && dialog.querySelector('[data-quick-view-panel]');
  var qvCache = {};
  var qvState = null; /* { p, selected: [value per option], variant } */
  function qvClose() { if (dialog && dialog.open) dialog.close(); }
  if (dialog) {
    dialog.addEventListener('click', function (e) {
      if (e.target === dialog || e.target.closest('[data-qv-close]')) qvClose();
    });
  }
  function qvOptions(p) {
    var opts = (p.options || []).map(function (o) {
      return typeof o === 'string' ? { name: o, values: [] } : o;
    });
    /* Fill values from variants when the payload omits them. */
    opts.forEach(function (o, i) {
      if (!o.values || !o.values.length) {
        o.values = [];
        (p.variants || []).forEach(function (v) {
          var val = v['option' + (i + 1)];
          if (val != null && o.values.indexOf(val) === -1) o.values.push(val);
        });
      }
    });
    var onlyDefault = (p.variants || []).length <= 1 &&
      (!opts.length || (opts.length === 1 && opts[0].values.length <= 1));
    return onlyDefault ? [] : opts;
  }
  function qvResolve() {
    var p = qvState.p, sel = qvState.selected;
    qvState.variant = (p.variants || []).filter(function (v) {
      return sel.every(function (val, i) { return v['option' + (i + 1)] === val; });
    })[0] || null;
    return qvState.variant;
  }
  function qvValueAvailable(optIdx, value) {
    /* Disable only values with no available variant at all. A value that
       is merely unavailable with the other current picks stays tappable
       (the combo then shows Out of stock) so shoppers are never trapped
       out of switching back. */
    return (qvState.p.variants || []).some(function (v) {
      return v.available && v['option' + (optIdx + 1)] === value;
    });
  }
  function qvSync() {
    var p = qvState.p, v = qvResolve();
    var price = panel.querySelector('[data-qv-price]');
    if (price) {
      var base = v || (p.variants || [])[0] || {};
      price.innerHTML = money(base.price != null ? base.price : p.price) +
        (base.compare_at_price > base.price ? '<s>' + money(base.compare_at_price) + '</s>' : '');
    }
    var stock = panel.querySelector('[data-qv-stock]');
    if (stock) {
      stock.textContent = v && v.available ? 'In stock' : 'Out of stock';
      stock.classList.toggle('is-out', !(v && v.available));
    }
    panel.querySelectorAll('[data-qv-pill]').forEach(function (pill) {
      var i = Number(pill.dataset.qvOpt), val = pill.dataset.qvValue;
      var isSel = qvState.selected[i] === val;
      pill.classList.toggle('is-selected', isSel);
      pill.setAttribute('aria-pressed', isSel ? 'true' : 'false');
      pill.disabled = !isSel && !qvValueAvailable(i, val);
    });
    panel.querySelectorAll('[data-qv-selected]').forEach(function (el) {
      el.textContent = qvState.selected[Number(el.dataset.qvSelected)] || '';
    });
    var ok = !!(v && v.available);
    var add = panel.querySelector('[data-qv-add]');
    var order = panel.querySelector('[data-qv-order]');
    if (add) { add.disabled = !ok; add.textContent = ok ? 'Add to bag' : 'Out of stock'; }
    if (order) order.disabled = !ok;
    var im = panel.querySelector('[data-qv-img]');
    var vu = imgUrl((v && v.featured_image) || p.featured_image || (p.images && p.images[0]), 720);
    if (im && vu && im.getAttribute('src') !== vu) im.src = vu;
  }
  function renderQV(p) {
    var variants = p.variants || [];
    var first = variants.filter(function (v) { return v.available; })[0] || variants[0] || {};
    var opts = qvOptions(p);
    qvState = {
      p: p,
      selected: opts.map(function (_, i) { return first['option' + (i + 1)]; }),
      variant: first
    };
    var img = imgUrl(first.featured_image || p.featured_image || (p.images && p.images[0]), 720);
    var desc = (p.description || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 220);
    var optsHtml = opts.map(function (o, i) {
      return '<div class="qv__option"><span class="qv__option-label">' + esc(o.name) +
        ': <strong data-qv-selected="' + i + '">' + esc(qvState.selected[i] || '') + '</strong></span>' +
        '<div class="qv__pills" role="group" aria-label="' + esc(o.name) + '">' +
        o.values.map(function (val) {
          return '<button class="qv__pill" type="button" data-qv-pill data-qv-opt="' + i +
            '" data-qv-value="' + esc(val) + '" aria-pressed="false">' + esc(val) + '</button>';
        }).join('') + '</div></div>';
    }).join('');
    panel.innerHTML =
      '<button class="qv__close" type="button" data-qv-close aria-label="Close quick view">×</button>' +
      '<div class="qv__scroll"><div class="qv">' +
      '<div class="qv__media">' + (img ? '<img data-qv-img src="' + esc(img) + '" alt="' + esc(p.title) + '" width="720" height="960">' : '<span class="qv__noimg" aria-hidden="true"></span>') + '</div>' +
      '<div class="qv__head"><h2>' + esc(p.title) + '</h2>' +
      '<p class="qv__price" data-qv-price></p>' +
      '<p class="qv__stock" data-qv-stock></p>' +
      (desc ? '<p class="qv__desc">' + esc(desc) + '</p>' : '') + '</div>' +
      (optsHtml ? '<div class="qv__options">' + optsHtml + '</div>' : '') +
      '</div></div>' +
      '<div class="qv__actions">' +
      '<div class="qv__row"><span class="qv__qty"><button type="button" data-qv-qty="-1" aria-label="Decrease quantity">−</button>' +
      '<input data-qv-qty-input type="number" inputmode="numeric" min="1" max="99" value="1" aria-label="Quantity">' +
      '<button type="button" data-qv-qty="1" aria-label="Increase quantity">+</button></span>' +
      '<button class="btn btn--outline qv__add" type="button" data-qv-add>Add to bag</button>' +
      '<button class="btn btn--black qv__order" type="button" data-qv-order>Order now</button></div>' +
      '<a class="qv__full" href="/products/' + esc(p.handle) + '">View full details</a>' +
      '</div>';
    panel.dataset.qvHandle = p.handle;
    qvSync();
  }
  function qvAddToCart(goCheckout, btn) {
    if (!qvState || !qvState.variant || !qvState.variant.available) return;
    var qtyInput = panel.querySelector('[data-qv-qty-input]');
    var qty = Math.min(99, Math.max(1, parseInt(qtyInput && qtyInput.value) || 1));
    var add = panel.querySelector('[data-qv-add]');
    var order = panel.querySelector('[data-qv-order]');
    var label = btn.textContent;
    [add, order].forEach(function (b) { if (b) b.disabled = true; });
    btn.textContent = goCheckout ? 'Ordering…' : 'Adding…';
    fetch('/cart/add.js', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ id: qvState.variant.id, quantity: qty }) })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); })
      .then(function () {
        if (goCheckout) { location.href = '/checkout'; return; }
        btn.textContent = 'Added ✓';
        document.querySelectorAll('.cart-count').forEach(function (b) { b.hidden = false; b.textContent = String((parseInt(b.textContent) || 0) + qty); });
        setTimeout(qvClose, 650);
      })
      .catch(function () {
        btn.textContent = label;
        [add, order].forEach(function (b) { if (b) b.disabled = false; });
      });
  }
  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-quick-view-open]');
    if (open && dialog && panel) {
      e.preventDefault();
      var handle = open.dataset.quickViewOpen;
      panel.innerHTML = '<button class="qv__close" type="button" data-qv-close aria-label="Close quick view">×</button>' +
        '<div class="qv__scroll"><div class="qv__skel" aria-hidden="true"><span class="eco-skel"></span><span class="eco-skel eco-skel-line"></span><span class="eco-skel eco-skel-line eco-skel-line--short"></span></div></div>';
      if (!dialog.open) dialog.showModal();
      var done = function (p) { renderQV(p); };
      if (qvCache[handle]) { done(qvCache[handle]); return; }
      fetch('/products/' + encodeURIComponent(handle) + '.js')
        .then(function (r) { if (!r.ok) throw 0; return r.json(); })
        .then(function (p) { qvCache[handle] = p; done(p); })
        .catch(function () {
          panel.innerHTML = '<button class="qv__close" type="button" data-qv-close aria-label="Close quick view">×</button>' +
            '<div class="qv__scroll"><p class="qv__error">Could not load this product. <a href="/products/' + esc(handle) + '">View product</a></p></div>';
        });
      return;
    }
    if (!panel) return;
    var pill = e.target.closest('[data-qv-pill]');
    if (pill && !pill.disabled && qvState) {
      qvState.selected[Number(pill.dataset.qvOpt)] = pill.dataset.qvValue;
      qvSync();
      return;
    }
    var qtyBtn = e.target.closest('[data-qv-qty]');
    if (qtyBtn) {
      var input = panel.querySelector('[data-qv-qty-input]');
      if (input) input.value = Math.min(99, Math.max(1, (parseInt(input.value) || 1) + Number(qtyBtn.dataset.qvQty)));
      return;
    }
    var add = e.target.closest('[data-qv-add]');
    if (add && !add.disabled) { qvAddToCart(false, add); return; }
    var order = e.target.closest('[data-qv-order]');
    if (order && !order.disabled) qvAddToCart(true, order);
  });
})();
