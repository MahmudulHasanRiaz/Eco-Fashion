(function () {
  'use strict';
  var drawer = document.getElementById('eco-cart-drawer');
  var menu = document.getElementById('eco-mobile-menu');
  var scrim = document.getElementById('eco-scrim');
  var toast = document.getElementById('eco-toast');
  var searchRow = document.getElementById('eco-search-row');
  function lock(on) { document.documentElement.style.overflow = on ? 'hidden' : ''; }
  function showToast(msg) {
    if (!toast) return;
    toast.innerHTML = '<svg class="eco-ic" viewBox="0 0 24 24" width="15" height="15" style="width:15px;height:15px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/></svg><span></span>'; toast.querySelector('span').textContent = msg; toast.hidden = false;
    setTimeout(function () { toast.hidden = true; }, 2600);
  }
  /* ---- AJAX core: tolerant parse + timeout + stale-nonce recovery.
     Live failure mode: page-cache HTML carries a nonce older than its
     12-24h life (or minted for another session); check_ajax_referer
     then dies with a plain "-1" 403, r.json() threw, and quick-add
     silently reverted forever until the cache purged. Now: parse
     tolerantly (a PHP notice printed before the JSON must not make a
     successful add look failed), time out a hung request so the busy
     latch always clears, and on a nonce failure fetch a fresh nonce
     and retry ONCE with the same body (same eco_idem token, so a
     request that did land server-side stays idempotent). ---- */
  if (!window.ecoFashion) window.ecoFashion = { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '' };
  function ecoAjaxUrl() { return window.ecoFashion.ajaxUrl || '/wp-admin/admin-ajax.php'; }
  function ecoParseJson(r) {
    return r.text().then(function (t) {
      var j = null;
      try { j = JSON.parse(t); } catch (e) {
        var m = t && t.match(/\{[\s\S]*\}/);
        if (m) { try { j = JSON.parse(m[0]); } catch (e2) { j = null; } }
      }
      if (j && typeof j === 'object') return j;
      var err = new Error('eco-bad-response');
      err.ecoStatus = r.status;
      throw err;
    });
  }
  function ecoFetchJson(url, opts) {
    opts = opts || {};
    var timer = null;
    if (window.AbortController && !opts.signal) {
      var ctl = new AbortController();
      opts.signal = ctl.signal;
      timer = setTimeout(function () { ctl.abort(); }, 15000);
    }
    return fetch(url, opts).then(function (r) {
      if (timer) clearTimeout(timer);
      return ecoParseJson(r);
    }, function (e) {
      if (timer) clearTimeout(timer);
      throw e;
    });
  }
  var ecoNonceRefresh = null;
  function ecoRefreshNonce() {
    if (ecoNonceRefresh) return ecoNonceRefresh;
    var url = ecoAjaxUrl() + '?action=eco_fashion_fresh_nonce&_=' + Date.now();
    ecoNonceRefresh = ecoFetchJson(url, { method: 'GET', credentials: 'same-origin', cache: 'no-store' })
      .then(function (res) {
        ecoNonceRefresh = null;
        if (res && res.success && res.data && res.data.nonce) {
          window.ecoFashion.nonce = res.data.nonce;
          return res.data.nonce;
        }
        throw new Error('eco-nonce');
      }, function (e) { ecoNonceRefresh = null; throw e; });
    return ecoNonceRefresh;
  }
  function ecoIsNonceFailure(err, res) {
    if (res && !res.success && res.data && res.data.code === 'bad_nonce') return true;
    return !!(err && (err.ecoStatus === 403 || err.ecoStatus === 401));
  }
  /* makeBody(nonce) must return a fresh FormData/URLSearchParams each
     call, capturing any idempotency token outside so the retry reuses it. */
  function ecoAjaxPost(makeBody) {
    function attempt() {
      return ecoFetchJson(ecoAjaxUrl(), {
        method: 'POST', body: makeBody(window.ecoFashion.nonce || ''), credentials: 'same-origin'
      });
    }
    return attempt().then(function (res) {
      if (ecoIsNonceFailure(null, res)) return ecoRefreshNonce().then(attempt);
      return res;
    }, function (err) {
      if (ecoIsNonceFailure(err, null)) return ecoRefreshNonce().then(attempt);
      throw err;
    });
  }
  function ecoAjaxGet(action, params) {
    function attempt() {
      var q = 'action=' + encodeURIComponent(action) +
        '&nonce=' + encodeURIComponent(window.ecoFashion.nonce || '');
      Object.keys(params || {}).forEach(function (k) {
        q += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
      });
      return ecoFetchJson(ecoAjaxUrl() + '?' + q, { credentials: 'same-origin' });
    }
    return attempt().then(function (res) {
      if (ecoIsNonceFailure(null, res)) return ecoRefreshNonce().then(attempt);
      return res;
    }, function (err) {
      if (ecoIsNonceFailure(err, null)) return ecoRefreshNonce().then(attempt);
      throw err;
    });
  }
  window.ecoFetchJson = ecoFetchJson;
  window.ecoRefreshNonce = ecoRefreshNonce;
  window.ecoAjaxPost = ecoAjaxPost;
  window.ecoAjaxGet = ecoAjaxGet;
  /* bfcache restore keeps dataset latches from the previous life of
     the page: a button tapped before navigating away would stay
     ecoBusy forever. Clear every latch on persisted pageshow. */
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    document.querySelectorAll('[data-eco-quick-add],[data-eco-remove],[data-eco-qty]').forEach(function (el) {
      delete el.dataset.ecoBusy;
    });
    document.querySelectorAll('.eco-bag-row').forEach(function (row) { delete row.dataset.ecoBusy; });
  });
  /* v1.18.7 perceived speed: a drawer/bottom-nav tap must react in
     the same frame — pending state on the link, drawer closes
     immediately (it used to stay frozen open until unload, which
     read as a hang), page fades under the progress bar. Prefetch
     starts on pointerdown (before click) and, on drawer open, for
     the visible destinations at idle. Save-Data/2g: no prefetch. */
  var ecoConn = navigator.connection || {};
  var ecoSaveData = !!ecoConn.saveData || /(^|-)2g$/.test(ecoConn.effectiveType || '');
  var ecoPrefetched = {};
  var ecoSkipNav = /\/(cart|checkout|my-account|wp-admin|wp-login)\b|\b(add-to-cart|logout|remove_item)\b/;
  function ecoNavUrl(a) {
    if (!a || !a.href || a.target === '_blank' || a.hasAttribute('download')) return null;
    if (a.hasAttribute('data-eco-cart') || a.hasAttribute('data-eco-no-speculate')) return null;
    var u; try { u = new URL(a.href, location.href); } catch (e) { return null; }
    if (u.origin !== location.origin || ecoSkipNav.test(u.pathname + u.search)) return null;
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return null;
    return u;
  }
  function ecoPrefetch(u) {
    if (ecoSaveData || !u || ecoPrefetched[u.href]) return;
    ecoPrefetched[u.href] = 1;
    var l = document.createElement('link');
    l.rel = 'prefetch'; l.href = u.href; l.as = 'document';
    document.head.appendChild(l);
  }
  function ecoPrefetchDrawer() {
    if (ecoSaveData || !menu) return;
    var links = menu.querySelectorAll('.eco-drawer-menu__nav a[href]');
    var queue = [];
    links.forEach(function (a) { var u = ecoNavUrl(a); if (u && !ecoPrefetched[u.href]) queue.push(u); });
    queue = queue.slice(0, 10);
    var step = function () {
      var u = queue.shift(); if (!u) return;
      ecoPrefetch(u); setTimeout(step, 140);
    };
    if (window.requestIdleCallback) requestIdleCallback(step, { timeout: 600 });
    else setTimeout(step, 60);
  }
  document.addEventListener('pointerdown', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (a) ecoPrefetch(ecoNavUrl(a));
  }, { passive: true, capture: true });
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('.eco-drawer-menu a[href],.eco-bottom-nav a[href]');
    if (!a) return;
    var u = ecoNavUrl(a);
    if (!u) return;
    a.classList.add('is-nav-pending');
    a.setAttribute('aria-busy', 'true');
    document.documentElement.classList.add('is-nav-leaving');
    closeMenu();
  }, true);
  window.addEventListener('pageshow', function () {
    document.documentElement.classList.remove('is-nav-leaving');
    document.querySelectorAll('.is-nav-pending').forEach(function (a) {
      a.classList.remove('is-nav-pending'); a.removeAttribute('aria-busy');
    });
  });
  function openMenu() { if (menu) menu.hidden = false; if (scrim) scrim.hidden = false; lock(true); document.querySelectorAll('[data-eco-menu]').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); }); var c = menu && menu.querySelector('[data-eco-menu-close]'); if (c) c.focus(); ecoPrefetchDrawer(); }
  function closeMenu() { var wasOpen = menu && !menu.hidden && menu.contains(document.activeElement); if (menu) menu.hidden = true; if (scrim) scrim.hidden = true; if (!drawer || drawer.hidden) lock(false); document.querySelectorAll('[data-eco-menu]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); }); if (wasOpen) { var b = document.querySelector('[data-eco-menu]'); if (b) b.focus(); } }
  // On the cart page the list/totals behind the drawer go stale when
  // the bag changes in the drawer (incl. cross-sell adds): reload
  // once the drawer closes so the page always shows the real bag.
  var ecoCartDirty = false;
  window.ecoMarkCartDirty = function () {
    if (document.body.classList.contains('woocommerce-cart')) ecoCartDirty = true;
  };
  function openCart() { closeMenu(); if (drawer) drawer.hidden = false; lock(true); }
  function closeCart() {
    if (drawer) drawer.hidden = true; lock(false);
    if (ecoCartDirty) { ecoCartDirty = false; window.location.reload(); }
  }
  document.querySelectorAll('[data-eco-cart]').forEach(function (b) { b.addEventListener('click', openCart); });
  document.querySelectorAll('[data-eco-close]').forEach(function (b) { b.addEventListener('click', closeCart); });
  document.querySelectorAll('[data-eco-menu]').forEach(function (b) { b.addEventListener('click', openMenu); });
  document.querySelectorAll('[data-eco-menu-close]').forEach(function (b) { b.addEventListener('click', closeMenu); });
  if (scrim) scrim.addEventListener('click', closeMenu);
  document.querySelectorAll('[data-eco-search]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!searchRow) return;
      searchRow.hidden = !searchRow.hidden;
      if (!searchRow.hidden) { var i = searchRow.querySelector('input[type="search"]'); if (i) i.focus(); }
    });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeCart(); closeMenu(); } });

  // Theme toggle (drawer), persisted.
  function paintTheme() {
    var cur = document.documentElement.dataset.theme || 'light';
    document.querySelectorAll('[data-eco-theme]').forEach(function (b) {
      b.classList.toggle('is-on', b.getAttribute('data-eco-theme') === cur);
    });
  }
  document.querySelectorAll('[data-eco-theme]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-eco-theme');
      document.documentElement.dataset.theme = t;
      try { localStorage.setItem('eco-theme', t); } catch (e) {}
      paintTheme();
    });
  });
  paintTheme();

  // Card Add state is derived from the bag, never latched: a ✓ set by
  // quick-add must clear when the item leaves the bag (drawer remove /
  // qty to zero / cart page / fragment refresh), and a product already
  // in the bag on page load shows ✓. The drawer body is server-rendered
  // and replaced on every bag change, so syncing from its rows (plus a
  // MutationObserver for replacements by other scripts) covers all paths.
  /* Swap only the plus/check glyph, never the pebble background shape:
     replacing span.innerHTML wholesale deleted .eco-pebble__bg on
     every page load (syncCardAddState runs unconditionally). */
  function paintPebble(btn, added) {
    var s = btn.querySelector('span');
    if (!s) return;
    var bg = s.querySelector('.eco-pebble__bg');
    s.innerHTML = (bg ? bg.outerHTML : '') + (added
      ? '<svg class="eco-ic" viewBox="0 0 24 24" width="10" height="10" style="width:10px;height:10px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>'
      : '<svg class="eco-ic" viewBox="0 0 24 24" width="10" height="10" style="width:10px;height:10px" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg>');
  }
  function syncCardAddState() {
    var inBag = {};
    document.querySelectorAll('.eco-bag-row[data-product-id]').forEach(function (row) {
      inBag[row.getAttribute('data-product-id')] = true;
    });
    document.querySelectorAll('[data-eco-quick-add]').forEach(function (btn) {
      if (!btn.dataset.ecoAddLabel) btn.dataset.ecoAddLabel = btn.getAttribute('aria-label') || 'Add to bag';
      var added = !!inBag[btn.getAttribute('data-eco-quick-add')];
      btn.classList.toggle('is-added', added);
      if (btn.classList.contains('eco-rec-add')) {
        // Text button: swap Add to bag / Added, never clobber to '+'.
        btn.textContent = added
          ? (btn.getAttribute('data-label-added-text') || 'Added')
          : (btn.getAttribute('data-label-add-text') || 'Add to bag');
      } else {
        paintPebble(btn, added);
      }
      btn.setAttribute('aria-label', added ? 'Added to bag' : btn.dataset.ecoAddLabel);
    });
  }
  window.ecoSyncCardAddState = syncCardAddState;
  var bagBody = document.querySelector('.eco-bag-body');
  if (bagBody && window.MutationObserver) {
    /* v1.8.1: rAF-throttle + re-entry guard — a bag innerHTML swap
       fires a mutation batch; sync/paint once per frame, never nested. */
    var bagTick = false, bagSyncing = false;
    new MutationObserver(function () {
      if (bagTick || bagSyncing) return;
      bagTick = true;
      requestAnimationFrame(function () {
        bagTick = false;
        if (bagSyncing) return;
        bagSyncing = true;
        try { syncCardAddState(); paint(); } finally { bagSyncing = false; }
      });
    }).observe(bagBody, { childList: true, subtree: true });
  }
  syncCardAddState();

  // Pebble quick-add (capture-phase delegation: works in Woo loop
  // too, and no card/media-link handler can swallow the tap first.
  // The pebble is a native add-to-cart link, so if this script never
  // runs the plus still adds via Woo's own handler.)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-eco-quick-add]');
    if (!btn || btn.dataset.ecoBusy) return;
    e.preventDefault(); e.stopPropagation(); btn.dataset.ecoBusy = '1';
    /* Optimistic (v1.8.4): mark added, bump count, open drawer with a
       skeleton row instantly; server body replaces it, failure reverts. */
    var wasAdded = btn.classList.contains('is-added');
    var countEls = document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge');
    var prevCount = countEls.length ? parseInt(countEls[0].textContent, 10) || 0 : 0;
    btn.classList.add('is-added');
    if (btn.classList.contains('eco-rec-add')) btn.textContent = btn.getAttribute('data-label-added-text') || 'Added ✓';
    else paintPebble(btn, true);
    if (!wasAdded) countEls.forEach(function (el) { el.textContent = prevCount + 1; el.classList.remove('is-empty'); });
    var skel = null;
    var bb0 = document.querySelector('.eco-bag-body');
    if (bb0 && !wasAdded) {
      skel = document.createElement('div');
      skel.className = 'eco-skel-row'; skel.setAttribute('aria-hidden', 'true');
      skel.innerHTML = '<span class="eco-skel eco-skel--thumb"></span><span class="eco-skel-lines"><span class="eco-skel"></span><span class="eco-skel"></span></span>';
      var scroll0 = bb0.querySelector('.eco-bag-scroll') || bb0;
      var list0 = scroll0.querySelector('ul') || scroll0;
      list0.insertBefore(skel, list0.firstChild);
      setTimeout(function () { if (skel && skel.parentNode) skel.parentNode.removeChild(skel); }, 8000);
    }
    openCart();
    function revertAdd() {
      if (skel && skel.parentNode) skel.parentNode.removeChild(skel);
      if (!wasAdded) {
        btn.classList.remove('is-added');
        if (btn.classList.contains('eco-rec-add')) btn.textContent = btn.getAttribute('data-label-add-text') || 'Add to bag';
        else paintPebble(btn, false);
        countEls.forEach(function (el) { el.textContent = prevCount; el.classList.toggle('is-empty', !prevCount); });
      }
    }
    var productId = btn.getAttribute('data-eco-quick-add');
    var idem = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random();
    ecoAjaxPost(function (nonce) {
      var body = new FormData();
      body.append('action', 'eco_fashion_quick_add');
      body.append('nonce', nonce);
      body.append('product_id', productId);
      body.append('eco_idem', idem);
      return body;
    }).then(function (res) {
      if (res && res.success) {
        var data = res.data || {};
        btn.classList.add('is-added');
        if (btn.classList.contains('eco-rec-add')) btn.textContent = btn.getAttribute('data-label-added-text') || 'Added';
        else paintPebble(btn, true);
        window.ecoMarkCartDirty();
        if (typeof data.count !== 'undefined') {
          document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) { el.textContent = data.count; el.classList.toggle('is-empty', !data.count); });
        }
        var bb = document.querySelector('.eco-bag-body');
        if (bb && data.body) bb.innerHTML = data.body;
        openCart(); showToast('Added to bag');
      } else if (res && res.data && res.data.redirect) {
        revertAdd();
        window.location.href = res.data.redirect;
      } else {
        revertAdd(); closeCart();
        showToast((res && res.data && res.data.message) || 'Could not add to bag');
      }
    }).catch(function () { revertAdd(); closeCart(); showToast('Could not add to bag — try again'); }).then(function(){ delete btn.dataset.ecoBusy; });
  }, true);

  /* Variable-product plus (data-eco-sheet) is owned by parity-final.js;
     if that layer failed to load, the tap must not die silently —
     fall through to the product page (the anchor href). */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-eco-sheet]');
    if (!b || window.ecoOpenSheet) return;
    e.preventDefault();
    if (b.href) window.location.href = b.href;
  }, true);

  // Device-local wishlist hearts.
  var KEY = 'eco-fashion-wishlist';
  function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
  function paint() {
    var list = load();
    document.querySelectorAll('[data-eco-wishlist]').forEach(function (b) {
      b.classList.toggle('is-on', list.indexOf(b.getAttribute('data-eco-wishlist')) !== -1);
    });
    document.querySelectorAll('[data-eco-wishlist-count]').forEach(function (el) {
      el.textContent = list.length; el.hidden = !list.length;
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-eco-wishlist]');
    if (!b) return;
    e.preventDefault();
    var id = b.getAttribute('data-eco-wishlist');
    var list = load(); var i = list.indexOf(id);
    if (i === -1) list.push(id); else list.splice(i, 1);
    try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (err) {}
    paint();
  });
  paint();
  if (window.jQuery) jQuery(document.body).on('added_to_cart', function (e, fragments) {
    window.ecoMarkCartDirty();
    var bb = document.querySelector('.eco-bag-body');
    if (fragments && fragments['.eco-bag-body']) { if (bb) bb.innerHTML = fragments['.eco-bag-body'].replace(/^<div class="eco-bag-body">|<\/div>$/g, ''); openCart(); return; }
    ecoAjaxPost(function (nonce) {
      var body = new FormData();
      body.append('action', 'eco_fashion_bag_refresh');
      body.append('nonce', nonce);
      return body;
    })
      .then(function (res) { if (res && res.success && bb && res.data) bb.innerHTML = res.data.body; openCart(); })
      .catch(openCart);
  });

  // Reviews autoplay (pause on interaction / reduced motion).
  var rail = document.querySelector('[data-eco-reviews]');
  if (rail && rail.children.length > 3 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var paused = false;
    ['pointerdown', 'mouseenter', 'focusin'].forEach(function (ev) { rail.addEventListener(ev, function () { paused = true; }); });
    rail.addEventListener('mouseleave', function () { paused = false; });
    setInterval(function () {
      if (paused || document.hidden) return;
      var w = rail.children[0].offsetWidth + 12;
      if (rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 8) rail.scrollTo({ left: 0, behavior: 'smooth' });
      else rail.scrollBy({ left: w, behavior: 'smooth' });
    }, 5000);
  }
})();
/* Parity round JS */
(function(){
'use strict';
document.querySelectorAll('[data-eco-theme-toggle]').forEach(function(tgl){tgl.addEventListener('click',function(){var t=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=t;try{localStorage.setItem('eco-theme',t);}catch(e){}});});
var hero=document.querySelector('[data-eco-hero]');
if(hero){var slides=[['Wear it your way',''],['New season, made for you','']];var h1=hero.querySelector('h1');var dots=hero.querySelectorAll('[data-eco-slide]');var idx=0,paused=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
function go(i){idx=i;if(h1&&i>0)h1.textContent=slides[i][0];if(h1&&i===0)h1.textContent=hero.dataset.title||slides[0][0];dots.forEach(function(d,j){d.classList.toggle('is-on',j===i);});}
if(h1)hero.dataset.title=h1.textContent;
dots.forEach(function(d){d.addEventListener('click',function(){go(+d.getAttribute('data-eco-slide'));});});
var pb=hero.querySelector('[data-eco-hero-pause]');if(pb)pb.addEventListener('click',function(){paused=!paused;pb.innerHTML=paused?'<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 5a2 2 0 0 1 3.008-1.728l11.997 6.998a2 2 0 0 1 .003 3.458l-12 7A2 2 0 0 1 5 19z"/></svg>':'<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="14" y="3" width="5" height="18" rx="1"/><rect x="5" y="3" width="5" height="18" rx="1"/></svg>';});
setInterval(function(){if(!paused&&!document.hidden)go((idx+1)%2);},5000);}
document.querySelectorAll('[data-eco-rail]').forEach(function(b){b.addEventListener('click',function(){var tr=document.querySelector('[data-eco-rail-track]');if(tr)tr.scrollBy({left:(+b.getAttribute('data-eco-rail'))*tr.clientWidth*0.8,behavior:'smooth'});});});
// PDP size pills + qty stepper + order now
/* Colour attribute = image + name chip (Next ColourChip parity);
   other attributes stay plain pills. Chip photo = that colour's own
   variation image from Woo's data-product_variations; no own photo =
   hex/multi block, unknown name = initial. Compact 40px. */
var ECO_SWATCH={black:'#171717',white:'#ffffff',offwhite:'#faf7f0',ivory:'#fffff0',cream:'#fffdd0',beige:'#e8dcc3',brown:'#7c4a2d',chocolate:'#4b2e2b',tan:'#d2b48c',khaki:'#b8a888',olive:'#6b7c3f',green:'#1e7d46',emerald:'#0f7a5c',teal:'#0f766e',mint:'#a7e8c9',sage:'#9caf88',blue:'#2563eb',navy:'#1e2a5a',sky:'#7dd3fc','sky blue':'#7dd3fc',denim:'#3b5b8c',turquoise:'#2bb3a3',purple:'#7c3aed',lavender:'#c4b5fd',violet:'#8b5cf6',pink:'#f472b6','hot pink':'#ec4899',magenta:'#d946ef',red:'#dc2626',maroon:'#7f1d2d',burgundy:'#800020',wine:'#722f37',orange:'#f97316',coral:'#ff7f50',peach:'#ffdab9',yellow:'#facc15',mustard:'#d4a017',gold:'#c9a227',golden:'#daa520',silver:'#c0c0c0',grey:'#8a8a8a',gray:'#8a8a8a',charcoal:'#36454f',ash:'#b2beb5','light blue':'#7dd3fc','dark blue':'#1e3a8a','light green':'#86efac','dark green':'#14532d','light pink':'#fbcfe8','dark red':'#991b1b','light grey':'#d4d4d8','light gray':'#d4d4d8','dark grey':'#52525b','dark gray':'#52525b','baby pink':'#f9a8d4','royal blue':'#1d4ed8','bottle green':'#064e3b','off white':'#faf7f0'};
function ecoSwatch(name){var k=String(name||'').trim().toLowerCase().replace(/[-_]+/g,' ').replace(/\s+/g,' ');if(ECO_SWATCH[k])return ECO_SWATCH[k];var w=k.split(' ');for(var i=w.length-1;i>=0;i--){if(ECO_SWATCH[w[i]])return ECO_SWATCH[w[i]];}return '';}
document.querySelectorAll('form.variations_form select, form.cart table.variations select').forEach(function(sel){
 var wrap=document.createElement('div');wrap.className='eco-size-pills';
 var attrName=(sel.getAttribute('data-attribute_name')||sel.name||'').replace(/^attribute_/,'');
 var row=sel.closest('tr');var labelEl=row?row.querySelector('th label, th'):null;
 var baseLabel=labelEl?labelEl.textContent.trim().replace(/:$/,''):'';
 var isColour=/^(pa_)?colou?r$/i.test(attrName)||/^colou?r$/i.test(baseLabel);
 var form=sel.closest('form');var variations=[];
 if(isColour&&form){try{variations=JSON.parse(form.getAttribute('data-product_variations')||'[]')||[];}catch(e){variations=[];}}
 var parentImg=form&&form.closest('.eco-pdp')?form.closest('.eco-pdp').querySelector('[data-eco-gallery-img]'):null;
 function colourImage(value){for(var i=0;i<variations.length;i++){var v=variations[i];if(v.attributes&&v.attributes['attribute_'+attrName]===value&&v.image&&(v.image.thumb_src||v.image.src)){var src=v.image.thumb_src||v.image.src;if(parentImg&&v.image.src&&parentImg.src===v.image.src)continue;return src;}}return '';}
 function paintLabel(){if(labelEl&&baseLabel){var on=wrap.querySelector('.eco-size-pill.is-on');labelEl.textContent=baseLabel+(on?': '+(on.dataset.label||on.textContent.trim()):'');}}
 Array.prototype.forEach.call(sel.options,function(o){if(!o.value)return;var b=document.createElement('button');b.type='button';b.dataset.value=o.value;b.dataset.label=o.textContent.trim();
 b.className='eco-size-pill'+(sel.value===o.value?' is-on':'');b.setAttribute('aria-pressed',sel.value===o.value?'true':'false');
 if(isColour){b.classList.add('eco-colour-chip');b.setAttribute('aria-label','Colour '+o.textContent.trim());b.title=o.textContent.trim();
  var img=colourImage(o.value);var face;
  if(img){face=document.createElement('img');face.className='eco-colour-chip__face';face.src=img;face.alt='';face.loading='lazy';face.decoding='async';}
  else{face=document.createElement('span');face.className='eco-colour-chip__face';face.setAttribute('aria-hidden','true');
   if(/^multi/i.test(o.textContent.trim()))face.style.background='conic-gradient(#dc2626,#facc15,#1e7d46,#2563eb,#7c3aed,#dc2626)';
   else if(ecoSwatch(o.textContent))face.style.background=ecoSwatch(o.textContent);
   else{face.classList.add('eco-colour-chip__face--initial');face.textContent=o.textContent.trim().slice(0,1).toUpperCase();}}
  var name=document.createElement('span');name.className='eco-colour-chip__name';name.textContent=o.textContent.trim();
  var check=document.createElement('span');check.className='eco-colour-chip__check';check.setAttribute('aria-hidden','true');
  check.innerHTML='<svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
  b.appendChild(face);b.appendChild(name);b.appendChild(check);
 }else{b.textContent=o.textContent;}
 b.addEventListener('click',function(){if(b.disabled)return;sel.value=o.value;sel.dispatchEvent(new Event('change',{bubbles:true}));wrap.querySelectorAll('.eco-size-pill').forEach(function(x){x.classList.remove('is-on');x.setAttribute('aria-pressed','false');});b.classList.add('is-on');b.setAttribute('aria-pressed','true');paintLabel();});wrap.appendChild(b);});
 sel.style.display='none';sel.parentNode.appendChild(wrap);paintLabel();
 sel.addEventListener('change',function(){wrap.querySelectorAll('.eco-size-pill').forEach(function(x){var on=x.dataset.value===sel.value;x.classList.toggle('is-on',on);x.setAttribute('aria-pressed',on?'true':'false');});paintLabel();});});
document.querySelectorAll('div.product form.cart .quantity').forEach(function(q){var input=q.querySelector('.qty');if(!input)return;
 [['<svg class="eco-ic" viewBox="0 0 24 24" width="13" height="13" style="width:13px;height:13px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/></svg>',-1,'Decrease quantity'],['<svg class="eco-ic" viewBox="0 0 24 24" width="13" height="13" style="width:13px;height:13px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg>',1,'Increase quantity']].forEach(function(cfg,i){var b=document.createElement('button');b.type='button';b.className='eco-qty-btn';b.innerHTML=cfg[0];b.setAttribute('aria-label',cfg[2]);
 b.addEventListener('click',function(){input.value=Math.max(1,(+input.value||1)+cfg[1]);input.dispatchEvent(new Event('change',{bubbles:true}));});
 if(i===0)q.insertBefore(b,input);else q.appendChild(b);});});
var addBtn=document.querySelector('.single_add_to_cart_button');if(addBtn&&!addBtn.querySelector('.eco-ic'))addBtn.insertAdjacentHTML('afterbegin','<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/></svg>');
if(addBtn&&addBtn.form&&!document.querySelector('[data-eco-order-now]')){var on=document.createElement('button');on.type='submit';on.name='eco_order_now';on.value='1';on.className='eco-order-now';on.textContent='Order now';
 addBtn.form.appendChild(on);}
// Bag qty pill / remove (delegation, fragment-safe)
document.addEventListener('click',function(e){
 var qb=e.target.closest('[data-eco-qty]'),rb=e.target.closest('[data-eco-remove]');
 if(!qb&&!rb)return;var row=e.target.closest('.eco-bag-row');if(!row||row.dataset.ecoBusy)return;
 row.dataset.ecoBusy='1';
 var qtySpan=row.querySelector('.eco-qty-pill span');
 var cur=parseInt((qtySpan||{}).textContent||'1',10);
 var qty=rb?0:Math.max(0,cur+(+qb.getAttribute('data-eco-qty')));
 /* Optimistic: number + row state change on tap, server confirms. */
 if(qtySpan&&qty>0){qtySpan.textContent=qty;qtySpan.classList.remove('is-qty-bump');void qtySpan.offsetWidth;qtySpan.classList.add('is-qty-bump');}
 row.classList.add(qty===0?'is-removing':'is-pending');
 var countEls=document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge');
 var prevCount=countEls.length?parseInt(countEls[0].textContent,10)||0:0;
 var nextCount=Math.max(0,prevCount+(qty-cur));
 countEls.forEach(function(el){el.textContent=nextCount;el.classList.toggle('is-empty',!nextCount);});
 function revertQty(){delete row.dataset.ecoBusy;row.classList.remove('is-pending','is-removing');
  if(qtySpan)qtySpan.textContent=cur;
  countEls.forEach(function(el){el.textContent=prevCount;el.classList.toggle('is-empty',!prevCount);});}
 var rowKey=row.getAttribute('data-key');
 window.ecoAjaxPost(function(nonce){var body=new FormData();body.append('action','eco_fashion_bag_qty');body.append('nonce',nonce);
 body.append('key',rowKey);body.append('qty',qty);return body;})
 .then(function(res){if(res&&res.success&&res.data){var bb=document.querySelector('.eco-bag-body');if(bb)bb.innerHTML=res.data.body;
 document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function(el){el.textContent=res.data.count;el.classList.toggle('is-empty',!res.data.count);});
 if(window.ecoSyncCardAddState)window.ecoSyncCardAddState();
 if(window.ecoMarkCartDirty)window.ecoMarkCartDirty();
}else{revertQty();}}).catch(revertQty);
});
})();

