/* Eco Fashion v1.6.0 final parity JS: bottom-nav hide/active, search
   suggestions + recents, quick-add sheet, PDP zoom/share, archive
   grid/list + load more, bag undo, checkout sticky CTA, appearance. */
(function () {
  'use strict';
  /* Shared object with main.js: a refreshed nonce lands here too.
     Fallback keeps ajaxUrl valid if the localize script was stripped
     by an optimizer/cache layer (fetch(undefined) always failed). */
  var cfg = window.ecoFashion || (window.ecoFashion = { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '' });
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  /* Decode HTML entities (&#2547; -> taka sign) before escaping:
     server sends decoded plain prices; guards cached payloads. */
  var _decEl = null;
  function dec(s) { if (!_decEl) _decEl = document.createElement('textarea'); _decEl.innerHTML = String(s == null ? '' : s); return _decEl.value; }
  function toast(msg, actionLabel, actionFn) {
    var t = document.getElementById('eco-toast');
    if (!t) return;
    t.innerHTML = '<svg class="eco-ic" viewBox="0 0 24 24" width="15" height="15" style="width:15px;height:15px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/></svg><span>' + esc(msg) + '</span>';
    if (actionLabel && actionFn) {
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = actionLabel;
      b.addEventListener('click', function () { t.hidden = true; actionFn(); });
      t.appendChild(b);
    }
    t.hidden = false;
    clearTimeout(t._ecoTimer);
    t._ecoTimer = setTimeout(function () { t.hidden = true; }, actionLabel ? 6000 : 2600);
  }
  function refreshBag(res) {
    if (!res || !res.data) return;
    var bb = document.querySelector('.eco-bag-body');
    if (bb && res.data.body) bb.innerHTML = res.data.body;
    document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
      el.textContent = res.data.count > 99 ? '99+' : res.data.count;
      el.classList.toggle('is-empty', !res.data.count);
    });
  }
  function post(action, data) {
    /* main.js ecoAjaxPost: tolerant parse, timeout, stale-nonce
       refresh + one retry reusing the same eco_idem in data. */
    if (window.ecoAjaxPost) {
      return window.ecoAjaxPost(function (nonce) {
        var body = new URLSearchParams(data || {});
        body.set('action', action); body.set('nonce', nonce);
        return body;
      });
    }
    var body = new URLSearchParams(data || {});
    body.set('action', action); body.set('nonce', cfg.nonce || '');
    return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() }).then(function (r) { return r.json(); });
  }
  function getJson(action, params) {
    if (window.ecoAjaxGet) return window.ecoAjaxGet(action, params);
    var q = 'action=' + encodeURIComponent(action) + '&nonce=' + encodeURIComponent(cfg.nonce || '');
    Object.keys(params || {}).forEach(function (k) { q += '&' + encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); });
    return fetch(cfg.ajaxUrl + '?' + q, { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  /* Colour option = image + name chip (Next ColourChip parity):
     variation photo leads, else hex/multi block, else initial.
     Selected state is CSS (.is-on: accent border+ring, check badge). */
  function colourChipBtn(o) {
    var face;
    if (o.image) {
      face = '<img class="eco-colour-chip__face" src="' + esc(o.image) + '" alt="" loading="lazy" decoding="async">';
    } else if (o.multi) {
      face = '<span class="eco-colour-chip__face" aria-hidden="true" style="background:conic-gradient(#dc2626,#facc15,#1e7d46,#2563eb,#7c3aed,#dc2626)"></span>';
    } else if (o.swatch && /^#[0-9a-f]{6}$/i.test(o.swatch)) {
      face = '<span class="eco-colour-chip__face" aria-hidden="true" style="background:' + esc(o.swatch) + '"></span>';
    } else {
      face = '<span class="eco-colour-chip__face eco-colour-chip__face--initial" aria-hidden="true">' + esc(String(o.label || '?').slice(0, 1).toUpperCase()) + '</span>';
    }
    return '<button type="button" class="eco-colour-chip" data-value="' + esc(o.value) + '" data-label="' + esc(o.label) + '"' +
      ' aria-pressed="false" aria-label="Colour ' + esc(o.label) + '" title="' + esc(o.label) + '">' + face +
      '<span class="eco-colour-chip__name">' + esc(o.label) + '</span>' +
      '<span class="eco-colour-chip__check" aria-hidden="true"><svg viewBox="0 0 24 24" width="11" height="11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span></button>';
  }
  function groupLabelPaint(wrap, chosenValue) {
    var labelEl = wrap.parentNode && wrap.parentNode.querySelector('[data-eco-group-label]');
    if (!labelEl) return;
    var base = labelEl.getAttribute('data-eco-group-label');
    var onBtn = chosenValue ? wrap.querySelector('button.is-on') : null;
    labelEl.textContent = base + (onBtn ? ': ' + (onBtn.dataset.label || onBtn.textContent.trim()) : '');
  }

  /* ---- Bottom nav: active state + hide on scroll down (Next) ---- */
  var nav = document.querySelector('.eco-bottom-nav');
  if (nav) {
    var path = location.pathname.replace(/\/$/, '') || '/';
    nav.querySelectorAll('a[href]').forEach(function (a) {
      var p = new URL(a.href).pathname.replace(/\/$/, '') || '/';
      if (p === path || (p !== '/' && path.indexOf(p + '/') === 0)) { a.classList.add('is-active'); a.setAttribute('aria-current', 'page'); }
    });
    var lastY = window.scrollY, ticking = false;
    window.addEventListener('scroll', function () {
      if (ticking) return; ticking = true;
      requestAnimationFrame(function () {
        ticking = false;
        var y = window.scrollY, delta = y - lastY;
        var nearBottom = y + window.innerHeight >= document.documentElement.scrollHeight - 24;
        var drawerOpen = document.getElementById('eco-cart-drawer') && !document.getElementById('eco-cart-drawer').hidden;
        if (y < 80 || nearBottom || delta < -4 || drawerOpen) nav.classList.remove('is-hidden');
        else if (delta > 8 && y > 160) nav.classList.add('is-hidden');
        lastY = y;
      });
    }, { passive: true });
  }

  /* ---- Appearance toggle (account Preferences + drawer) ---- */
  function paintAppearance() {
    var t = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
    document.querySelectorAll('[data-eco-theme]').forEach(function (b) {
      b.classList.toggle('is-on', b.getAttribute('data-eco-theme') === t);
      b.setAttribute('aria-pressed', b.getAttribute('data-eco-theme') === t ? 'true' : 'false');
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-eco-theme]');
    if (!b) return;
    document.documentElement.dataset.theme = b.getAttribute('data-eco-theme');
    try { localStorage.setItem('eco-theme', b.getAttribute('data-eco-theme')); } catch (err) {}
    paintAppearance();
  });
  paintAppearance();

  /* ---- Search suggestions + recent searches ---- */
  document.querySelectorAll('.eco-search input[name="s"],.eco-search-row input[name="s"]').forEach(function (input) {
    var form = input.closest('form');
    if (!form || form.querySelector('.eco-suggest')) return;
    form.classList.add('eco-search-wrap');
    var box = document.createElement('div');
    box.className = 'eco-suggest'; box.hidden = true; box.setAttribute('role', 'listbox');
    form.appendChild(box);
    var timer = null, seq = 0, cache = {}, inflight = null;
    var SKEL = '<div class="eco-skel-row" aria-hidden="true"><span class="eco-skel eco-skel--thumb"></span><span class="eco-skel-lines"><span class="eco-skel"></span><span class="eco-skel"></span></span></div>';
    function renderResults(q, d) {
      var html = '';
      if (d.categories.length) html += '<h4>Matching categories</h4>' + d.categories.map(function (c) { return '<a href="' + esc(c.url) + '">' + esc(c.name) + '</a>'; }).join('');
      if (d.products.length) html += '<h4>Matching products</h4>' + d.products.map(function (p) {
        return '<a href="' + esc(p.url) + '">' + (p.image ? '<img src="' + esc(p.image) + '" alt="" loading="lazy" decoding="async">' : '<span class="eco-suggest__thumb" aria-hidden="true"></span>') + '<span class="eco-suggest__name">' + esc(dec(p.name)) + '</span><span class="eco-suggest__price">' + esc(dec(p.price)) + '</span></a>';
      }).join('');
      if (!html) html = '<h4>Searching…</h4><a href="' + esc(form.action + '?s=' + encodeURIComponent(q) + '&post_type=product') + '">Search for “' + esc(q) + '”</a>';
      box.innerHTML = html; box.hidden = false;
    }
    function recents() { try { return JSON.parse(localStorage.getItem('eco-recent-searches')) || []; } catch (e) { return []; } }
    function renderIdle() {
      var r = recents(), cats = form.dataset.ecoPopular ? JSON.parse(form.dataset.ecoPopular) : [];
      if (!r.length && !cats.length) { box.hidden = true; return; }
      var html = '';
      if (r.length) {
        html += '<h4>Recent searches</h4><div class="eco-suggest__chips">' + r.map(function (q) {
          return '<a href="' + esc(form.action + '?s=' + encodeURIComponent(q) + '&post_type=product') + '">' + esc(q) + '</a>';
        }).join('') + '<a href="#" data-eco-clear-recents>Clear</a></div>';
      }
      if (cats.length) {
        html += '<h4>Popular right now</h4><div class="eco-suggest__chips">' + cats.map(function (c) {
          return '<a href="' + esc(c.url) + '">' + esc(c.name) + '</a>';
        }).join('') + '</div>';
      }
      box.innerHTML = html; box.hidden = false;
      var clear = box.querySelector('[data-eco-clear-recents]');
      if (clear) clear.addEventListener('click', function (e) { e.preventDefault(); try { localStorage.removeItem('eco-recent-searches'); } catch (err) {} renderIdle(); });
    }
    input.addEventListener('focus', function () { if (input.value.trim().length < 2) renderIdle(); });
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (q.length < 2) { renderIdle(); return; }
      if (cache[q]) { renderResults(q, cache[q]); return; }
      box.innerHTML = SKEL + SKEL + SKEL; box.hidden = false;
      timer = setTimeout(function () {
        var mine = ++seq;
        if (inflight && inflight.abort) inflight.abort();
        inflight = window.AbortController ? new AbortController() : null;
        var failSafe = setTimeout(function () { if (mine === seq) box.hidden = true; }, 6000);
        fetch(cfg.ajaxUrl + '?action=eco_fashion_search_suggest&nonce=' + encodeURIComponent(cfg.nonce || '') + '&q=' + encodeURIComponent(q),
          { credentials: 'same-origin', signal: inflight ? inflight.signal : undefined })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            clearTimeout(failSafe);
            if (!res.success) { if (mine === seq) box.hidden = true; return; }
            cache[q] = res.data;
            if (mine === seq) renderResults(q, res.data);
          }).catch(function (err) {
            clearTimeout(failSafe);
            if (mine === seq && (!err || err.name !== 'AbortError')) box.hidden = true;
          });
      }, 140);
    });
    form.addEventListener('submit', function () {
      var q = input.value.trim();
      if (!q) return;
      var r = recents().filter(function (x) { return x.toLowerCase() !== q.toLowerCase(); });
      r.unshift(q);
      try { localStorage.setItem('eco-recent-searches', JSON.stringify(r.slice(0, 6))); } catch (e) {}
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) box.hidden = true; });
    input.addEventListener('keydown', function (e) { if (e.key === 'Escape') box.hidden = true; });
  });

  /* ---- Quick-add sheet for variable products ---- */
  var sheet = null;
  var sheetReturn = null;
  var sheetCache = {};
  function closeSheet() { if (sheet && !sheet.hidden) { sheet.hidden = true; document.documentElement.style.overflow = ''; if (sheetReturn) sheetReturn.focus(); } }
  var sheetFallbackUrl = '';
  function openSheet(id, fallbackUrl) {
    sheetFallbackUrl = fallbackUrl || '';
    if (!sheet) {
      sheet = document.createElement('div');
      sheet.className = 'eco-sheet'; sheet.hidden = true;
      sheet.innerHTML = '<div class="eco-sheet__scrim" data-eco-sheet-close></div><div class="eco-sheet__panel" role="dialog" aria-modal="true" aria-label="Quick add"></div>';
      document.body.appendChild(sheet);
      sheet.addEventListener('click', function (e) { if (e.target.closest('[data-eco-sheet-close]')) closeSheet(); });
    }
    var panel = sheet.querySelector('.eco-sheet__panel');
    panel.innerHTML = '<div class="eco-skel-row" aria-hidden="true"><span class="eco-skel eco-skel--thumb"></span><span class="eco-skel-lines"><span class="eco-skel"></span><span class="eco-skel"></span></span></div>' +
      '<div class="eco-skel-lines" aria-hidden="true" style="padding:12px"><span class="eco-skel"></span><span class="eco-skel"></span><span class="eco-skel"></span></div>';
    sheetReturn = document.activeElement; sheet.hidden = false; document.documentElement.style.overflow = 'hidden';
    if (!sheetCache[id]) {
      sheetCache[id] = getJson('eco_fashion_sheet_data', { product_id: id });
      /* Never cache a failure: one stale-nonce/500 reply used to make
         this product's sheet dead until page reload. */
      sheetCache[id].then(function (res) { if (!res || !res.success) delete sheetCache[id]; },
        function () { delete sheetCache[id]; });
    }
    var sheetFailSafe = setTimeout(function () {
      if (sheet && !sheet.hidden && panel.querySelector('.eco-skel')) { closeSheet(); toast('Product unavailable.'); }
    }, 8000);
    sheetCache[id]
      .then(function (res) {
        clearTimeout(sheetFailSafe);
        if (!res.success) { closeSheet(); if (sheetFallbackUrl) { location.href = sheetFallbackUrl; } else { toast('Product unavailable.'); } return; }
        var d = res.data, chosen = {};
        panel.innerHTML =
          '<div class="eco-sheet__handle" aria-hidden="true"></div>' +
          '<div class="eco-sheet__head">' + (d.image ? '<img src="' + esc(d.image) + '" alt="">' : '') +
          '<div><h3>' + esc(d.name) + '</h3><p class="eco-sheet__price" data-eco-sheet-price>' + esc(dec(d.price)) + '</p></div>' +
          '<button type="button" class="eco-icon-btn eco-sheet__close" data-eco-sheet-close aria-label="Close"><svg class="eco-ic" viewBox="0 0 24 24" width="18" height="18" style="width:18px;height:18px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button></div>' +
          d.groups.map(function (g) {
            return '<div class="eco-sheet__group"><p data-eco-group-label="' + esc(g.label) + '">' + esc(g.label) + '</p><div class="eco-sheet__opts" data-eco-sheet-group="' + esc(g.key) + '" role="group" aria-label="' + esc(g.label) + '">' +
              g.options.map(function (o) { return g.is_colour ? colourChipBtn(o) : '<button type="button" data-value="' + esc(o.value) + '" data-label="' + esc(o.label) + '" aria-pressed="false">' + esc(o.label) + '</button>'; }).join('') + '</div></div>';
          }).join('') +
          '<p class="eco-sheet__msg" role="status"></p>' +
          '<div class="eco-sheet__actions"><button type="button" class="eco-btn eco-btn--outline" data-eco-sheet-add><svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/></svg> Add to bag</button>' +
          '<button type="button" class="eco-btn eco-btn--black" data-eco-sheet-order><svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z"/></svg> Order now</button></div>' +
          '<a class="eco-sheet__details" href="' + esc(d.url) + '">View full details</a>';
        var msg = panel.querySelector('.eco-sheet__msg'); var closeBtn = panel.querySelector('.eco-sheet__close'); if (closeBtn) closeBtn.focus();
        function match() {
          return d.variations.find(function (v) {
            return Object.keys(chosen).every(function (k) { return !v.attributes[k] || v.attributes[k] === chosen[k]; }) &&
              d.groups.every(function (g) { return chosen[g.key]; });
          });
        }
        function paint() {
          panel.querySelectorAll('[data-eco-sheet-group]').forEach(function (wrap) {
            var key = wrap.getAttribute('data-eco-sheet-group');
            wrap.querySelectorAll('button').forEach(function (b) {
              b.classList.toggle('is-on', chosen[key] === b.dataset.value);
              b.setAttribute('aria-pressed', chosen[key] === b.dataset.value ? 'true' : 'false');
              var trial = Object.assign({}, chosen); trial[key] = b.dataset.value;
              var possible = d.variations.some(function (v) {
                return v.in_stock && Object.keys(trial).every(function (k) { return !v.attributes[k] || v.attributes[k] === trial[k]; });
              });
              b.disabled = !possible;
            });
            groupLabelPaint(wrap, chosen[key]);
          });
          var v = match();
          if (v && v.price) panel.querySelector('[data-eco-sheet-price]').textContent = dec(v.price);
          var headImg = panel.querySelector('.eco-sheet__head img');
          var colourGroup = d.groups.find(function (g) { return g.is_colour; });
          if (headImg && colourGroup) {
            var cv = chosen[colourGroup.key] ? d.variations.find(function (x) {
              return x.attributes[colourGroup.key] === chosen[colourGroup.key] && x.own_image && x.image;
            }) : null;
            headImg.src = cv ? cv.image : (d.image || headImg.src);
          }
        }
        panel.querySelectorAll('[data-eco-sheet-group]').forEach(function (wrap) {
          wrap.addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b || b.disabled) return;
            chosen[wrap.getAttribute('data-eco-sheet-group')] = b.dataset.value;
            msg.textContent = ''; paint();
          });
        });
        paint();
        var sheetBusy = false;
        function submit(orderNow) {
          /* Own latch: relying on modern.js is-busy pointer-events
             meant a double-tap double-added (fresh eco_idem each)
             whenever the modern layer was off. */
          if (sheetBusy) return;
          var missing = d.groups.find(function (g) { return !chosen[g.key]; });
          if (missing) { msg.textContent = 'Please select a ' + missing.label.toLowerCase() + ' first'; return; }
          var v = match();
          if (!v || !v.in_stock) { msg.textContent = 'This option is unavailable.'; return; }
          sheetBusy = true;
          var data = { product_id: d.id, variation_id: v.id, quantity: 1, eco_idem: 'sheet-' + Date.now() + '-' + Math.random().toString(36).slice(2) };
          Object.keys(chosen).forEach(function (k) { data[k] = chosen[k]; });
          post('eco_fashion_pdp_add', data).then(function (r) {
            sheetBusy = false;
            if (!r.success) { msg.textContent = (r.data && r.data.message) || 'Could not add to bag'; return; }
            refreshBag(r); closeSheet();
            if (orderNow && cfg.checkoutUrl) { location.href = cfg.checkoutUrl; return; }
            var drawer = document.getElementById('eco-cart-drawer');
            if (drawer) { drawer.hidden = false; document.documentElement.style.overflow = 'hidden'; }
            toast('Added to bag');
          }).catch(function () { sheetBusy = false; msg.textContent = 'Could not add to bag'; });
        }
        panel.querySelector('[data-eco-sheet-add]').addEventListener('click', function () { submit(false); });
        panel.querySelector('[data-eco-sheet-order]').addEventListener('click', function () { submit(true); });
      }).catch(function () { closeSheet(); if (sheetFallbackUrl) { location.href = sheetFallbackUrl; } else { toast('Could not add to bag'); } });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-eco-sheet]');
    if (b) { e.preventDefault(); e.stopPropagation(); openSheet(b.getAttribute('data-eco-sheet'), b.href || ''); }
  }, true);
  window.ecoOpenSheet = openSheet;
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSheet(); });

  /* ---- Bag remove with Undo (drawer + cart page rows) ---- */
  document.addEventListener('click', function (e) {
    var rm = e.target.closest('.eco-bag-row [data-eco-remove]');
    if (!rm) return;
    var row = rm.closest('.eco-bag-row');
    if (!row || row.dataset.ecoRemoving) return;
    // main.js owns qty/remove AJAX; intercept only to offer undo after.
    var snapshot = { product_id: row.dataset.productId, variation_id: row.dataset.variationId || 0, qty: 1 };
    var qtyEl = row.querySelector('.eco-qty-pill span');
    if (qtyEl) snapshot.qty = parseInt(qtyEl.textContent, 10) || 1;
    setTimeout(function () {
      if (!document.body.contains(row)) {
        toast('Removed', 'Undo', function () {
          var data = { product_id: snapshot.product_id, variation_id: snapshot.variation_id, quantity: snapshot.qty, eco_idem: 'undo-' + Date.now() };
          // Variation attributes are resolved server-side from the id.
          post('eco_fashion_pdp_add', data).then(function (r) {
            if (r.success) { refreshBag(r); toast('Added to bag'); }
            else toast('Could not restore item');
          });
        });
      }
    }, 900);
  });

  /* ---- PDP zoom lightbox + share/copy ---- */
  var zoom = null;
  document.addEventListener('click', function (e) {
    var img = e.target.closest('[data-eco-gallery-img]');
    if (img) {
      if (!zoom) {
        zoom = document.createElement('div');
        zoom.className = 'eco-zoom'; zoom.hidden = true;
        zoom.innerHTML = '<button type="button" class="eco-zoom__close" aria-label="Close zoom"><svg class="eco-ic" viewBox="0 0 24 24" width="20" height="20" style="width:20px;height:20px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button><img alt="">';
        document.body.appendChild(zoom);
        zoom.addEventListener('click', function () { zoom.hidden = true; document.documentElement.style.overflow = ''; });
      }
      zoom.querySelector('img').src = img.getAttribute('data-zoom') || img.currentSrc || img.src;
      zoom.querySelector('img').alt = img.alt || '';
      zoom.hidden = false; document.documentElement.style.overflow = 'hidden';
    }
    var share = e.target.closest('[data-eco-share]');
    if (share) {
      var url = share.getAttribute('data-eco-share') || location.href;
      if (navigator.share) navigator.share({ title: document.title, url: url }).catch(function () {});
      else if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { toast('Link copied'); });
    }
    var copy = e.target.closest('[data-eco-copy]');
    if (copy && navigator.clipboard) navigator.clipboard.writeText(copy.getAttribute('data-eco-copy')).then(function () { toast('Order number copied'); });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && zoom) { zoom.hidden = true; document.documentElement.style.overflow = ''; } });

  /* ---- Archive grid/list toggle + load more ---- */
  var grid = document.querySelector('.eco-shop-grid');
  if (grid) {
    try { if (localStorage.getItem('eco-shop-view') === 'list') grid.classList.add('is-list'); } catch (e) {}
    document.querySelectorAll('[data-eco-view]').forEach(function (b) {
      b.classList.toggle('is-on', (b.getAttribute('data-eco-view') === 'list') === grid.classList.contains('is-list'));
      b.addEventListener('click', function () {
        var list = b.getAttribute('data-eco-view') === 'list';
        grid.classList.toggle('is-list', list);
        document.querySelectorAll('[data-eco-view]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
        try { localStorage.setItem('eco-shop-view', list ? 'list' : 'grid'); } catch (e) {}
      });
    });
    var more = document.querySelector('[data-eco-load-more]');
    if (more) {
      /* Hybrid archive (v1.18.8): auto infinite for 2 pages, then a
         Load more button so the footer stays reachable. URL updates
         per loaded page; grid + scroll restore on back/reload via
         sessionStorage snapshots. Skeleton cards while fetching. */
      var wrap = more.closest('.eco-load-more');
      var autoLeft = 2, loading = false;
      var baseKey = 'eco-archive:' + location.pathname.replace(/\/page\/\d+\/?$/, '/') + location.search.replace(/([?&])paged=\d+&?/, '$1').replace(/[?&]$/, '');
      function snapshot(url) {
        try {
          sessionStorage.setItem(baseKey, JSON.stringify({
            url: url, next: more.getAttribute('data-eco-load-more') || '',
            html: grid.innerHTML, y: window.scrollY, t: Date.now(),
            showing: (document.querySelector('.eco-shop__showing') || {}).textContent || ''
          }));
        } catch (e) {}
      }
      /* Restore appended pages when returning (back / reload). */
      try {
        var saved = JSON.parse(sessionStorage.getItem(baseKey) || 'null');
        if (saved && Date.now() - saved.t < 30 * 60 * 1000 && saved.html &&
            saved.html.length > grid.innerHTML.length) {
          grid.innerHTML = saved.html;
          if (saved.next) { more.setAttribute('data-eco-load-more', saved.next); }
          else if (wrap) { wrap.hidden = true; }
          var sh = document.querySelector('.eco-shop__showing');
          if (sh && saved.showing) sh.textContent = saved.showing;
          if (saved.url && saved.url !== location.href) history.replaceState({ ecoPage: saved.url }, '', saved.url);
          requestAnimationFrame(function () { window.scrollTo(0, saved.y || 0); });
        }
      } catch (e) {}
      var scrollT;
      window.addEventListener('scroll', function () {
        clearTimeout(scrollT);
        scrollT = setTimeout(function () { snapshot(location.href); }, 250);
      }, { passive: true });
      window.addEventListener('popstate', function () {
        /* Back/forward across loaded pages: snapshot restore above
           handles return; a plain reload is the honest fallback. */
        try {
          var sv = JSON.parse(sessionStorage.getItem(baseKey) || 'null');
          if (sv && sv.html) { grid.innerHTML = sv.html; window.scrollTo(0, sv.y || 0); return; }
        } catch (e) {}
        location.reload();
      });
      function loadNext(manual) {
        var url = more.getAttribute('data-eco-load-more');
        if (!url || loading) return;
        loading = true;
        more.disabled = true; more.textContent = 'Loading…';
        var skels = [];
        for (var si = 0; si < 4; si++) {
          var sk = document.createElement('div');
          sk.className = 'eco-skel-card'; sk.setAttribute('aria-hidden', 'true');
          sk.innerHTML = '<span class="eco-skel eco-skel--media"></span><span class="eco-skel eco-skel--line"></span><span class="eco-skel eco-skel--line"></span>';
          grid.appendChild(sk); skels.push(sk);
        }
        var clearSkels = function () { skels.forEach(function (n) { if (n.parentNode) n.parentNode.removeChild(n); }); };
        setTimeout(clearSkels, 10000); /* skeleton fail-safe */
        fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
          clearSkels();
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var nextGrid = doc.querySelector('.eco-shop-grid');
          if (nextGrid) Array.prototype.forEach.call(nextGrid.children, function (card) { grid.appendChild(document.importNode(card, true)); });
          var nextBtn = doc.querySelector('[data-eco-load-more]');
          var showing = doc.querySelector('.eco-shop__showing');
          var curShowing = document.querySelector('.eco-shop__showing');
          if (showing && curShowing) curShowing.textContent = showing.textContent;
          history.pushState({ ecoPage: url }, '', url);
          if (nextBtn && nextBtn.getAttribute('data-eco-load-more')) {
            more.setAttribute('data-eco-load-more', nextBtn.getAttribute('data-eco-load-more'));
            more.disabled = false; more.textContent = 'Load more products';
          } else { more.removeAttribute('data-eco-load-more'); if (wrap) wrap.hidden = true; }
          var pag = document.querySelector('.eco-pagination'); if (pag) pag.hidden = true;
          loading = false;
          snapshot(url);
          if (!manual) autoLeft--;
          updateMode();
          /* Still near the bottom after auto-load? Chain the next one. */
          if (autoLeft > 0 && wrap && !wrap.hidden && sentinelNear()) loadNext(false);
        }).catch(function () {
          clearSkels(); loading = false;
          more.disabled = false; more.textContent = 'Load more products';
          if (wrap) wrap.hidden = false; /* manual retry */
        });
      }
      function sentinelNear() {
        if (!wrap) return false;
        var r = wrap.getBoundingClientRect();
        return r.top < window.innerHeight + 600;
      }
      function updateMode() {
        if (!wrap || !more.getAttribute('data-eco-load-more')) return;
        /* Button hidden during the auto phase, shown after 2 pages. */
        wrap.hidden = autoLeft > 0;
        wrap.classList.toggle('is-auto', autoLeft > 0);
      }
      more.addEventListener('click', function () { autoLeft = 2; loadNext(true); });
      if ('IntersectionObserver' in window && wrap) {
        var io = new IntersectionObserver(function (entries) {
          if (entries[0].isIntersecting && autoLeft > 0) loadNext(false);
        }, { rootMargin: '600px 0px' });
        io.observe(wrap);
      }
      updateMode();
    }
  }

  /* Checkout sticky CTA moved to assets/js/checkout.js (v1.13.0):
     classic + block, only while the main Place order is out of view. */
})();

