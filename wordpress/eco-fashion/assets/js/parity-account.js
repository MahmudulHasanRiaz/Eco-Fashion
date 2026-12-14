/* Eco Fashion parity: account tabs, cart qty pill, device-local wishlist. */
(function () {
  'use strict';

  /* ---------- Wishlist storage (same key as main.js hearts) ---------- */
  var KEY = 'eco-fashion-wishlist';
  var ALT_KEY = 'eco_wishlist';
  function loadWishlist() {
    var out = [];
    [KEY, ALT_KEY].forEach(function (k) {
      try {
        (JSON.parse(localStorage.getItem(k)) || []).forEach(function (id) {
          id = String(id);
          if (/^\d+$/.test(id) && out.indexOf(id) === -1) out.push(id);
        });
      } catch (e) { /* storage unavailable */ }
    });
    return out;
  }
  function saveWishlist(list) {
    try {
      localStorage.setItem(KEY, JSON.stringify(list));
      localStorage.setItem(ALT_KEY, JSON.stringify(list));
    } catch (e) { /* storage unavailable */ }
    paintCounts();

  /* Account nav pills: centre the active pill in the scroll row. */
  var activePill = document.querySelector('.eco-acct-nav .is-active a, .eco-acct-nav a[aria-current="page"]');
  if (activePill && window.matchMedia('(max-width: 1023.98px)').matches) {
    activePill.scrollIntoView({ block: 'nearest', inline: 'center' });
  }
  }
  function paintCounts() {
    var n = loadWishlist().length;
    document.querySelectorAll('[data-eco-wishlist-count]').forEach(function (el) {
      el.textContent = n;
      el.hidden = !n;
    });
  }
  paintCounts();
  // Keep badges fresh after main.js toggles a heart anywhere.
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-eco-wishlist]')) setTimeout(paintCounts, 0);
  });

  /* ---------- Login / register tabs ---------- */
  var auth = document.querySelector('[data-eco-auth]');
  if (auth && auth.querySelector('[data-eco-auth-tab]')) {
    auth.classList.add('is-js');
    var tabs = auth.querySelectorAll('[data-eco-auth-tab]');
    var panels = auth.querySelectorAll('[data-eco-auth-panel]');
    function select(name, focus) {
      tabs.forEach(function (t) {
        var on = t.getAttribute('data-eco-auth-tab') === name;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.classList.toggle('is-on', on);
        if (on && focus) t.focus();
      });
      panels.forEach(function (p) {
        p.hidden = p.getAttribute('data-eco-auth-panel') !== name;
      });
      // Query param, not hash: the server reads ?auth= on reload and
      // renders that panel first-paint, so no other-panel flash.
      try {
        var url = new URL(window.location.href);
        if (name === 'register') url.searchParams.set('auth', 'register');
        else url.searchParams.delete('auth');
        url.hash = '';
        history.replaceState(null, '', url);
      } catch (e) {}
    }
    tabs.forEach(function (t) {
      t.addEventListener('click', function () { select(t.getAttribute('data-eco-auth-tab')); });
      auth.querySelectorAll('[data-eco-auth-goto]').forEach(function (b) { b.addEventListener('click', function () { select(b.getAttribute('data-eco-auth-goto')); }); });
    });
    // Server already rendered the right panel (?auth= / POST); only a
    // legacy #register link needs a client switch.
    if (window.location.hash === '#register') select('register');
    else if (window.location.hash === '#login') select('login');
  }

  /* ---------- Cart qty pill: step, then submit Woo update_cart ---------- */
  var cartForm = document.querySelector('form.woocommerce-cart-form.eco-cart');
  if (cartForm) {
    var timer = null;
    function scheduleUpdate() {
      clearTimeout(timer);
      cartForm.classList.add('is-pending');
      setTimeout(function () { cartForm.classList.remove('is-pending'); }, 8000);
      timer = setTimeout(function () {
        var btn = cartForm.querySelector('[name="update_cart"]');
        if (btn) { btn.disabled = false; btn.click(); }
      }, 700);
    }
    cartForm.addEventListener('click', function (e) {
      var step = e.target.closest('[data-eco-step]');
      if (!step) return;
      var input = step.closest('[data-eco-cart-qty]').querySelector('input.qty');
      if (!input) return;
      var min = input.min === '' ? 0 : parseInt(input.min, 10);
      var max = input.max === '' ? Infinity : parseInt(input.max, 10);
      var next = (parseInt(input.value, 10) || 0) + parseInt(step.getAttribute('data-eco-step'), 10);
      input.value = Math.max(min, Math.min(max, next));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      scheduleUpdate();
    });
    cartForm.addEventListener('change', function (e) {
      if (e.target.matches('input.qty')) scheduleUpdate();
    });
  }

  /* ---------- Wishlist page (Store API render) ---------- */
  var page = document.querySelector('[data-eco-wishlist-page]');
  if (!page) return;
  var grid = page.querySelector('[data-eco-wishlist-grid]');
  var empty = page.querySelector('[data-eco-wishlist-empty]');
  var errorBox = page.querySelector('[data-eco-wishlist-error]');
  var bar = page.querySelector('[data-eco-wishlist-bar]');
  var summary = page.querySelector('[data-eco-wishlist-summary]');
  var note = page.querySelector('[data-eco-wishlist-note]');
  var staleBox = page.querySelector('[data-eco-wishlist-stale]');
  var staleText = page.querySelector('[data-eco-wishlist-stale-text]');
  var addAllBtn = page.querySelector('[data-eco-wishlist-add-all]');
  var restBase = page.getAttribute('data-rest');
  var items = [];
  var staleIds = [];

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  var _decEl = null;
  function dec(s) { if (!_decEl) _decEl = document.createElement('textarea'); _decEl.innerHTML = String(s == null ? '' : s); return _decEl.value; }
  function money(prices, minor) {
    var unit = Math.pow(10, prices.currency_minor_unit || 0);
    var value = (parseInt(minor, 10) || 0) / unit;
    var parts = value.toFixed(prices.currency_minor_unit || 0).split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, prices.currency_thousand_separator || ',');
    return dec(prices.currency_prefix || '') +
      parts.join(prices.currency_decimal_separator || '.') +
      dec(prices.currency_suffix || '');
  }
  function priceHtml(p) {
    if (!p.prices || !p.prices.price) return '';
    var sale = p.on_sale && p.prices.regular_price && p.prices.regular_price !== p.prices.price;
    return (sale ? '<del>' + esc(money(p.prices, p.prices.regular_price)) + '</del> ' : '') +
      '<ins>' + esc(money(p.prices, p.prices.price)) + '</ins>';
  }
  function cardHtml(p) {
    var img = p.images && p.images[0];
    var pct = (p.on_sale && p.prices && +p.prices.regular_price > 0)
      ? Math.round((1 - (+p.prices.price) / (+p.prices.regular_price)) * 100) : 0;
    var pebble = '';
    if (p.is_in_stock && p.is_purchasable && p.type === 'simple') {
      pebble = '<button type="button" class="eco-pebble" data-eco-quick-add="' + p.id + '" aria-label="Add to bag"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg><svg class="eco-ic" viewBox="0 0 24 24" width="10" height="10" style="width:10px;height:10px" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg></span></button>';
    } else if (p.is_in_stock && p.type !== 'simple') {
      pebble = '<a class="eco-pebble" href="' + esc(p.permalink) + '" aria-label="Choose options"><span aria-hidden="true"><svg class="eco-pebble__bg" viewBox="0 0 30 29" aria-hidden="true"><rect class="eco-pebble__shape" x="1.25" y="0.75" width="27.5" height="27.5" rx="9.2" transform="translate(15 14.5) rotate(-5) skewX(-11) translate(-15 -14.5)"/></svg><svg class="eco-ic" viewBox="0 0 24 24" width="10" height="10" style="width:10px;height:10px" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="M12 5v14"/></svg></span></a>';
    }
    return '<article class="eco-card" data-eco-wishlist-card="' + p.id + '">' +
      '<div class="eco-card__media">' +
        '<a href="' + esc(p.permalink) + '" aria-label="' + esc(p.name) + '">' +
          (img ? '<img src="' + esc(img.src) + '" alt="' + esc(img.alt || p.name) + '" loading="lazy">'
               : '<span class="eco-card__placeholder">' + esc(p.name) + '</span>') +
        '</a>' +
        '<button type="button" class="eco-heart is-on" data-eco-wishlist="' + p.id + '" aria-label="Remove from wishlist">' +
          '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/></svg>' +
        '</button>' +
        (pct > 0 ? '<span class="eco-badge">-' + pct + '%</span>' : '') +
        (!p.is_in_stock ? '<span class="eco-badge eco-badge--out">Out of stock</span>' : '') +
        pebble +
      '</div>' +
      '<h3 class="eco-card__title"><a href="' + esc(p.permalink) + '">' + esc(p.name) + '</a></h3>' +
      '<div class="eco-card__price">' + priceHtml(p) + '</div>' +
    '</article>';
  }
  function render() {
    grid.removeAttribute('role');
    grid.removeAttribute('aria-label');
    grid.innerHTML = items.map(cardHtml).join('');
    grid.hidden = !items.length;
    empty.hidden = !(!items.length && !staleIds.length);
    errorBox.hidden = true;
    bar.hidden = !items.length;
    summary.textContent = items.length + (items.length === 1 ? ' saved item' : ' saved items');
    staleBox.hidden = !staleIds.length;
    if (staleIds.length) {
      staleText.textContent = staleIds.length +
        (staleIds.length === 1 ? ' saved item is' : ' saved items are') + ' no longer available.';
    }
    paintCounts();
  }
  function fetchOne(id) {
    return fetch(restBase + '/' + id, { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .catch(function () { return null; });
  }
  function load() {
    var ids = loadWishlist().slice(0, 100);
    errorBox.hidden = true;
    if (!ids.length) { items = []; staleIds = []; render(); return; }
    fetch(restBase + '?include=' + ids.join(',') + '&per_page=100', { credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('bad'); return r.json(); })
      .then(function (list) {
        var found = (Array.isArray(list) ? list : []).filter(function (p) {
          return ids.indexOf(String(p.id)) !== -1;
        });
        var missing = ids.filter(function (id) {
          return !found.some(function (p) { return String(p.id) === id; });
        });
        // include= may be ignored by some Store API versions: fetch gaps singly.
        return Promise.all(missing.map(fetchOne)).then(function (singles) {
          singles.forEach(function (p) { if (p && p.id) found.push(p); });
          var order = {};
          ids.forEach(function (id, i) { order[id] = i; });
          found.sort(function (a, b) { return order[String(a.id)] - order[String(b.id)]; });
          items = found;
          staleIds = ids.filter(function (id) {
            return !found.some(function (p) { return String(p.id) === id; });
          });
          render();
        });
      })
      .catch(function () {
        grid.innerHTML = '';
        grid.hidden = true;
        empty.hidden = true;
        bar.hidden = true;
        staleBox.hidden = true;
        errorBox.hidden = false;
      });
  }
  load();

  page.querySelector('[data-eco-wishlist-retry]').addEventListener('click', load);
  page.querySelector('[data-eco-wishlist-clean]').addEventListener('click', function () {
    saveWishlist(loadWishlist().filter(function (id) { return staleIds.indexOf(id) === -1; }));
    staleIds = [];
    render();
  });

  // Heart tap on this page removes the card (main.js updates storage).
  grid.addEventListener('click', function (e) {
    var heart = e.target.closest('[data-eco-wishlist]');
    if (!heart) return;
    var id = heart.getAttribute('data-eco-wishlist');
    setTimeout(function () {
      if (loadWishlist().indexOf(id) !== -1) return;
      items = items.filter(function (p) { return String(p.id) !== id; });
      render();
    }, 0);
  });

  // Add all: simple in-stock only — never guess a size/colour.
  addAllBtn.addEventListener('click', function () {
    if (!items.length || addAllBtn.disabled) return;
    addAllBtn.disabled = true;
    addAllBtn.textContent = 'Adding…';
    note.hidden = true;
    var added = 0, needChoice = 0, unavailable = 0;
    var queue = items.slice(0, 30);
    function next(i) {
      if (i >= queue.length) {
        addAllBtn.disabled = false;
        addAllBtn.textContent = 'Add all to bag';
        var parts = [];
        if (added) parts.push(added + ' added to bag');
        if (needChoice) parts.push(needChoice + ' need a size/colour choice below');
        if (unavailable) parts.push(unavailable + ' out of stock');
        note.textContent = parts.length ? parts.join(' · ') : 'Nothing could be added.';
        note.hidden = false;
        if (added && window.jQuery) jQuery(document.body).trigger('wc_fragment_refresh');
        return;
      }
      var p = queue[i];
      if (!p.is_in_stock || !p.is_purchasable) { unavailable++; return next(i + 1); }
      if (p.type !== 'simple') { needChoice++; return next(i + 1); }
      var idem = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : String(Date.now()) + Math.random();
      var send = window.ecoAjaxPost
        ? window.ecoAjaxPost(function (nonce) {
            var body = new FormData();
            body.append('action', 'eco_fashion_quick_add');
            body.append('nonce', nonce);
            body.append('product_id', p.id);
            body.append('eco_idem', idem);
            return body;
          })
        : fetch(window.ecoFashion ? ecoFashion.ajaxUrl : '/wp-admin/admin-ajax.php', {
            method: 'POST', credentials: 'same-origin',
            body: (function () {
              var body = new FormData();
              body.append('action', 'eco_fashion_quick_add');
              body.append('nonce', window.ecoFashion ? ecoFashion.nonce : '');
              body.append('product_id', p.id);
              body.append('eco_idem', idem);
              return body;
            })()
          }).then(function (r) { return r.json(); });
      send.then(function (res) {
        if (res && res.success) {
          added++;
          document.querySelectorAll('.eco-bag-count,.eco-bottom-nav__badge').forEach(function (el) {
            el.textContent = res.data ? res.data.count : el.textContent;
            el.classList.toggle('is-empty', !(res.data && res.data.count));
          });
        } else if (res && res.data && res.data.redirect) needChoice++;
        else unavailable++;
        next(i + 1);
      }).catch(function () { unavailable++; next(i + 1); });
    }
    next(0);
  });
})();