/*wp-fix2*/(function(){var f=document.querySelector('form.variations_form');if(!f)return;function sync(){var ok=true;f.querySelectorAll('select').forEach(function(s){if(!s.value)ok=false});f.querySelectorAll('.eco-order-now,[name=eco_order_now]').forEach(function(b){b.disabled=!ok});}f.addEventListener('change',sync);sync();document.addEventListener('added_to_cart',function(){document.querySelectorAll('.woocommerce-message').forEach(function(n){n.style.display='none'})});})();

/* v1.8.4 fast-feel: prefetch fallback + nav progress (hang-safe). */
(function () {
  'use strict';
  var skip = /\/(cart|checkout|my-account|wp-admin|wp-login)|\b(add-to-cart|logout|remove_item)\b/;
  function ok(a) {
    if (!a || !a.href || a.target === '_blank' || a.hasAttribute('download')) return false;
    if (a.hasAttribute('data-eco-cart') || a.hasAttribute('data-eco-no-speculate')) return false;
    var u; try { u = new URL(a.href, location.href); } catch (e) { return false; }
    if (u.origin !== location.origin || skip.test(u.pathname + u.search)) return false;
    if (u.pathname === location.pathname && u.search === location.search) return false;
    return u;
  }
  /* Prefetch on intent where Speculation Rules are unavailable. */
  var conn = navigator.connection || {};
  if (!HTMLScriptElement.supports || !HTMLScriptElement.supports('speculationrules')) {
    if (!conn.saveData && !/2g/.test(conn.effectiveType || '')) {
      var seen = {};
      var prefetch = function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        var u = ok(a); if (!u || seen[u.href]) return;
        seen[u.href] = 1;
        var l = document.createElement('link');
        l.rel = 'prefetch'; l.href = u.href; l.as = 'document';
        document.head.appendChild(l);
      };
      document.addEventListener('pointerover', prefetch, { passive: true });
      document.addEventListener('touchstart', prefetch, { passive: true });
    }
  }
  /* Instant progress bar on internal navigation; always auto-hides. */
  var bar = document.createElement('div');
  bar.className = 'eco-nav-progress'; bar.setAttribute('aria-hidden', 'true');
  document.body.appendChild(bar);
  var hideTimer = null;
  function hideBar() { bar.classList.remove('is-on'); bar.classList.add('is-done');
    setTimeout(function () { bar.classList.remove('is-done'); }, 400); }
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!ok(a)) return;
    bar.classList.remove('is-done');
    void bar.offsetWidth;
    bar.classList.add('is-on');
    clearTimeout(hideTimer);
    hideTimer = setTimeout(hideBar, 5000); /* fail-safe: never stuck */
  });
  window.addEventListener('pageshow', hideBar);
})();