/* Quick view (v1.13.0): compact bottom-sheet on mobile, compact
   two-column dialog on desktop. Variant pills selectable inside the
   sheet (no more "Choose options" detour), qty stepper, Add to bag /
   Order now / View product, sticky footer actions, scrollable body,
   no SKU. Reuses the sheet-data endpoint and the existing
   eco_fashion_pdp_add AJAX (quantity + variation), then opens the
   cart drawer — no new cart path. */
(function () {
  'use strict';
  /* Shared object with main.js: a refreshed nonce lands here too.
     Fallback keeps ajaxUrl valid if the localize script was stripped
     by an optimizer/cache layer (fetch(undefined) always failed). */
  var cfg = window.ecoFashion || (window.ecoFashion = { ajaxUrl: '/wp-admin/admin-ajax.php', nonce: '' });
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var _decEl = null;
  function dec(s) { if (!_decEl) _decEl = document.createElement('textarea'); _decEl.innerHTML = String(s == null ? '' : s); return _decEl.value; }
  var box = null, back = null, cache = {};
  var BAG_ICON = '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/></svg>';
  var BOLT_ICON = '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15.914 4a1.5 1.5 0 0 0-2.474-1.561l-9 9A1.5 1.5 0 0 0 5.5 14h4.002a.5.5 0 0 1 .471.666L8.086 20a1.5 1.5 0 0 0 2.475 1.56l9-9A1.5 1.5 0 0 0 18.5 10h-3.997a.5.5 0 0 1-.472-.667z"/></svg>';
  var X_ICON = '<svg class="eco-ic" viewBox="0 0 24 24" width="18" height="18" style="width:18px;height:18px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
  function close() {
    if (box && !box.hidden) {
      box.hidden = true;
      document.documentElement.style.overflow = '';
      if (back) back.focus();
    }
  }
  function ensure() {
    if (box) return box;
    box = document.createElement('div');
    box.className = 'eco-sheet eco-qv'; box.hidden = true;
    box.innerHTML = '<div class="eco-sheet__scrim" data-eco-qv-close></div>' +
      '<div class="eco-sheet__panel eco-qv__panel" role="dialog" aria-modal="true" aria-label="Quick view"></div>';
    document.body.appendChild(box);
    box.addEventListener('click', function (e) { if (e.target.closest('[data-eco-qv-close]')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    return box;
  }
  function refreshBag(res) {
    if (!res || !res.data) return;
    var bb = document.querySelector('.eco-bag-body');
    if (bb && res.data.body) bb.innerHTML = res.data.body;
    document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
      el.textContent = res.data.count > 99 ? '99+' : res.data.count;
      el.classList.toggle('is-empty', !res.data.count);
    });
    if (window.ecoMarkCartDirty) window.ecoMarkCartDirty();
    if (window.ecoSyncCardAddState) window.ecoSyncCardAddState();
  }
  function openDrawer() {
    var drawer = document.getElementById('eco-cart-drawer');
    if (drawer) { drawer.hidden = false; document.documentElement.style.overflow = 'hidden'; }
  }
  function render(panel, d) {
    var chosen = {}, qty = 1, busy = false;
    var groups = d.groups || [], variations = d.variations || [];
    var stars = '';
    if (d.review_count > 0 && d.rating > 0) {
      stars = '<p class="eco-qv__rating">★ ' + esc(Number(d.rating).toFixed(1)) + ' (' + esc(d.review_count) + ')</p>';
    }
    var buyable = d.in_stock && (d.type === 'variable' ? variations.length > 0 : d.purchasable);
    panel.innerHTML =
      '<button type="button" class="eco-icon-btn eco-qv__close" data-eco-qv-close aria-label="Close">' + X_ICON + '</button>' +
      '<div class="eco-qv__scroll"><div class="eco-qv__grid">' +
      (d.image ? '<a class="eco-qv__media" href="' + esc(d.url) + '"><img data-eco-qv-img src="' + esc(d.image) + '" alt=""></a>' : '') +
      '<div class="eco-qv__body"><h3>' + esc(d.name) + '</h3>' + stars +
      '<p class="eco-qv__price" data-eco-qv-price>' + esc(dec(d.price)) + '</p>' +
      (d.short ? '<p class="eco-qv__short">' + esc(dec(d.short)) + '</p>' : '') +
      groups.map(function (g) {
        return '<div class="eco-sheet__group eco-qv__group"><p data-eco-group-label="' + esc(g.label) + '">' + esc(g.label) + '</p>' +
          '<div class="eco-sheet__opts" data-eco-qv-group="' + esc(g.key) + '" role="group" aria-label="' + esc(g.label) + '">' +
          g.options.map(function (o) {
            return g.is_colour ? colourChipBtn(o)
              : '<button type="button" data-value="' + esc(o.value) + '" data-label="' + esc(o.label) + '" aria-pressed="false">' + esc(o.label) + '</button>';
          }).join('') + '</div></div>';
      }).join('') +
      '<p class="eco-sheet__msg eco-qv__msg" role="status" aria-live="polite"></p>' +
      '<a class="eco-qv__view" href="' + esc(d.url) + '">View product</a>' +
      '</div></div></div>' +
      '<div class="eco-qv__footer">' +
      (buyable
        ? '<div class="eco-qv__qty" role="group" aria-label="Quantity">' +
          '<button type="button" data-eco-qv-qty="-1" aria-label="Decrease quantity">−</button>' +
          '<input data-eco-qv-qty-input type="number" inputmode="numeric" min="1" value="1" aria-label="Quantity">' +
          '<button type="button" data-eco-qv-qty="1" aria-label="Increase quantity">+</button></div>' +
          '<button type="button" class="eco-btn eco-btn--outline eco-qv__add" data-eco-qv-add>' + BAG_ICON + ' Add to bag</button>' +
          '<button type="button" class="eco-btn eco-btn--black eco-qv__order" data-eco-qv-order>' + BOLT_ICON + ' Order now</button>'
        : '<button type="button" class="eco-btn eco-btn--outline eco-qv__add" disabled>' +
          (d.in_stock ? 'View product to buy' : 'Out of stock') + '</button>' +
          '<a class="eco-btn eco-btn--black eco-qv__order" href="' + esc(d.url) + '">View product</a>') +
      '</div>';
    var msg = panel.querySelector('.eco-qv__msg');
    var priceEl = panel.querySelector('[data-eco-qv-price]');
    var imgEl = panel.querySelector('[data-eco-qv-img]');
    var qtyInput = panel.querySelector('[data-eco-qv-qty-input]');
    function match() {
      return variations.find(function (v) {
        return groups.every(function (g) { return chosen[g.key]; }) &&
          Object.keys(chosen).every(function (k) { return !v.attributes[k] || v.attributes[k] === chosen[k]; });
      });
    }
    function maxQty() {
      var v = match();
      var cap = v && v.max_qty ? v.max_qty : (d.max_qty || 99);
      return Math.max(1, Math.min(99, cap));
    }
    function paintQty() {
      qty = Math.max(1, Math.min(maxQty(), qty || 1));
      if (qtyInput) { qtyInput.value = qty; qtyInput.max = maxQty(); }
    }
    function paint() {
      panel.querySelectorAll('[data-eco-qv-group]').forEach(function (wrap) {
        var key = wrap.getAttribute('data-eco-qv-group');
        wrap.querySelectorAll('button').forEach(function (b) {
          var on = chosen[key] === b.dataset.value;
          b.classList.toggle('is-on', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
          var trial = Object.assign({}, chosen); trial[key] = b.dataset.value;
          var possible = variations.some(function (v) {
            return v.in_stock && Object.keys(trial).every(function (k) {
              return !v.attributes[k] || v.attributes[k] === trial[k];
            });
          });
          b.disabled = variations.length > 0 && !possible;
        });
        groupLabelPaint(wrap, chosen[key]);
      });
      var v = match();
      if (v && v.price) priceEl.textContent = dec(v.price);
      if (imgEl) {
        var colourGroup = groups.find(function (g) { return g.is_colour; });
        var cv = colourGroup && chosen[colourGroup.key] ? variations.find(function (x) {
          return x.attributes[colourGroup.key] === chosen[colourGroup.key] && x.own_image && x.image;
        }) : null;
        imgEl.src = (v && v.image) || (cv && cv.image) || d.image || imgEl.src;
      }
      paintQty();
    }
    panel.querySelectorAll('[data-eco-qv-group]').forEach(function (wrap) {
      wrap.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || b.disabled) return;
        chosen[wrap.getAttribute('data-eco-qv-group')] = b.dataset.value;
        msg.textContent = '';
        paint();
      });
    });
    panel.querySelectorAll('[data-eco-qv-qty]').forEach(function (b) {
      b.addEventListener('click', function () {
        qty += parseInt(b.getAttribute('data-eco-qv-qty'), 10) || 0;
        paintQty();
      });
    });
    if (qtyInput) qtyInput.addEventListener('change', function () {
      qty = parseInt(qtyInput.value, 10) || 1;
      paintQty();
    });
    function submit(orderNow) {
      if (busy) return;
      var missing = groups.find(function (g) { return !chosen[g.key]; });
      if (missing) {
        msg.textContent = 'Please select a ' + missing.label.toLowerCase() + ' first';
        var wrap = panel.querySelector('[data-eco-qv-group="' + missing.key + '"]');
        var first = wrap && wrap.querySelector('button:not(:disabled)');
        if (first) first.focus();
        return;
      }
      var v = variations.length ? match() : null;
      if (variations.length && (!v || !v.in_stock)) {
        msg.textContent = 'This option is unavailable.';
        return;
      }
      busy = true;
      panel.querySelectorAll('.eco-qv__footer button').forEach(function (b) { b.disabled = true; });
      var data = {
        product_id: d.id, quantity: qty,
        eco_idem: 'qv-' + Date.now() + '-' + Math.random().toString(36).slice(2)
      };
      if (v) data.variation_id = v.id;
      Object.keys(chosen).forEach(function (k) { data[k] = chosen[k]; });
      var send = window.ecoAjaxPost
        ? window.ecoAjaxPost(function (nonce) {
            var b = new URLSearchParams(data);
            b.set('action', 'eco_fashion_pdp_add');
            b.set('nonce', nonce);
            return b;
          })
        : fetch(cfg.ajaxUrl, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: (function () {
              var b = new URLSearchParams(data);
              b.set('action', 'eco_fashion_pdp_add');
              b.set('nonce', cfg.nonce || '');
              return b.toString();
            })()
          }).then(function (r) { return r.json(); });
      send.then(function (res) {
        busy = false;
        if (!res || !res.success) {
          msg.textContent = (res && res.data && res.data.message) || 'Could not add to bag';
          panel.querySelectorAll('.eco-qv__footer button').forEach(function (b) { b.disabled = false; });
          return;
        }
        refreshBag(res);
        close();
        if (orderNow && cfg.checkoutUrl) { location.href = cfg.checkoutUrl; return; }
        openDrawer();
      }).catch(function () {
        busy = false;
        msg.textContent = 'Could not add to bag';
        panel.querySelectorAll('.eco-qv__footer button').forEach(function (b) { b.disabled = false; });
      });
    }
    var addBtn = panel.querySelector('[data-eco-qv-add]');
    var orderBtn = panel.querySelector('[data-eco-qv-order]');
    if (addBtn && buyable) addBtn.addEventListener('click', function () { submit(false); });
    if (orderBtn && buyable) orderBtn.addEventListener('click', function () { submit(true); });
    paint();
    var closeBtn = panel.querySelector('.eco-qv__close');
    if (closeBtn) closeBtn.focus();
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-eco-quick-view]');
    if (!btn) return;
    var id = btn.getAttribute('data-eco-quick-view');
    var panel = ensure().querySelector('.eco-qv__panel');
    back = btn; box.hidden = false; document.documentElement.style.overflow = 'hidden';
    panel.innerHTML = '<div class="eco-skel-lines" aria-hidden="true" style="padding:16px"><span class="eco-skel"></span><span class="eco-skel"></span><span class="eco-skel"></span></div>';
    if (!cache[id]) {
      cache[id] = window.ecoAjaxGet
        ? window.ecoAjaxGet('eco_fashion_sheet_data', { product_id: id })
        : fetch(cfg.ajaxUrl + '?action=eco_fashion_sheet_data&nonce=' + encodeURIComponent(cfg.nonce || '') + '&product_id=' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
      /* Never cache a failure (stale nonce made QV dead till reload). */
      cache[id].then(function (res) { if (!res || !res.success) delete cache[id]; },
        function () { delete cache[id]; });
    }
    cache[id].then(function (res) {
      if (!res || !res.success) { panel.innerHTML = '<p class="eco-qv__msg">Product unavailable.</p>'; return; }
      render(panel, res.data);
    }).catch(function () { panel.innerHTML = '<p class="eco-qv__msg">Product unavailable.</p>'; });
  });
})();
