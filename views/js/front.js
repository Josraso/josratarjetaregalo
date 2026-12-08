/**
 * josratarjetaregalo - ficha de la tarjeta regalo: entrega, destinatario, mensaje, diseño,
 * vista previa y su propio "Añadir al carrito" al final.
 * Sin campos con nombre: así el formulario de la plantilla no los recoge ni recarga la ficha.
 *
 * @author josra
 */
(function () {
  'use strict';

  var D = window.jtrData;
  if (!D) { return; }

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  var fmt;
  try { fmt = new Intl.NumberFormat(D.locale || 'es-ES', { style: 'currency', currency: D.currency || 'EUR' }); } catch (e) { fmt = null; }
  function eur(n) { return fmt ? fmt.format(n) : (Math.round(n * 100) / 100).toFixed(2).replace('.', ',') + ' €'; }
  function dmy(iso) { var p = String(iso || '').split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : ''; }

  var T = D.texts;
  var state = {
    mode: 'recipient',
    when: 'now',
    date: '',
    amount: D.free ? 0 : D.value,
    design: D.defaultDesign,
    qty: 1,
    adding: false
  };

  /* ---------------- Montaje ---------------- */

  var root = document.createElement('section');
  root.className = 'jtr';
  root.setAttribute('aria-label', T.title);
  var step = 0;
  function num() { step += 1; return step + '. '; }

  var html = '';
  if (D.free) {
    html += '<div class="jtr-step"><div class="jtr-label"><b>' + num() + esc(T.howMuch) + '</b><span class="jtr-hint">' + esc(T.between) + '</span></div>' +
      '<div class="jtr-amounts"><div class="jtr-chips" data-r="quick"></div>' +
      '<label class="jtr-amount"><input type="number" inputmode="decimal" min="' + D.free.min + '" max="' + D.free.max + '" step="1" data-r="amount" placeholder="' + esc(T.other) + '"><span>' + esc(D.currencySign) + '</span></label></div></div>';
  }
  html +=
    '<div class="jtr-step"><div class="jtr-label"><b>' + num() + esc(T.how) + '</b></div>' +
      '<div class="jtr-grid">' +
        '<button type="button" class="jtr-card" data-mode="recipient"><span class="jtr-card__big">' + esc(T.byEmail) + '</span><span class="jtr-card__sub">' + esc(T.byEmailSub) + '</span></button>' +
        '<button type="button" class="jtr-card" data-mode="buyer"><span class="jtr-card__big">' + esc(T.toMe) + '</span><span class="jtr-card__sub">' + esc(T.toMeSub) + '</span></button>' +
      '</div></div>' +
    '<div class="jtr-step"><div class="jtr-label"><b>' + num() + esc(T.forWho) + '</b></div>' +
      '<div class="jtr-fields">' +
        '<label class="jtr-field"><span data-r="rname-label">' + esc(T.name) + '</span><input type="text" maxlength="128" autocomplete="off" data-r="rname"></label>' +
        '<label class="jtr-field" data-only="recipient"><span>' + esc(T.email) + '</span><input type="email" maxlength="255" autocomplete="off" data-r="remail"></label>' +
      '</div>' +
      (D.allowSchedule ? '<div class="jtr-when" data-only="recipient"><span class="jtr-when__label">' + esc(T.when) + '</span><div class="jtr-chips">' +
        '<button type="button" class="jtr-chip" data-when="now">' + esc(T.whenNow) + '</button>' +
        '<button type="button" class="jtr-chip" data-when="date">' + esc(T.whenDate) + '</button>' +
        '<input type="date" min="' + esc(D.today) + '" max="' + esc(D.maxDate) + '" data-r="date" hidden></div></div>' : '') +
    '</div>' +
    '<div class="jtr-step"><div class="jtr-label"><b>' + num() + esc(T.message) + '</b><span class="jtr-hint" data-r="count"></span></div>' +
      '<div class="jtr-fields jtr-fields--1">' +
        '<label class="jtr-field"><span>' + esc(T.from) + '</span><input type="text" maxlength="128" data-r="sender" value="' + esc(D.senderName) + '"></label>' +
        '<label class="jtr-field"><span>' + esc(T.text) + '</span><textarea rows="3" maxlength="' + D.msgMax + '" data-r="msg" placeholder="' + esc(T.textPh) + '"></textarea></label>' +
      '</div></div>' +
    '<div class="jtr-step"><div class="jtr-label"><b>' + num() + esc(T.design) + '</b></div><div class="jtr-designs" data-r="designs"></div></div>' +
    '<div class="jtr-summary" data-r="summary" aria-live="polite"></div>' +
    '<div class="jtr-actions"><div class="jtr-stepper"><button type="button" data-r="minus" aria-label="' + esc(T.less) + '">−</button><output data-r="qty">1</output><button type="button" data-r="plus" aria-label="' + esc(T.more) + '">+</button></div>' +
      '<button type="button" class="jtr-btn" data-r="add">' + esc(T.add) + '</button></div>' +
    '<div class="jtr-msg" data-r="out" role="status"></div>' +
    '<p class="jtr-note">' + esc(T.note) + '</p>';
  root.innerHTML = html;

  function R(name) { return root.querySelector('[data-r="' + name + '"]'); }
  function val(name) { var el = R(name); return el ? String(el.value || '').trim() : ''; }

  /** Formulario de la ficha de esta tarjeta (el de la plantilla) */
  function productForm() {
    var forms = $$('form');
    for (var i = 0; i < forms.length; i++) {
      var f = forms[i].querySelector('input[name="id_product"]');
      if (f && +f.value === D.idProduct && forms[i].querySelector('[data-button-action="add-to-cart"], .product-add-to-cart, [name="qty"]')) { return forms[i]; }
    }
    return $('#add-to-cart-or-refresh');
  }

  function place() {
    if (document.body.contains(root)) { return; }
    var custom = $('[data-jtr-mount="custom"]');
    var formEl = productForm();
    var mount = $('[data-jtr-mount]');
    // Debajo del precio, en el sitio de las variantes (dentro del formulario, pero sin campos con nombre)
    var variants = formEl ? formEl.querySelector('.product-variants') : null;
    var addBlock = formEl ? formEl.querySelector('.product-add-to-cart') : null;
    if (custom) { custom.appendChild(root); }
    else if (variants && variants.parentNode) { variants.parentNode.insertBefore(root, variants); }
    else if (addBlock && addBlock.parentNode) { addBlock.parentNode.insertBefore(root, addBlock); }
    else if (formEl && formEl.parentNode) { formEl.parentNode.insertBefore(root, formEl); }
    else if (mount) { mount.appendChild(root); }
    else { return; }
    document.documentElement.classList.add('jtr-on');
    if (D.free) { document.documentElement.classList.add('jtr-free'); }
    hideNative();
  }

  /** El botón y la cantidad de la plantilla no sirven aquí: la tarjeta necesita sus datos */
  function hideNative() {
    var formEl = productForm();
    if (!formEl) { return; }
    $$('.product-add-to-cart, .product-quantity, [data-button-action="add-to-cart"]', formEl).forEach(function (el) {
      if (!el.contains(root)) { el.classList.add('jtr-hidden'); }
    });
  }

  /* ---------------- Pintar ---------------- */

  function renderQuick() {
    if (!D.free) { return; }
    R('quick').innerHTML = D.free.quick.map(function (n) {
      return '<button type="button" class="jtr-chip" data-amount="' + n + '" aria-pressed="' + (n === state.amount) + '">' + esc(eur(n)) + '</button>';
    }).join('');
  }

  function renderModes() {
    $$('[data-mode]', root).forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-mode') === state.mode)); });
    $$('[data-only="recipient"]', root).forEach(function (el) { el.hidden = state.mode !== 'recipient'; });
    $$('[data-when]', root).forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-when') === state.when)); });
    var date = R('date');
    if (date) { date.hidden = state.when !== 'date'; }
    R('rname-label').textContent = state.mode === 'recipient' ? T.name : T.nameOptional;
  }

  function renderDesigns() {
    R('designs').innerHTML = D.designs.map(function (d) {
      return '<button type="button" class="jtr-design" data-design="' + esc(d.key) + '" aria-pressed="' + (d.key === state.design) + '" title="' + esc(d.name) + '">' +
        '<img src="' + esc(d.url) + '" alt="" loading="lazy"><span>' + esc(d.name) + '</span></button>';
    }).join('');
  }

  function designUrl() {
    for (var i = 0; i < D.designs.length; i++) { if (D.designs[i].key === state.design) { return D.designs[i].url; } }
    return D.designs.length ? D.designs[0].url : '';
  }

  function renderCount() {
    R('count').textContent = val('msg').length + '/' + D.msgMax;
  }

  function renderSummary() {
    var amount = state.amount > 0 ? eur(state.amount) : (D.free ? '—' : '');
    var who = val('rname');
    var from = val('sender');
    var msg = val('msg');
    var line;
    if (state.mode === 'recipient') {
      line = T.sumEmail.replace('%s', val('remail') || '…') + ' ' +
        (state.when === 'date' && state.date ? T.sumOn.replace('%s', dmy(state.date)) : T.sumNow);
    } else {
      line = T.sumMe;
    }
    R('summary').innerHTML =
      '<div class="jtr-preview" style="background-image:url(\'' + esc(designUrl()) + '\')"><span class="jtr-preview__amount">' + esc(amount) + '</span></div>' +
      '<div class="jtr-summary__text">' +
        '<p class="jtr-summary__big">' + esc(amount ? T.sumCard.replace('%s', amount) : T.title) + (who ? ' ' + esc(T.sumFor.replace('%s', who)) : '') + '</p>' +
        '<p class="jtr-row">' + esc(line) + '</p>' +
        (from ? '<p class="jtr-row">' + esc(T.sumFrom.replace('%s', from)) + '</p>' : '') +
        (msg ? '<p class="jtr-row jtr-row--msg">«' + esc(msg.length > 90 ? msg.slice(0, 90) + '…' : msg) + '»</p>' : '') +
      '</div>';
    R('qty').textContent = state.qty;
    R('add').disabled = state.adding;
    R('add').textContent = state.adding ? T.adding : (state.qty > 1 ? T.addN.replace('%d', state.qty) : T.add);
  }

  function renderAll() {
    renderQuick(); renderModes(); renderDesigns(); renderCount(); renderSummary();
  }

  function say(text, ok) {
    var m = R('out');
    m.textContent = text || '';
    m.className = 'jtr-msg' + (text ? (ok ? ' is-ok' : ' is-err') : '');
  }

  function fail(text, focus) {
    say(text, false);
    if (focus) { focus.classList.add('is-bad'); focus.focus(); }
    return false;
  }

  function validate() {
    $$('.is-bad', root).forEach(function (el) { el.classList.remove('is-bad'); });
    if (D.free && !(state.amount >= D.free.min && state.amount <= D.free.max)) { return fail(T.errAmount, R('amount')); }
    if (state.mode === 'recipient') {
      if (!val('rname')) { return fail(T.errName, R('rname')); }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('remail'))) { return fail(T.errEmail, R('remail')); }
      if (state.when === 'date' && !state.date) { return fail(T.errDate, R('date')); }
    }
    return true;
  }

  /* ---------------- Carrito ---------------- */

  function add() {
    if (state.adding) { return; }
    if (!validate()) { root.scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    say('');
    state.adding = true; renderSummary();
    var data = {
      token: D.token,
      jtr_product: D.idProduct,
      qty: state.qty,
      mode: state.mode,
      recipient_name: val('rname'),
      recipient_email: state.mode === 'recipient' ? val('remail') : '',
      send_date: state.mode === 'recipient' && state.when === 'date' ? state.date : '',
      sender_name: val('sender'),
      message: val('msg'),
      design: state.design,
      amount: D.free ? state.amount : ''
    };
    var body = Object.keys(data).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(data[k]); }).join('&');
    // Combinación elegida (productos propios marcados como tarjeta)
    var formEl = productForm();
    if (formEl) {
      $$('[name^="group["]', formEl).forEach(function (el) {
        if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) { return; }
        body += '&' + encodeURIComponent(el.name) + '=' + encodeURIComponent(el.value);
      });
    }
    fetch(D.ajax, {
      method: 'POST', credentials: 'same-origin', body: body,
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', Accept: 'application/json' }
    }).then(function (r) { return r.json(); }).then(function (resp) {
      if (!resp || resp.hasError) { throw new Error(resp && resp.errors ? resp.errors.join(' ') : T.errGeneric); }
      if (window.prestashop && typeof window.prestashop.emit === 'function') {
        window.prestashop.emit('updateCart', {
          reason: { idProduct: resp.id_product, idProductAttribute: resp.id_product_attribute, idCustomization: resp.id_customization, linkAction: 'add-to-cart', cart: resp.cart },
          resp: resp
        });
      } else if (resp.cart_url) {
        window.location.href = resp.cart_url;
      }
      say(T.added, true);
    }).catch(function (e) {
      say(e && e.message ? e.message : T.errGeneric, false);
    }).then(function () {
      setTimeout(function () { state.adding = false; renderSummary(); }, 300);
    });
  }

  /* ---------------- Eventos ---------------- */

  root.addEventListener('click', function (e) {
    var t = e.target.closest('button');
    if (!t || !root.contains(t)) { return; }
    e.preventDefault();
    if (t.hasAttribute('data-mode')) {
      state.mode = t.getAttribute('data-mode'); renderModes(); renderSummary();
    } else if (t.hasAttribute('data-when')) {
      state.when = t.getAttribute('data-when'); renderModes(); renderSummary();
      if (state.when === 'date' && R('date')) { R('date').focus(); }
    } else if (t.hasAttribute('data-design')) {
      state.design = t.getAttribute('data-design'); renderDesigns(); renderSummary();
    } else if (t.hasAttribute('data-amount')) {
      state.amount = +t.getAttribute('data-amount'); if (R('amount')) { R('amount').value = ''; } renderQuick(); renderSummary();
    } else if (t.getAttribute('data-r') === 'minus') {
      state.qty = Math.max(1, state.qty - 1); renderSummary();
    } else if (t.getAttribute('data-r') === 'plus') {
      state.qty = Math.min(20, state.qty + 1); renderSummary();
    } else if (t.getAttribute('data-r') === 'add') {
      add();
    }
  });

  root.addEventListener('input', function (e) {
    var r = e.target.getAttribute('data-r');
    e.target.classList.remove('is-bad');
    if (r === 'amount') {
      state.amount = parseFloat(String(e.target.value).replace(',', '.')) || 0; renderQuick();
    } else if (r === 'date') {
      state.date = e.target.value;
    } else if (r === 'msg') {
      renderCount();
    }
    renderSummary();
  });
  root.addEventListener('change', function (e) {
    if (e.target.getAttribute('data-r') === 'date') { state.date = e.target.value; renderSummary(); }
    // Que la plantilla no recargue la ficha por un cambio en nuestros campos
    e.stopPropagation();
  });
  root.addEventListener('keydown', function (e) {
    // Intro no envía el formulario de la plantilla
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') { e.preventDefault(); }
  });

  // Cualquier otro "Añadir al carrito" de esta tarjeta (barra fija de la plantilla, etc.) pasa por aquí
  document.addEventListener('click', function (e) {
    if (!e.target || !e.target.closest || root.contains(e.target) || !document.body.contains(root)) { return; }
    var b = e.target.closest('[data-button-action="add-to-cart"]');
    if (!b) { return; }
    var f = b.closest('form');
    var id = f ? f.querySelector('input[name="id_product"]') : null;
    if (f && (!id || +id.value !== D.idProduct)) { return; }
    e.preventDefault(); e.stopPropagation(); if (e.stopImmediatePropagation) { e.stopImmediatePropagation(); }
    add();
  }, true);
  document.addEventListener('submit', function (e) {
    var id = e.target && e.target.querySelector ? e.target.querySelector('input[name="id_product"]') : null;
    if (id && +id.value === D.idProduct && document.body.contains(root)) {
      e.preventDefault(); e.stopPropagation(); if (e.stopImmediatePropagation) { e.stopImmediatePropagation(); }
    }
  }, true);

  /** Productos propios con combinaciones: el importe es el precio de la combinación elegida */
  function readThemePrice() {
    if (D.free || D.isNominal) { return; }
    var el = $('.current-price-value[content], [itemprop="price"][content]');
    var n = el ? parseFloat(el.getAttribute('content')) : NaN;
    if (n > 0) { state.amount = n; }
  }

  function init() {
    if (D.accent) {
      root.style.setProperty('--jtr-accent', D.accent);
      var h = D.accent.replace('#', '');
      root.style.setProperty('--jtr-accent-soft', 'rgba(' + parseInt(h.substr(0, 2), 16) + ',' + parseInt(h.substr(2, 2), 16) + ',' + parseInt(h.substr(4, 2), 16) + ',.1)');
    }
    readThemePrice();
    place();
    if (!document.body.contains(root)) { return; }
    renderAll();
    if (window.prestashop && typeof window.prestashop.on === 'function') {
      // La plantilla vuelve a pintar trozos de la ficha al cambiar cantidad o combinación
      window.prestashop.on('updatedProduct', function () { place(); hideNative(); readThemePrice(); renderSummary(); });
    }
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
