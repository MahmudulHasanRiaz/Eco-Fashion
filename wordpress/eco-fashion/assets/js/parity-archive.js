/* Eco Fashion parity-archive: filter drawer, chips slide, sort, reveal, copy link. */
(function () {
  'use strict';

  /* ---- Filter drawer (mobile) / sidebar collapse (desktop) ---- */
  var shop = document.querySelector('[data-eco-shop]');
  if (shop) {
    var sidebar = shop.querySelector('#eco-shop-filters');
    var scrim = shop.querySelector('.eco-shop__scrim');
    var openBtn = shop.querySelector('[data-eco-filter-open]');
    var layout = shop.querySelector('.eco-shop__layout');
    var lastFocus = null;

    function isDesktop() { return window.matchMedia('(min-width: 1024px)').matches; }

    function openDrawer() {
      if (!sidebar) return;
      lastFocus = document.activeElement;
      sidebar.classList.add('is-open');
      if (scrim) { scrim.hidden = false; requestAnimationFrame(function () { scrim.classList.add('is-open'); }); }
      document.documentElement.style.overflow = 'hidden';
      if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
      var close = sidebar.querySelector('[data-eco-filter-close]');
      if (close) close.focus();
    }
    function closeDrawer() {
      if (!sidebar) return;
      sidebar.classList.remove('is-open');
      if (scrim) { scrim.classList.remove('is-open'); scrim.hidden = true; }
      document.documentElement.style.overflow = '';
      if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    if (openBtn) {
      openBtn.addEventListener('click', function () {
        if (isDesktop()) {
          var collapsed = layout.classList.toggle('is-collapsed');
          openBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        } else if (sidebar.classList.contains('is-open')) {
          closeDrawer();
        } else {
          openDrawer();
        }
      });
      if (isDesktop()) openBtn.setAttribute('aria-expanded', 'true');
    }
    shop.querySelectorAll('[data-eco-filter-close]').forEach(function (el) {
      el.addEventListener('click', closeDrawer);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) closeDrawer();
    });
    window.addEventListener('resize', function () {
      if (isDesktop() && sidebar && sidebar.classList.contains('is-open')) closeDrawer();
    });

    /* Price sanity: swap a reversed range before submit (server also swaps). */
    var form = shop.querySelector('[data-eco-filter-form]');
    if (form) {
      form.addEventListener('submit', function () {
        var min = form.querySelector('[name="min_price"]');
        var max = form.querySelector('[name="max_price"]');
        if (min && max && min.value !== '' && max.value !== '' && Number(min.value) > Number(max.value)) {
          var t = min.value; min.value = max.value; max.value = t;
        }
      });
    }
  }

  /* ---- Category chips: slide buttons + active chip into view ---- */
  document.querySelectorAll('[data-eco-chip-rail]').forEach(function (rail) {
    var track = rail.querySelector('[data-eco-chips]');
    var prev = rail.querySelector('[data-eco-chip-prev]');
    var next = rail.querySelector('[data-eco-chip-next]');
    if (!track) return;
    function step(dir) { track.scrollBy({ left: dir * Math.max(180, track.clientWidth * 0.7), behavior: 'smooth' }); }
    function paint() {
      var max = track.scrollWidth - track.clientWidth;
      if (prev) prev.classList.toggle('is-off', track.scrollLeft <= 4);
      if (next) next.classList.toggle('is-off', track.scrollLeft >= max - 4);
    }
    if (prev) prev.addEventListener('click', function () { step(-1); });
    if (next) next.addEventListener('click', function () { step(1); });
    track.addEventListener('scroll', paint, { passive: true });
    var active = track.querySelector('.eco-chip.is-on');
    if (active && track.scrollWidth > track.clientWidth) {
      track.scrollLeft = Math.max(0, active.offsetLeft - 16);
    }
    paint();
  });

  /* ---- Sort auto-submit (noscript button remains as fallback) ---- */
  document.querySelectorAll('[data-eco-sort]').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.form) select.form.submit();
    });
  });

  /* ---- Reveal on scroll (fail-safe v1.8.1; no-JS stays visible) ----
     Only below-fold items get .will-reveal (hidden); in-view items are
     is-in immediately and never hidden. IO threshold 0 + rootMargin
     +12%, scroll/resize sweep, 600ms/1.5s sweeps, CSS failsafe 1.6s. */
  var reveal = document.querySelectorAll('[data-reveal]');
  try {
    if (reveal.length && 'IntersectionObserver' in window &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var inView = function (el) {
        var r = el.getBoundingClientRect();
        return r.bottom > 0 && r.top < window.innerHeight * 1.12;
      };
      var sweep = function () {
        reveal.forEach(function (el) {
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
      reveal.forEach(function (el) {
        if (inView(el)) { el.classList.add('is-in'); return; }
        el.classList.add('will-reveal');
        io.observe(el);
      });
      var tick = false;
      var onScroll = function () {
        if (tick) return;
        tick = true;
        requestAnimationFrame(function () { tick = false; sweep(); });
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', onScroll, { passive: true });
      setTimeout(sweep, 600);
      setTimeout(sweep, 1500);
    } else {
      reveal.forEach(function (el) { el.classList.add('is-in'); });
    }
  } catch (revealErr) {
    reveal.forEach(function (el) {
      el.classList.remove('will-reveal');
      el.classList.add('is-in');
    });
  }

  /* ---- Copy-link share button ---- */
  document.querySelectorAll('[data-eco-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-eco-copy');
      function done() {
        btn.classList.add('is-copied');
        setTimeout(function () { btn.classList.remove('is-copied'); }, 1800);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(done, function () {});
      } else {
        var ta = document.createElement('textarea');
        ta.value = url;
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(ta);
      }
    });
  });
})();

