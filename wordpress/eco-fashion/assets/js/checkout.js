/* Eco Fashion checkout enhancement (v1.13.1) — Next parity, Woo rails.
   Classic is the primary rendering (template_include intercept in
   inc/checkout.php, Customizer opt-out to the saved page/block).
   Classic: section headings, searchable district/thana, BD phone,
   delivery (i) from shipping-zone config, payment/shipping cards in
   Next order, compact top summary, sticky CTA only while the main
   Place order is out of view. Block: searchable thana datalist, BD
   phone check, delivery (i), same sticky CTA. No order/cart/payment
   behaviour is replaced — Woo hooks, nonces and gateways stay. */
(function () {
  'use strict';
  if (document.body && document.body.classList.contains('woocommerce-order-received')) {
    try { localStorage.removeItem('eco-checkout-draft-v1'); } catch (e) {}
  }
  var cfg = window.ecoCheckout || {};
  var thanas = cfg.thanas || {};
  var labels = cfg.labels || {};

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* BD phone — identical acceptance to Next/EcoMate (see inc/checkout.php). */
  var BANGLA = '০১২৩৪৫৬৭৮৯';
  function parseBdPhone(input) {
    var cleaned = String(input || '').replace(/[০-৯]/g, function (d) {
      return String(BANGLA.indexOf(d));
    }).replace(/[^\d+]/g, '');
    var m = cleaned.match(/^\+880(1[3-9]\d{8})$/) || cleaned.match(/^880(1[3-9]\d{8})$/) ||
      cleaned.match(/^0(1[3-9]\d{8})$/) || cleaned.match(/^(1[3-9]\d{8})$/);
    return m ? '+880' + m[1] : null;
  }

  function deliveryInfoHtml() {
    var lines = cfg.deliveryInfo || [];
    if (!lines.length) return '';
    return '<details class="eco-co-info"><summary aria-label="Delivery information">' +
      '<svg class="eco-ic" viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></summary>' +
      '<div class="eco-co-info__pop"><ul>' +
      lines.map(function (line) { return '<li>' + esc(line) + '</li>'; }).join('') +
      '</ul></div></details>';
  }

  /* ---- Sticky CTA: only while the main button is out of view ---- */
  var sticky = null, stickyBtn = null, stickyTotal = null;
  var mainInView = true, fieldFocused = false, keyboardOpen = false, observedBtn = null, observer = null;
  function paintSticky() {
    if (!sticky) return;
    if (!observedBtn || !observedBtn.isConnected) {
      observedBtn = document.querySelector('#place_order, .wc-block-components-checkout-place-order-button');
    }
    mainInView = false;
    if (observedBtn) { var r = observedBtn.getBoundingClientRect(); mainInView = r.bottom > 8 && r.top < window.innerHeight - 8; }
    /* Robust rule (v1.16.10): mobile sticky is ALWAYS on, except
       while the main Place order is on screen or the keyboard is
       up. No observer state can strand it hidden / as empty shell. */
    var show = !mainInView && !keyboardOpen && !fieldFocused && window.innerWidth < 1024;
    document.body.classList.toggle('eco-kb-open', keyboardOpen || fieldFocused);
    sticky.classList.toggle('is-on', show);
    sticky.setAttribute('aria-hidden', show ? 'false' : 'true');
    if (stickyBtn) stickyBtn.tabIndex = show ? 0 : -1;
  }
  function ensureSticky() {
    if (sticky) return sticky;
    sticky = document.createElement('div');
    sticky.className = 'eco-checkout-sticky';
    sticky.setAttribute('aria-hidden', 'true');
    sticky.innerHTML = '<span class="eco-checkout-sticky__total">Total<strong data-eco-sticky-total></strong></span>' +
      '<button type="button" class="eco-btn eco-btn--black" tabindex="-1">' + esc(cfg.placeOrder || 'Place order') + '</button>';
    document.body.appendChild(sticky);
    stickyBtn = sticky.querySelector('button');
    stickyTotal = sticky.querySelector('[data-eco-sticky-total]');
    if (!stickyBtn.textContent.trim()) stickyBtn.textContent = 'Place order';
    stickyBtn.addEventListener('click', function () {
      var btn = observedBtn && observedBtn.isConnected ? observedBtn :
        document.querySelector('#place_order, .wc-block-components-checkout-place-order-button');
      if (btn) btn.click();
    });
    document.addEventListener('focusin', function (e) {
      fieldFocused = /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName || '');
      paintSticky();
    });
    document.addEventListener('focusout', function () {
      setTimeout(function () {
        var a = document.activeElement;
        fieldFocused = !!a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName || '');
        paintSticky();
      }, 0);
    });
    if (window.visualViewport) {
      var baseH = window.visualViewport.height;
      window.visualViewport.addEventListener('resize', function () {
        keyboardOpen = window.visualViewport.height < baseH - 120;
        if (!keyboardOpen) baseH = Math.max(baseH, window.visualViewport.height);
        paintSticky();
      });
    }
    window.addEventListener('resize', paintSticky);
    window.addEventListener('scroll', paintSticky, { passive: true });
    return sticky;
  }
  function observeMain(btn) {
    if (!btn || btn === observedBtn) { paintSticky(); return; }
    ensureSticky();
    observedBtn = btn;
    if (observer) observer.disconnect();
    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(function (entries) {
        mainInView = entries[0].isIntersecting;
        paintSticky();
      }, { threshold: 0, rootMargin: '0px' });
      observer.observe(btn);
    } else {
      mainInView = false;
    }
    paintSticky();
  }
  function setStickyTotal(text) {
    ensureSticky();
    if (!text) {
      var el = document.querySelector('[data-eco-co-top-total], .order-total .amount, .wc-block-components-totals-footer-item .wc-block-components-totals-item__value');
      text = el ? el.textContent.trim() : '';
    }
    if (stickyTotal && text) stickyTotal.textContent = text;
    paintSticky();
  }

  /* ================= Classic checkout ================= */
  var form = document.querySelector('form.checkout.woocommerce-checkout');
  if (form) {
    var jq = window.jQuery || null;

    function rowOf(id) { return document.getElementById(id + '_field'); }

    function heading(text, extraHtml) {
      var h = document.createElement('div');
      h.className = 'eco-co-heading';
      h.innerHTML = '<h3>' + esc(text) + '</h3>' + (extraHtml || '');
      return h;
    }

    function addHeadings() {
      var wrap = form.querySelector('.woocommerce-billing-fields__field-wrapper');
      if (!wrap || wrap.dataset.ecoHeaded) return;
      wrap.dataset.ecoHeaded = '1';
      var contactIds = ['billing_phone', 'billing_first_name'];
      var deliveryIds = ['billing_state', 'billing_thana', 'billing_address_1'];
      function firstRow(ids) {
        var rows = ids.map(rowOf).filter(Boolean);
        rows.sort(function (a, b) {
          return Array.prototype.indexOf.call(wrap.children, a) -
            Array.prototype.indexOf.call(wrap.children, b);
        });
        return rows[0] || null;
      }
      /* v1.16.12 Boss: no Contact/Delivery section titles at all —
         fields flow Mobile → Name → Full address → District+Thana.
         Delivery (i) info, when configured, sits by the shipping
         slot instead of a heading. */
      /* v1.16.18 Boss: delivery-method options are the LAST form
         section — after all address/contact fields, immediately
         before Payment — never up among the fields. The template
         renders the slot there; self-heal if it is missing or an
         older cached template left it inside the field grid. */
      var paySlot = form.querySelector('[data-eco-co-payment-slot]');
      var slots = form.querySelectorAll('[data-eco-co-shipping-slot]');
      var slot = slots[0] || null;
      slots.forEach(function (extra, i) {
        if (i > 0 && !extra.querySelector('ul#shipping_method')) extra.remove();
      });
      if (!slot) {
        slot = document.createElement('div');
        slot.className = 'eco-co-shipping-slot';
        slot.setAttribute('data-eco-co-shipping-slot', '');
      }
      if (paySlot && slot.nextElementSibling !== paySlot) {
        paySlot.parentNode.insertBefore(slot, paySlot);
      } else if (!paySlot && slot.parentNode === wrap) {
        wrap.parentNode.insertBefore(slot, wrap.nextSibling);
      }
      var shipTitle = form.querySelector('#ship-to-different-address');
      if (shipTitle) shipTitle.classList.add('eco-co-ship-toggle');
    }

    function enhanceSelect(sel) {
      if (!jq || !jq.fn || !jq.fn.selectWoo || !sel) return;
      var $sel = jq(sel);
      /* Already enhanced (by Woo or by us): never destroy/recreate —
         that is what left duplicate, overlapping select2 containers.
         Select2 re-reads the <option> list on open, so a value/option
         refresh is all a repopulated select needs. */
      if ($sel.hasClass('select2-hidden-accessible')) {
        /* v1.17.4: never trigger('change.select2') here — jQuery
           delivers it to Woo's plain 'change' handlers on address
           fields, which fire update_checkout, whose refresh called
           us again: the endless loading spinner Boss filmed.
           Select2 re-reads options on open; the shell label is
           synced manually in populateThana. */
        return;
      }
      $sel.selectWoo({
        width: '100%',
        minimumResultsForSearch: 0, /* type to search: 64 districts / thana list */
        placeholder: ($sel.find('option[value=""]').first().text() || 'Select'),
        language: { searching: function () { return 'Searching…'; },
          noResults: function () { return 'No match — check spelling'; } },
        dropdownParent: jq(document.body) /* no clipping/overlap inside the field grid */
      });
    }

    /* District value -> thana list, tolerant of case/whitespace and
       of a value that is a label rather than the canonical name. */
    function thanasFor(value) {
      if (!value) return [];
      if (thanas[value]) return thanas[value].slice();
      var wanted = String(value).trim().toLowerCase();
      var key = Object.keys(thanas).filter(function (k) {
        return k.toLowerCase() === wanted;
      })[0];
      return key ? thanas[key].slice() : [];
    }

    function populateThana(group) {
      var district = document.getElementById(group + '_state');
      var thana = document.getElementById(group + '_thana');
      if (!district || !thana) return;
      var current = thana.value;
      var options = thanasFor(district.value);
      if (current && options.indexOf(current) === -1) current = '';
      thana.innerHTML = '<option value="">' +
        esc(district.value ? 'Select thana' : 'District first') + '</option>' +
        options.map(function (name) {
          return '<option value="' + esc(name) + '"' + (name === current ? ' selected' : '') + '>' + esc(name) + '</option>';
        }).join('');
      if (current) thana.value = current;
      /* Enabled the moment a district with thanas is chosen. Only a
         truly empty district keeps thana disabled; a district whose
         list failed to localise must not strand the shopper either. */
      thana.disabled = !district.value;
      if (thana.disabled) thana.setAttribute('disabled', 'disabled');
      else thana.removeAttribute('disabled');
      thana.dataset.ecoDistrict = district.value || '';
      enhanceSelect(thana);
      /* Keep the select2 shell's disabled look in step with the
         native select (change.select2 alone does not sync it). */
      var shell = thana.nextElementSibling;
      if (shell && shell.classList.contains('select2-container')) {
        shell.classList.toggle('select2-container--disabled', thana.disabled);
        shell.setAttribute('aria-disabled', thana.disabled ? 'true' : 'false');
        var rendered = shell.querySelector('.select2-selection__rendered');
        if (rendered) rendered.textContent = current || (district.value ? 'Select thana' : 'District first');
      }
      syncCity(group);
    }

    function onGeoChange(id) {
      if (id === 'billing_state' || id === 'shipping_state') {
        var group = id.replace('_state', '');
        var district = document.getElementById(id);
        var t = document.getElementById(group + '_thana');
        /* Dedupe: native + jQuery + select2 can all report the same
           pick; only a real district change clears the thana. */
        if (t && district && t.dataset.ecoDistrict === district.value &&
            t.options.length > 1) return;
        if (t) t.value = '';
        populateThana(group);
        /* No triggerUpdate: Woo's own address-field change handler
           already fires update_checkout for the state select.
           Ours doubled every update (spinner twice per pick). */
      } else if (id === 'billing_thana' || id === 'shipping_thana') {
        /* Thana does not affect shipping/totals — no update_checkout
           at all (native+jQuery+select2 reported each pick 3x). */
        syncCity(id.replace('_thana', ''));
      }
    }

    function syncCity(group) {
      var thana = document.getElementById(group + '_thana');
      var city = document.getElementById(group + '_city');
      if (thana && city && thana.value) city.value = thana.value;
    }

    /* ---- Draft persist (v1.18.7): typed values survive reload,
       including a deliberate clear. Root of the fail: no persist
       existed at all — only address survived via browser form
       restoration, Mobile/Name/District reverted to the server
       value. Draft (explicit '' included) wins over server on
       restore; cleared on order-received; 7-day expiry. ---- */
    var DRAFT_KEY = 'eco-checkout-draft-v1';
    var DRAFT_FIELDS = [];
    ['billing', 'shipping'].forEach(function (g) {
      ['phone', 'first_name', 'last_name', 'address_1', 'address_2',
       'state', 'thana', 'city', 'postcode', 'email', 'company']
        .forEach(function (f) { DRAFT_FIELDS.push(g + '_' + f); });
    });
    DRAFT_FIELDS.push('order_comments');
    function draftRead() {
      try {
        var d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
        if (!d || !d.values || Date.now() - (d.t || 0) > 7 * 864e5) return null;
        return d.values;
      } catch (e) { return null; }
    }
    var draftTimer = null;
    function draftSave() {
      clearTimeout(draftTimer);
      draftTimer = setTimeout(function () {
        try {
          var values = {};
          DRAFT_FIELDS.forEach(function (id) {
            var el = document.getElementById(id);
            if (el) values[id] = el.value;
          });
          localStorage.setItem(DRAFT_KEY,
            JSON.stringify({ t: Date.now(), values: values }));
        } catch (e) { /* private mode: checkout still works */ }
      }, 120);
    }
    function draftSaveNow() {
      clearTimeout(draftTimer);
      try {
        var values = {};
        DRAFT_FIELDS.forEach(function (id) {
          var el = document.getElementById(id);
          if (el) values[id] = el.value;
        });
        localStorage.setItem(DRAFT_KEY,
          JSON.stringify({ t: Date.now(), values: values }));
      } catch (e) {}
    }
    function syncSelectShell(sel) {
      var shell = sel && sel.nextElementSibling;
      if (!shell || !shell.classList.contains('select2-container')) return;
      var rendered = shell.querySelector('.select2-selection__rendered');
      var opt = sel.options[sel.selectedIndex];
      if (rendered && opt) rendered.textContent = opt.textContent;
    }
    var draftDistrictChanged = false;
    function draftRestore() {
      var values = draftRead();
      if (!values) return;
      ['billing', 'shipping'].forEach(function (g) {
        var district = document.getElementById(g + '_state');
        if (district && values[g + '_state'] != null &&
            district.value !== values[g + '_state']) {
          draftDistrictChanged = true;
          district.value = values[g + '_state'];
          syncSelectShell(district);
        }
        /* Repopulate thana options for the restored district BEFORE
           setting thana, or the value has no option to land on. */
        populateThana(g);
        var thana = document.getElementById(g + '_thana');
        if (thana && values[g + '_thana'] != null) {
          thana.value = values[g + '_thana'];
          populateThana(g);
          syncSelectShell(thana);
        }
      });
      DRAFT_FIELDS.forEach(function (id) {
        if (/_state$|_thana$/.test(id)) return;
        var el = document.getElementById(id);
        if (el && values[id] != null) el.value = values[id];
      });
    }
    form.addEventListener('input', draftSave);
    form.addEventListener('change', draftSave);
    if (jq) jq(form).on('change.ecoDraft select2:select.ecoDraft',
      'input,select,textarea', draftSave);
    window.addEventListener('pagehide', draftSaveNow);
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) draftSaveNow();
    });

    function initDistrictThana() {
      /* Delegated change handling, bound once on the form: Woo's
         country_to_state script REPLACES the state <select> node on
         country change, which orphaned per-element listeners and
         left thana stale/unsearchable. Delegation survives the swap;
         refresh() re-enhances the new node if Woo has not. */
      if (!form.dataset.ecoGeoDelegated) {
        form.dataset.ecoGeoDelegated = '1';
        form.addEventListener('change', function (e) {
          onGeoChange(e.target && e.target.id);
        });
        /* ROOT (live v1.16.2: Dhaka picked, thana stayed disabled):
           district is a selectWoo/select2 control — picking a value
           fires a jQuery 'change' (and select2:select) on the hidden
           native select, which a native addEventListener('change')
           does not reliably receive. Bind the jQuery path too;
           onGeoChange dedupes double reports. */
        if (jq) {
          jq(form).on('change.ecoGeo select2:select.ecoGeo',
            '#billing_state,#shipping_state,#billing_thana,#shipping_thana',
            function () { onGeoChange(this.id); });
        }
      }
      ['billing', 'shipping'].forEach(function (group) {
        var district = document.getElementById(group + '_state');
        var thana = document.getElementById(group + '_thana');
        if (district && !district.dataset.ecoBound) {
          district.dataset.ecoBound = '1';
          /* Woo already selectWoo-enhances state; enhancing again
             caused duplicate/overlapping dropdown UI. Only enhance
             if Woo has not (enhanceSelect itself also guards). */
          if (!district.classList.contains('select2-hidden-accessible')) enhanceSelect(district);
        }
        if (thana && !thana.dataset.ecoBound) {
          thana.dataset.ecoBound = '1';
          populateThana(group);
        } else if (thana && district &&
            thana.dataset.ecoDistrict !== (district.value || '')) {
          /* Self-heal on every refresh (updated_checkout / DOM swap):
             district changed without our handler seeing it — thana
             must still enable + repopulate, never stay disabled. */
          populateThana(group);
        }
      });
    }

    function triggerUpdate() {
      if (jq) jq(document.body).trigger('update_checkout');
    }

    function hideSingleCountry() {
      form.querySelectorAll('.eco-co-country').forEach(function (row) {
        var sel = row.querySelector('select');
        if (cfg.fixedCountry && sel) sel.value = cfg.fixedCountry;
        if (cfg.countryHidden || !sel || sel.options.length <= 1) row.classList.add('eco-co-country--hidden');
      });
    }

    function phoneCheck(input) {
      var row = input.closest('.form-row') || input.parentNode;
      var err = row.querySelector('.eco-co-error');
      var canonical = parseBdPhone(input.value);
      if (input.value.trim() && !canonical) {
        if (!err) {
          err = document.createElement('span');
          err.className = 'eco-co-error';
          err.setAttribute('role', 'alert');
          err.id = input.id + '-error';
          row.appendChild(err);
        }
        err.textContent = cfg.phoneHint || 'Enter a valid mobile number, e.g. 01712345678.';
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', err.id);
        return false;
      }
      if (err) err.remove();
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
      if (canonical) input.value = canonical;
      return true;
    }

    var FIELD_IDS = { billing_first_name: 'name', billing_phone: 'phone',
      billing_email: 'email', billing_state: 'district', billing_thana: 'thana',
      billing_address_1: 'address', billing_address_2: 'address2',
      billing_city: 'city', billing_postcode: 'postcode', billing_company: 'company',
      shipping_first_name: 'name', shipping_state: 'district',
      shipping_thana: 'thana', shipping_address_1: 'address' };
    function paintOptionalLabels() {
      var modes = cfg.fieldModes || {};
      Object.keys(FIELD_IDS).forEach(function (id) {
        var row = rowOf(id); if (!row) return;
        var label = row.querySelector('label'); if (!label) return;
        label.querySelectorAll('abbr.required, .required').forEach(function (n) { n.remove(); });
        var mode = modes[FIELD_IDS[id]];
        var opt = label.querySelector('.optional');
        if (mode === 'optional') {
          if (!opt) {
            opt = document.createElement('span');
            opt.className = 'optional'; opt.textContent = ' (optional)';
            label.appendChild(opt);
          }
        } else if (opt) opt.remove();
        var input = document.getElementById(id);
        if (input && mode) {
          input.required = mode === 'required';
          if (mode === 'required') input.setAttribute('aria-required', 'true');
          else input.removeAttribute('aria-required');
        }
      });
    }
    /* Address auto-grow: one line when short, grows with the text so
       a long address is always fully visible (Boss v1.16.16). */
    function autoGrow(ta) {
      if (!ta) return;
      ta.style.height = 'auto';
      ta.style.height = Math.max(40, Math.min(ta.scrollHeight, 160)) + 'px';
      ta.style.overflowY = ta.scrollHeight > 160 ? 'auto' : 'hidden';
    }
    function initAddress() {
      form.querySelectorAll('.eco-co-address textarea, #billing_address_1, #shipping_address_1').forEach(function (ta) {
        if (!ta.dataset.ecoGrow) {
          ta.dataset.ecoGrow = '1';
          ta.addEventListener('input', function () { autoGrow(ta); });
        }
        autoGrow(ta);
      });
      var email = document.getElementById('billing_email');
      if (email) { email.type = 'email'; email.setAttribute('inputmode', 'email'); email.setAttribute('autocomplete', 'email'); }
    }
    /* Payment description hidden by default (name only); boxes with
       real form fields (card inputs) always stay visible. */
    function paintPaymentDesc() {
      form.querySelectorAll('#payment .payment_box').forEach(function (box) {
        var hasFields = !!box.querySelector('input, select, textarea, iframe');
        box.classList.toggle('eco-has-fields', hasFields);
      });
    }
    function initPhone() {
      form.querySelectorAll('[data-eco-bd-phone]').forEach(function (input) {
        if (/^(null|undefined)$/i.test((input.value||'').trim())) input.value='';
        if (!input.placeholder || /^(null|undefined)$/i.test(input.placeholder)) input.placeholder='01XXXXXXXXX';
        input.setAttribute('inputmode','tel'); input.setAttribute('autocomplete','tel');
        var req = !cfg.fieldModes || cfg.fieldModes.phone === 'required';
        input.required = req;
        if (req) input.setAttribute('aria-required', 'true'); else input.removeAttribute('aria-required');
        /* Labels: no red * anywhere (v1.16.16); optional fields say
           (optional) muted, required fields say nothing. */
        paintOptionalLabels();
        if (input.dataset.ecoBound) return;
        input.dataset.ecoBound = '1';
        input.addEventListener('blur', function () { phoneCheck(input); });
        input.addEventListener('input', function () {
          var row = input.closest('.form-row');
          if (row && row.querySelector('.eco-co-error')) phoneCheck(input);
          else if (input.value.replace(/\D/g, '').length >= 11) phoneCheck(input);
        });
      });
    }

    function paintCards() {
      /* v1.17.1 Boss: no colon after delivery names ("Inside Dhaka:"
         -> "Inside Dhaka"); Woo appends it before the amount. */
      form.querySelectorAll('ul#shipping_method li label').forEach(function (label) {
        label.childNodes.forEach(function (node) {
          if (node.nodeType === 3) node.textContent = node.textContent.replace(/:\s*$/, ' ');
        });
      });
      form.querySelectorAll('#payment li.wc_payment_method, ul#shipping_method li').forEach(function (li) {
        var input = li.querySelector('input[type="radio"]');
        li.classList.toggle('is-on', !!(input && input.checked));
      });
    }

    function totalText() {
      var el = form.querySelector('.order-total .amount, .order-total td');
      return el ? el.textContent.trim() : '';
    }

    function moveNodes() {
      var payment = form.querySelector('#payment');
      var slot = form.querySelector('[data-eco-co-payment-slot]');
      if (payment && slot && payment.parentNode !== slot) {
        if (!slot.querySelector('.eco-co-heading')) {
          slot.appendChild(heading(labels.payment || 'Payment'));
        }
        slot.appendChild(payment);
      }
      if (payment && slot && slot.contains(payment)) document.body.classList.add('eco-payment-moved');
      /* Idempotent shipping render (v1.16.17). Woo's update_checkout
         fragment replaces the review TABLE, which carries a brand-new
         ul#shipping_method, while the previous list already lives in
         our slot (moved out of the old table). Appending the new one
         without removing the old stacked a fresh set of delivery
         cards on every refresh: 3 on load, 6 after Woo's auto
         update_checkout, 9 after selecting a method. Always keep
         exactly one list — the newest fragment list when present
         (it carries Woo's checked state), otherwise the slot's —
         and remove every other copy, wherever it sits. Running
         moveNodes() any number of times now changes nothing. */
      var shipSlot = form.querySelector('[data-eco-co-shipping-slot]');
      var shippingLists = form.querySelectorAll('ul#shipping_method');
      var shippingList = form.querySelector('#order_review ul#shipping_method') ||
        (shipSlot ? shipSlot.querySelector('ul#shipping_method') : null) ||
        shippingLists[0] || null;
      if (shippingList && shipSlot) {
        shippingLists.forEach(function (list) {
          if (list !== shippingList) list.remove();
        });
        if (shippingList.parentNode !== shipSlot) shipSlot.appendChild(shippingList);
        var methodCount = shippingList.querySelectorAll('li').length;
        var shipTitles = shipSlot.querySelectorAll('.eco-co-shipping-title');
        var shipTitle = shipTitles[0] || null;
        shipTitles.forEach(function (t, i) { if (i > 0) t.remove(); });
        if (methodCount >= 1 && !shipTitle) {
          shipTitle = document.createElement('div');
          shipTitle.className = 'eco-co-shipping-title';
          shipTitle.innerHTML = '<span>Delivery method</span>' + deliveryInfoHtml();
          shipSlot.insertBefore(shipTitle, shippingList);
        } else if (methodCount < 1 && shipTitle) shipTitle.remove();
        shipSlot.classList.toggle('has-methods', methodCount > 0);
        var row = form.querySelector('#order_review tr.shipping td');
        if (row) {
          var chosens = row.querySelectorAll('.eco-co-shipping-chosen');
          chosens.forEach(function (c, i) { if (i > 0) c.remove(); });
          if (!chosens.length) {
            var chosen = document.createElement('span');
            chosen.className = 'eco-co-shipping-chosen';
            row.appendChild(chosen);
          }
        }
      }
      var shipHead = form.querySelector('#order_review tr.shipping th');
      if (shipHead && labels.delivery) shipHead.textContent = labels.delivery;
      var chosenEl = form.querySelector('.eco-co-shipping-chosen');
      if (chosenEl) {
        var checked = form.querySelector('ul#shipping_method input:checked') ||
          form.querySelector('ul#shipping_method input');
        var label = checked ? form.querySelector('label[for="' + checked.id + '"]') : null;
        var lbl = label ? label.textContent.replace(/\s+/g, ' ').trim() : '';
        var amt = lbl.match(/(?:৳|Tk\.?|BDT)\s*[\d,]+(?:\.\d{1,2})?|Free/i);
        chosenEl.textContent = amt ? amt[0].trim() : lbl;
      }
      /* v1.16.12 Boss: no coupon at the top of checkout. The coupon
         form lives inside the summary section below Place order
         (mobile) / the summary rail (desktop), collapsed behind a
         smart "Have a coupon?" toggle. Woo's top toggle is hidden. */
      document.querySelectorAll('.woocommerce-form-coupon-toggle').forEach(function (n) { n.style.display = 'none'; });
      var review = form.querySelector('#order_review');
      /* v1.16.14: own coupon UI. Root of dead toggle: Woo's coupon
         <form> was moved INSIDE form.checkout (nested form) — the
         browser/Woo JS kept it display:none and submit was invalid,
         so opening the toggle showed nothing. Own input+Apply posts
         to Woo's apply_coupon AJAX with its nonce; invalid codes
         surface Woo's error message inline. */
      var wooCoupon = document.querySelector('form.woocommerce-form-coupon');
      if (wooCoupon) wooCoupon.style.display = 'none';
      if (review && !review.querySelector('.eco-co-coupon')) {
        var box = document.createElement('div');
        box.className = 'eco-co-coupon';
        box.innerHTML = '<button type="button" class="eco-co-coupon__toggle" aria-expanded="false">Have a coupon?<span aria-hidden="true">+</span></button>' +
          '<div class="eco-co-coupon__panel" hidden>' +
          '<input type="text" class="eco-co-coupon__input" placeholder="Coupon code" autocomplete="off" autocapitalize="characters">' +
          '<button type="button" class="eco-co-coupon__apply">Apply</button></div>' +
          '<p class="eco-co-coupon__msg" role="status" aria-live="polite"></p>';
        review.appendChild(box);
        var toggle = box.querySelector('.eco-co-coupon__toggle');
        var panel = box.querySelector('.eco-co-coupon__panel');
        var input = box.querySelector('.eco-co-coupon__input');
        var applyBtn = box.querySelector('.eco-co-coupon__apply');
        var msg = box.querySelector('.eco-co-coupon__msg');
        toggle.addEventListener('click', function () {
          var open = panel.hidden;
          panel.hidden = !open;
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
          toggle.querySelector('span').textContent = open ? '\u2013' : '+';
          if (open) input.focus();
        });
        function couponState() {
          var table = review.querySelector('table.eco-review-table, table.shop_table');
          var discount = table ? table.querySelector('tr.cart-discount, tr.coupon-discount, [class*="cart-discount"]') : null;
          return {
            total: typeof totalText === 'function' ? totalText() : '',
            discount: discount ? discount.textContent.replace(/\s+/g, ' ').trim() : ''
          };
        }
        function applyCoupon() {
          var code = input.value.trim();
          if (!code) { msg.textContent = 'Enter a coupon code.'; msg.className = 'eco-co-coupon__msg is-error'; input.focus(); return; }
          var params = window.wc_checkout_params || {};
          var url = params.ajax_url || '/?wc-ajax=%%endpoint%%';
          url = url.replace('%%endpoint%%', 'apply_coupon');
          var before = couponState();
          applyBtn.disabled = true; applyBtn.textContent = 'Applying\u2026';
          msg.textContent = ''; msg.className = 'eco-co-coupon__msg';
          var body = new URLSearchParams();
          body.set('coupon_code', code);
          body.set('security', params.apply_coupon_nonce || '');
          fetch(url, { method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString() })
            .then(function (r) { return r.text(); })
            .then(function (html) {
              /* v1.16.15: never claim success on absence of an error.
                 Woo's apply_coupon returns notice HTML only; an
                 invalid code must surface as error, and success is
                 proven only by a discount row / changed total after
                 the checkout fragments refresh. */
              var tmp = document.createElement('div'); tmp.innerHTML = html || '';
              var err = tmp.querySelector('.woocommerce-error li, .woocommerce-error, .wc-block-components-notice-banner.is-error, [role="alert"] li, [role="alert"]');
              var ok = tmp.querySelector('.woocommerce-message, .wc-block-components-notice-banner.is-success');
              var plain = tmp.textContent.replace(/\s+/g, ' ').trim();
              if (!err && /does not exist|invalid|expired|not valid|already applied|usage limit|minimum spend|maximum spend|cannot be applied|not applicable/i.test(plain)) {
                err = tmp;
              }
              if (err) {
                msg.textContent = err.textContent.replace(/\s+/g, ' ').trim() || 'This coupon could not be applied.';
                msg.className = 'eco-co-coupon__msg is-error';
                return; /* totals unchanged: no update_checkout/spinner */
              }
              var settled = false;
              function verdict() {
                if (settled) return; settled = true;
                var after = couponState();
                var proven = (!!after.discount && after.discount !== before.discount) ||
                  (!!after.total && !!before.total && after.total !== before.total);
                if (proven) {
                  msg.textContent = ok ? ok.textContent.replace(/\s+/g, ' ').trim() : 'Coupon applied.';
                  msg.className = 'eco-co-coupon__msg is-ok';
                  input.value = '';
                } else {
                  msg.textContent = 'This coupon could not be applied. Check the code and try again.';
                  msg.className = 'eco-co-coupon__msg is-error';
                }
              }
              if (jq) {
                jq(document.body).one('updated_checkout', function () { setTimeout(verdict, 50); });
                jq(document.body).trigger('update_checkout');
                setTimeout(verdict, 4000);
              } else {
                setTimeout(verdict, 600);
              }
            })
            .catch(function () {
              msg.textContent = 'Could not apply the coupon. Try again.';
              msg.className = 'eco-co-coupon__msg is-error';
            })
            .finally(function () { applyBtn.disabled = false; applyBtn.textContent = 'Apply'; });
        }
        applyBtn.addEventListener('click', applyCoupon);
        input.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); }
        });
      }
      paintCards();
    }

    function syncSummary() {
      var total = totalText();
      var topTotal = form.querySelector('[data-eco-co-top-total]');
      if (topTotal && total) topTotal.textContent = total;
      setStickyTotal(total);
      var place = form.querySelector('#place_order');
      if (place && total && !place.disabled) {
        place.textContent = (cfg.placeOrder || 'Place order') + ' · ' + total;
      }
      var topBody = form.querySelector('[data-eco-co-top-body]');
      var topDetails = topBody ? topBody.closest('details') : null;
      /* v1.17.4 flash root: browser form-restoration could reload
         with the top summary <details> open, showing the cloned
         bottom summary expanded for a beat before settling.
         Force closed on first paint; clone lazily on first open
         so no summary content exists in the closed bar at all. */
      if (topDetails && !topDetails.dataset.ecoInit) {
        topDetails.dataset.ecoInit = '1';
        topDetails.removeAttribute('open');
        topDetails.addEventListener('toggle', function () {
          if (topDetails.open) syncSummary();
        });
      }
      var table = form.querySelector('#order_review table.eco-review-table, #order_review table.shop_table');
      if (topBody && table && topDetails && topDetails.open && topBody.dataset.ecoSig !== table.innerHTML.length + ':' + total) {
        topBody.dataset.ecoSig = table.innerHTML.length + ':' + total;
        var clone = table.cloneNode(true);
        clone.querySelectorAll('[id]').forEach(function (n) { n.removeAttribute('id'); });
        clone.querySelectorAll('ul#shipping_method').forEach(function (list) { list.remove(); });
        topBody.innerHTML = '';
        topBody.appendChild(clone);
      }
      observeMain(form.querySelector('#place_order'));
    }

    /* Order note smart-collapsed: no "Additional information"
       title, just an "Add order note (optional)" toggle; opens
       itself when a note already exists. */
    function collapseNote() {
      var wrap = form.querySelector('.woocommerce-additional-fields');
      if (!wrap || wrap.dataset.ecoNote) return;
      var row = wrap.querySelector('#order_comments_field, .eco-co-note');
      if (!row) { wrap.style.display = 'none'; return; }
      wrap.dataset.ecoNote = '1';
      wrap.querySelectorAll('h3').forEach(function (h) { h.remove(); });
      var ta = row.querySelector('textarea');
      var det = document.createElement('details');
      det.className = 'eco-co-note-toggle';
      if (ta && ta.value.trim()) det.open = true;
      var noteMode = (cfg.fieldModes || {}).note || 'optional';
      det.innerHTML = '<summary>Add order note' +
        (noteMode === 'optional' ? ' <span>(optional)</span>' : '') + '</summary>';
      if (noteMode === 'required') det.open = true;
      row.parentNode.insertBefore(det, row);
      det.appendChild(row);
      var label = row.querySelector('label');
      if (label) label.style.display = 'none';
    }
    function trustLine() {
      form.querySelectorAll('.eco-co-trust').forEach(function(n){n.remove();}); return; /* v1.16.14: no COD repeat under Place order */
      var placeRow = form.querySelector('#payment .form-row.place-order');
      if (!placeRow) return;
      var p = document.createElement('p');
      p.className = 'eco-co-trust';
      p.textContent = cfg.trustLine;
      placeRow.appendChild(p);
    }

    var ecoRefreshing = false;
    function refresh() {
      if (ecoRefreshing) return;
      ecoRefreshing = true;
      try { refreshInner(); } finally { ecoRefreshing = false; }
    }
    function refreshInner() {
      paintOptionalLabels();
      initAddress();
      paintPaymentDesc();
      addHeadings();
      collapseNote();
      trustLine();
      initDistrictThana();
      initPhone();
      hideSingleCountry();
      moveNodes();
      syncSummary();
    }

    form.addEventListener('change', function (e) {
      if (e.target.closest('#payment, ul#shipping_method')) paintCards();
      if (e.target.name && e.target.name.indexOf('shipping_method') === 0) moveNodes();
    });
    form.addEventListener('submit', function () {
      var input = form.querySelector('[data-eco-bd-phone]');
      if (input) phoneCheck(input);
    }, true);

    draftRestore();
    refresh();
    if (draftDistrictChanged) triggerUpdate();
    if (jq) jq(document.body).on('updated_checkout', refresh);
    var reviewEl = form.querySelector('#order_review');
    if (reviewEl && window.MutationObserver) {
      var tick = false;
      var reviewObs = new MutationObserver(function () {
        if (tick) return;
        tick = true;
        requestAnimationFrame(function () {
          tick = false;
          /* Our own refresh mutates #order_review (coupon/chosen
             nodes); disconnect while refreshing so we never
             retrigger ourselves. */
          reviewObs.disconnect();
          refresh();
          reviewObs.observe(reviewEl, { childList: true, subtree: false });
        });
      });
      reviewObs.observe(reviewEl, { childList: true, subtree: false });
    }
    return;
  }

  /* ================= Block checkout ================= */
  var block = document.querySelector('.wp-block-woocommerce-checkout, .wc-block-checkout');
  if (!block) return;

  var datalistId = 'eco-thana-list';
  function ensureDatalist() {
    var list = document.getElementById(datalistId);
    if (!list) {
      list = document.createElement('datalist');
      list.id = datalistId;
      document.body.appendChild(list);
    }
    return list;
  }
  function paintDatalist(district) {
    var list = ensureDatalist();
    var options = thanas[district] || [];
    list.innerHTML = options.map(function (name) {
      return '<option value="' + esc(name) + '"></option>';
    }).join('');
  }
  function setReactValue(input, value) {
    var setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');
    if (setter && setter.set) setter.set.call(input, value);
    else input.value = value;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function blockPhoneCheck(input) {
    var wrap = input.closest('.wc-block-components-text-input') || input.parentNode;
    var err = wrap.parentNode.querySelector('.eco-co-error');
    var canonical = parseBdPhone(input.value);
    if (input.value.trim() && !canonical) {
      if (!err) {
        err = document.createElement('span');
        err.className = 'eco-co-error';
        err.setAttribute('role', 'alert');
        wrap.parentNode.insertBefore(err, wrap.nextSibling);
      }
      err.textContent = cfg.phoneHint || 'Enter a valid mobile number, e.g. 01712345678.';
      input.setAttribute('aria-invalid', 'true');
      return;
    }
    if (err) err.remove();
    input.removeAttribute('aria-invalid');
    if (canonical && input.value !== canonical) setReactValue(input, canonical);
  }
  function enhanceBlock() {
    /* Searchable thana: datalist fed by the chosen district select. */
    var districtSelects = block.querySelectorAll('select[id$="-state"], input[id$="-state"]');
    var thanaInputs = block.querySelectorAll('input[id*="eco-fashion-thana"], input[data-eco-thana-input]');
    thanaInputs.forEach(function (input) {
      input.setAttribute('list', datalistId);
      input.setAttribute('autocomplete', 'off');
    });
    districtSelects.forEach(function (sel) {
      var val = sel.value;
      /* Block state combobox may hold code or label; match district name. */
      if (val && !thanas[val]) {
        var match = (cfg.districts || []).filter(function (d) { return d.toLowerCase() === String(val).toLowerCase(); })[0];
        val = match || '';
      }
      paintDatalist(val || '');
      thanaInputs.forEach(function (input) {
        /* Thana only from the chosen district: disabled + cleared
           until a district is picked (when district field is on). */
        if ((cfg.fieldModes || {}).district !== 'hidden') {
          input.disabled = !val;
          input.placeholder = val ? 'Select thana' : 'District first';
        }
      });
      if (!sel.dataset.ecoBound) {
        sel.dataset.ecoBound = '1';
        var onDistrict = function () {
          paintDatalist(sel.value);
          thanaInputs.forEach(function (input) {
            if (input.value && (thanas[sel.value] || []).indexOf(input.value) === -1) setReactValue(input, '');
          });
        };
        sel.addEventListener('change', onDistrict);
        sel.addEventListener('input', onDistrict);
      }
    });
    block.querySelectorAll('input[id$="-phone"], input[autocomplete="tel"]').forEach(function (input) {
      var phoneMode = (cfg.fieldModes || {}).phone || 'required';
      if (phoneMode === 'required') input.setAttribute('aria-required', 'true');
      else input.removeAttribute('aria-required');
      var wrap = input.closest('.wc-block-components-text-input');
      if (wrap) {
if (phoneMode === 'required') wrap.querySelectorAll('label span').forEach(function (n) {
          if (/^\(optional\)$/i.test(n.textContent.trim())) n.remove();
        });
      }
      if (input.dataset.ecoBound) return;
      input.dataset.ecoBound = '1';
      input.setAttribute('inputmode', 'tel');
      input.addEventListener('blur', function () { blockPhoneCheck(input); });
    });
    /* Delivery (i) beside the shipping-methods heading. */
    if ((cfg.deliveryInfo || []).length && !block.querySelector('.eco-co-info')) {
      var shipHead = block.querySelector('.wc-block-checkout__shipping-method .wc-block-components-checkout-step__title, .wc-block-checkout__shipping-fields .wc-block-components-checkout-step__title');
      if (shipHead) {
        var holder = document.createElement('span');
        holder.innerHTML = deliveryInfoHtml();
        shipHead.appendChild(holder.firstChild);
      }
    }
    /* Delivery row always in summary: Woo block hides shipping until
       priced; inject +delivery row, remove once real row appears. */
    var totals = block.querySelector('.wc-block-components-totals-wrapper, .wc-block-checkout__sidebar');
    var hasShip = block.querySelector('.wc-block-components-totals-shipping, [class*="totals-shipping"]');
    var injected = block.querySelector('.eco-co-delivery-row');
    if (hasShip && injected) injected.remove();
    if (!hasShip && injected) {
      /* Show the selected shipping rate amount when Woo has priced
         it in the shipping options but not yet in the summary. */
      var checkedShip = block.querySelector('.wc-block-checkout__shipping-method input[type="radio"]:checked, .wc-block-components-shipping-rates-control input[type="radio"]:checked');
      var shipLabel = checkedShip ? (checkedShip.closest('label') || checkedShip.parentNode) : null;
      var priceMatch = shipLabel ? shipLabel.textContent.match(/(?:৳|Tk\.?|BDT)\s*[\d,]+(?:\.\d{1,2})?/) : null;
      var valEl = injected.querySelector('.wc-block-components-totals-item__value');
      if (valEl) valEl.textContent = priceMatch ? priceMatch[0].trim() : (cfg.deliveryPending || '+ delivery');
    }
    if (!hasShip && totals && !injected) {
      var row = document.createElement('div');
      row.className = 'wc-block-components-totals-item eco-co-delivery-row';
      row.innerHTML = '<span class="wc-block-components-totals-item__label">' + esc(cfg.deliveryLabel || 'Delivery') + '</span>' +
        '<span class="wc-block-components-totals-item__value">' + esc(cfg.deliveryPending || '+ delivery') + '</span>';
      var footer = totals.querySelector('.wc-block-components-totals-footer-item');
      if (footer) footer.parentNode.insertBefore(row, footer); else totals.appendChild(row);
    }
    var place = block.querySelector('.wc-block-components-checkout-place-order-button');
    observeMain(place);
    var totalEl = block.querySelector('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value');
    if (totalEl) setStickyTotal(totalEl.textContent.trim());
  }
  enhanceBlock();
  if (window.MutationObserver) {
    var blockTick = false;
    new MutationObserver(function () {
      if (blockTick) return;
      blockTick = true;
      requestAnimationFrame(function () { blockTick = false; enhanceBlock(); });
    }).observe(block, { childList: true, subtree: true });
  }
})();
