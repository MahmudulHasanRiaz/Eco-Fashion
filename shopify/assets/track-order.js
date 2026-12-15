/* Order tracking — dual number (Shopify OR EcoMate) + phone.
   Posts to the EcoMate app proxy endpoint (section data-endpoint, from
   Theme settings). The app does the phone match server-side; this file
   only renders what it returns. A phone mismatch and a missing order get
   the same generic message — existence is never revealed. No status is
   ever invented here: endpoint missing/404 = "not connected" state.
   Status contract: data.status/statusLabel is the PHYSICAL EcoMate
   order status (returned = goods physically came back). Money state
   is separate (data.paymentLabel, e.g. "Refunded") — a refunded
   payment must never be rendered as Returned. */
(function () {
  'use strict';
  var STEPS = ['Order placed', 'Preparing', 'On its way', 'Delivered'];

  function asciiDigits(s) {
    return String(s == null ? '' : s)
      .replace(/[০-৯]/g, function (d) { return String(d.charCodeAt(0) - 0x09e6); })
      .replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); });
  }
  /* BD mobile -> +8801XXXXXXXXX, or null. Mirrors the app server rule. */
  function normalizeBdPhone(raw) {
    var s = asciiDigits(raw).replace(/[\s\-()]/g, '');
    if (s.charAt(0) === '+') s = s.slice(1);
    s = s.replace(/\D/g, '');
    if (s.indexOf('00880') === 0) s = '0' + s.slice(5);
    else if (s.indexOf('880') === 0) s = '0' + s.slice(3);
    return /^01[3-9]\d{8}$/.test(s) ? '+88' + s : null;
  }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function fmtDate(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    if (isNaN(d.getTime())) return '';
    try {
      return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Dhaka' });
    } catch (e) { return d.toDateString(); }
  }
  function fmtTotal(total) {
    if (!total || total.amount == null) return '';
    var amount = Number(total.amount);
    if (isNaN(amount)) return '';
    var cur = total.currency || 'BDT';
    try {
      return new Intl.NumberFormat('en-BD', { style: 'currency', currency: cur, maximumFractionDigits: amount % 1 ? 2 : 0 }).format(amount);
    } catch (e) { return cur + ' ' + amount; }
  }

  function renderNotice(result, title, body) {
    result.innerHTML = '';
    var panel = el('div', 'track-panel track-panel--notice');
    var titleP = el('p');
    titleP.appendChild(el('strong', null, title));
    panel.appendChild(titleP);
    if (body) panel.appendChild(el('p', null, body));
    result.appendChild(panel);
  }
  function renderLoading(result) {
    result.innerHTML = '';
    var panel = el('div', 'track-panel track-skeleton');
    panel.setAttribute('aria-busy', 'true');
    panel.appendChild(el('span', 'track-skel track-skel--pill'));
    panel.appendChild(el('span', 'track-skel track-skel--line'));
    panel.appendChild(el('span', 'track-skel track-skel--line track-skel--short'));
    panel.appendChild(el('span', 'sr-only', 'Checking your order…'));
    result.appendChild(panel);
  }
  function renderOrder(result, data) {
    result.innerHTML = '';
    var panel = el('div', 'track-panel track-result');

    var head = el('div', 'track-result__head');
    var pill = el('span', 'track-pill' + (data.terminal ? ' track-pill--terminal' : ''), data.statusLabel || data.status || 'Order update');
    head.appendChild(pill);
    var placed = fmtDate(data.placedAt);
    if (placed) head.appendChild(el('span', 'track-result__date', 'Placed ' + placed));
    panel.appendChild(head);

    var numbers = el('dl', 'track-numbers');
    if (data.shopifyOrderNumber) {
      numbers.appendChild(el('dt', null, 'Shopify order'));
      numbers.appendChild(el('dd', null, data.shopifyOrderNumber));
    }
    if (data.ecomateOrderNumber) {
      numbers.appendChild(el('dt', null, 'EcoMate order'));
      numbers.appendChild(el('dd', null, data.ecomateOrderNumber));
    }
    if (numbers.children.length) panel.appendChild(numbers);

    var meta = [];
    /* Payment state is shown separately from the physical status:
       "Refunded" here means money went back, not goods. */
    if (data.paymentLabel) meta.push('Payment: ' + data.paymentLabel);
    if (data.itemCount != null) meta.push(data.itemCount + (data.itemCount === 1 ? ' item' : ' items'));
    var total = fmtTotal(data.total);
    if (total) meta.push('Total ' + total);
    if (meta.length) panel.appendChild(el('p', 'track-result__meta', meta.join(' · ')));

    if (data.status === 'refunded' || data.status === 'partially_refunded') {
      /* Defensive: an app returning the Shopify FINANCIAL status as the
         order status. Refund is payment-only — say money, never goods. */
      panel.appendChild(el('p', 'track-result__note',
        'The payment for this order was refunded. If you need help, please contact us with your order number.'));
    } else if (data.terminal || data.timelineStage == null) {
      panel.appendChild(el('p', 'track-result__note',
        'This order is ' + String(data.statusLabel || 'closed').toLowerCase() + '. If you need help, please contact us with your order number.'));
    } else {
      var stage = Math.max(0, Math.min(STEPS.length - 1, Number(data.timelineStage) || 0));
      var delivered = data.status === 'delivered';
      var ol = el('ol', 'track-timeline');
      STEPS.forEach(function (label, i) {
        var state = delivered || i < stage ? 'is-done' : i === stage ? 'is-current' : 'is-upcoming';
        var li = el('li', 'track-step ' + state);
        li.appendChild(el('span', 'track-step__dot', delivered || i < stage ? '✓' : ''));
        li.appendChild(el('span', 'track-step__label', label));
        if (state === 'is-current') li.setAttribute('aria-current', 'step');
        ol.appendChild(li);
      });
      panel.appendChild(ol);
      var updated = fmtDate(data.updatedAt);
      if (updated && data.updatedAt !== data.placedAt) {
        panel.appendChild(el('p', 'track-result__note', 'Last updated ' + updated + '.'));
      }
    }

    if (data.tracking && (data.tracking.url || data.tracking.number)) {
      var t = el('p', 'track-result__note');
      var label = [data.tracking.company, data.tracking.number].filter(Boolean).join(' · ');
      if (data.tracking.url && /^https?:\/\//i.test(data.tracking.url)) {
        var a = el('a', null, 'Track shipment' + (label ? ' (' + label + ')' : ''));
        a.href = data.tracking.url; a.target = '_blank'; a.rel = 'noopener';
        t.appendChild(a);
      } else if (label) {
        t.textContent = 'Courier: ' + label;
      }
      if (t.children.length || t.textContent) panel.appendChild(t);
    }
    result.appendChild(panel);
  }

  function init(form) {
    var section = form.closest('section') || document;
    var result = section.querySelector('[data-track-result]');
    var numberInput = form.querySelector('[data-track-number]');
    var phoneInput = form.querySelector('[data-track-phone]');
    var errorBox = form.querySelector('[data-track-error]');
    var submit = form.querySelector('[data-track-submit]');
    var submitLabel = form.querySelector('[data-track-submit-label]');
    var endpoint = (form.getAttribute('data-endpoint') || '').trim();
    if (!result || !numberInput || !phoneInput || !endpoint) return;

    /* Prefill the order number from ?order= (thank-you / email links).
       Never prefill or auto-submit the phone. */
    try {
      var q = new URLSearchParams(location.search).get('order');
      if (q && !numberInput.value) numberInput.value = q.slice(0, 64);
    } catch (e) { /* older browser: manual entry still works */ }

    function showError(msg) {
      if (!errorBox) return;
      errorBox.textContent = msg || '';
      errorBox.hidden = !msg;
    }
    var inFlight = false;
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (inFlight) return;
      var orderNumber = asciiDigits(numberInput.value).trim();
      var phone = normalizeBdPhone(phoneInput.value);
      if (!orderNumber) { showError('Enter your order number.'); numberInput.focus(); return; }
      if (!phone) { showError('Enter a valid mobile number, like 01712345678.'); phoneInput.focus(); return; }
      showError('');
      inFlight = true;
      if (submit) submit.disabled = true;
      if (submitLabel) submitLabel.textContent = 'Checking…';
      renderLoading(result);

      var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var timer = controller ? setTimeout(function () { controller.abort(); }, 15000) : null;
      fetch(endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ orderNumber: orderNumber, phone: phone }),
        signal: controller ? controller.signal : undefined
      }).then(function (res) {
        return res.text().then(function (text) {
          var data = null;
          try { data = JSON.parse(text); } catch (e) { /* Shopify 404 HTML when no app proxy */ }
          return { status: res.status, data: data };
        });
      }).then(function (out) {
        if (out.status === 200 && out.data && out.data.found) { renderOrder(result, out.data); return; }
        if (out.status === 404 && out.data && out.data.error === 'not_found') {
          renderNotice(result, 'We could not find that order.',
            'Check the order number and the phone number used for the order, then try again. Either your Shopify or your EcoMate order number works.');
          return;
        }
        if (out.status === 429) {
          renderNotice(result, 'Too many tries.', 'Please wait a few minutes and try again.');
          return;
        }
        if (out.status === 404 || out.status === 501 || (out.data && out.data.error === 'app_not_connected')) {
          renderNotice(result, 'Order tracking is not connected on this store yet.',
            'Please contact us with your order number and we will check it for you.');
          return;
        }
        renderNotice(result, 'We could not check your order right now.', 'Please try again in a moment.');
      }).catch(function () {
        renderNotice(result, 'We could not check your order right now.',
          'Check your connection and try again.');
      }).then(function () {
        if (timer) clearTimeout(timer);
        inFlight = false;
        if (submit) submit.disabled = false;
        if (submitLabel) submitLabel.textContent = 'Track order';
      });
    });
  }

  function boot() {
    document.querySelectorAll('[data-track-order]').forEach(init);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