/* Attribute filter checkboxes -> comma param (filter_size=a,b). */
(function(){var f=document.querySelector('[data-eco-filter-form]');if(!f)return;f.addEventListener('submit',function(){var groups={};f.querySelectorAll('[data-eco-attr-filter]:checked').forEach(function(c){var k=c.name.replace('[]','');(groups[k]=groups[k]||[]).push(c.value);});f.querySelectorAll('[data-eco-attr-filter]').forEach(function(c){c.disabled=true;});Object.keys(groups).forEach(function(k){var i=document.createElement('input');i.type='hidden';i.name=k;i.value=groups[k].join(',');f.appendChild(i);});});})();

/* v1.8.4: filter/sort/chip navigation shows grid skeletons instantly
   (partial-feel while the server renders), fail-safe auto-clear. */
(function () {
  'use strict';
  var grid = document.querySelector('.eco-shop-grid');
  if (!grid) return;
  var shown = false;
  function showSkeletons() {
    if (shown) return; shown = true;
    var wrap = document.createElement('div');
    wrap.className = 'eco-skel-grid'; wrap.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 8; i++) {
      var c = document.createElement('div');
      c.className = 'eco-skel-card';
      c.innerHTML = '<span class="eco-skel eco-skel--media"></span><span class="eco-skel eco-skel--line"></span><span class="eco-skel eco-skel--line"></span>';
      wrap.appendChild(c);
    }
    grid.appendChild(wrap);
    grid.classList.add('is-filtering');
    grid.setAttribute('aria-busy', 'true');
    setTimeout(function () { /* never stuck if navigation is blocked */
      if (wrap.parentNode) wrap.parentNode.removeChild(wrap);
      grid.classList.remove('is-filtering');
      grid.removeAttribute('aria-busy');
      shown = false;
    }, 8000);
  }
  document.querySelectorAll('[data-eco-filter-form],.eco-shop__sort').forEach(function (form) {
    form.addEventListener('submit', showSkeletons);
  });
  document.querySelectorAll('[data-eco-sort]').forEach(function (sel) {
    sel.addEventListener('change', showSkeletons);
  });
  document.addEventListener('click', function (e) {
    var chip = e.target.closest('.eco-chip,.eco-shop-tree__link,.eco-shop__price-bands a,.eco-pagination a');
    if (!chip || !chip.href) return;
    document.querySelectorAll('.eco-chip.is-on').forEach(function (c) { c.classList.remove('is-on'); });
    if (chip.classList.contains('eco-chip')) chip.classList.add('is-on');
    showSkeletons();
  });
  window.addEventListener('pageshow', function () {
    grid.classList.remove('is-filtering'); shown = false;
    var w = grid.querySelector('.eco-skel-grid');
    if (w) w.parentNode.removeChild(w);
  });
})();

/* Facet search (v1.14.2): every facet with >6 terms gets a search box
   (category tree, attributes, brand, tags — Next ArchiveFilters parity).
   Filters rows by name; a category parent stays visible when a child
   matches. Enter in the box must not submit the filter form. */
(function () {
  'use strict';
  document.querySelectorAll('[data-eco-facet-search]').forEach(function (input) {
    var list = document.querySelector('[data-eco-facet-list="' + input.getAttribute('data-eco-facet-search') + '"]');
    if (!list) return;
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') e.preventDefault();
    });
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      var items = list.querySelectorAll('[data-eco-facet-item]');
      /* Deepest first so parents can see whether a child survived. */
      Array.prototype.slice.call(items).reverse().forEach(function (item) {
        var own = (item.getAttribute('data-eco-facet-item') || '').indexOf(q) !== -1;
        var childShown = false;
        if (!own && q) {
          var kids = item.querySelectorAll('[data-eco-facet-item]');
          for (var i = 0; i < kids.length; i++) {
            if (kids[i].style.display !== 'none') { childShown = true; break; }
          }
        }
        item.style.display = (!q || own || childShown) ? '' : 'none';
        /* Expand a branch whose child matched so the hit is visible. */
        if (q && childShown) {
          var branch = item.querySelector(':scope > details');
          if (branch) branch.open = true;
        }
      });
    });
  });
})();

/* v1.17.9 dual price range slider: two thumbs over the real catalog
   bounds, synced both ways with the Min/Max number inputs. Full-range
   submits empty so no phantom price filter/active chip appears. */
(function () {
  'use strict';
  var wrap = document.querySelector('[data-eco-price-range]');
  if (!wrap) return;
  var form = wrap.closest('form');
  var lo = Number(wrap.getAttribute('data-lo')) || 0;
  var hi = Number(wrap.getAttribute('data-hi')) || 0;
  var rMin = wrap.querySelector('[data-eco-range-min]');
  var rMax = wrap.querySelector('[data-eco-range-max]');
  var fill = wrap.querySelector('[data-eco-range-fill]');
  var nMin = form ? form.querySelector('[data-eco-price-min]') : null;
  var nMax = form ? form.querySelector('[data-eco-price-max]') : null;
  if (!rMin || !rMax || hi <= lo) return;
  function paint() {
    var a = Number(rMin.value), b = Number(rMax.value);
    if (fill) {
      fill.style.left = ((a - lo) / (hi - lo) * 100) + '%';
      fill.style.right = ((hi - b) / (hi - lo) * 100) + '%';
    }
    /* Keep the nearer thumb grabbable when both meet. */
    rMin.style.zIndex = a > lo + (hi - lo) / 2 ? 3 : 2;
    rMax.style.zIndex = 2;
  }
  function fromRange() {
    var a = Number(rMin.value), b = Number(rMax.value);
    if (a > b) { if (document.activeElement === rMin) { b = a; rMax.value = b; } else { a = b; rMin.value = a; } }
    if (nMin) nMin.value = a > lo ? a : '';
    if (nMax) nMax.value = b < hi ? b : '';
    paint();
  }
  function fromNumber() {
    var a = nMin && nMin.value !== '' ? Math.max(lo, Math.min(hi, Number(nMin.value))) : lo;
    var b = nMax && nMax.value !== '' ? Math.max(lo, Math.min(hi, Number(nMax.value))) : hi;
    if (a > b) { var t = a; a = b; b = t; }
    rMin.value = a; rMax.value = b;
    paint();
  }
  rMin.addEventListener('input', fromRange);
  rMax.addEventListener('input', fromRange);
  if (nMin) nMin.addEventListener('input', fromNumber);
  if (nMax) nMax.addEventListener('input', fromNumber);
  if (form) form.addEventListener('submit', function () {
    if (nMin && (nMin.value === '' || Number(nMin.value) <= lo)) nMin.value = '';
    if (nMax && (nMax.value === '' || Number(nMax.value) >= hi)) nMax.value = '';
  });
  paint();
})();
