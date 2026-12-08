/**
 * Tarjetas regalo: personalización en la ficha con su propio botón "Añadir al carrito" al final.
 * El botón del tema se oculta en la ficha de la tarjeta; si algún botón del tema se pulsa igualmente
 * (barra fija, por ejemplo), se valida y se añade con los datos del bloque.
 * @author josra
 */
(function () {
  'use strict';

  function box() {
    return document.getElementById('josratr-box');
  }

  function val(id) {
    var el = document.getElementById(id);
    return el ? String(el.value || '').trim() : '';
  }

  function checked(name) {
    var el = document.querySelector('input[name="' + name + '"]:checked');
    return el ? el.value : '';
  }

  function showError(message) {
    var b = box();
    if (!b) {
      return;
    }
    var el = b.querySelector('.josratr-error');
    if (!message) {
      el.style.display = 'none';
      el.textContent = '';
      return;
    }
    el.textContent = message;
    el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  /** Formulario nativo de la ficha (el que lleva id_product de esta tarjeta) */
  function productForm() {
    var b = box();
    if (!b) {
      return null;
    }
    var forms = document.querySelectorAll('form');
    for (var i = 0; i < forms.length; i++) {
      var idField = forms[i].querySelector('input[name="id_product"]');
      if (idField && String(idField.value) === String(b.getAttribute('data-id-product')) && forms[i].querySelector('[name^="group["], [name="qty"], [data-button-action="add-to-cart"]')) {
        return forms[i];
      }
    }
    return document.getElementById('add-to-cart-or-refresh');
  }

  function nativeButtons() {
    var form = productForm();
    return form ? form.querySelectorAll('[data-button-action="add-to-cart"], button.add-to-cart') : [];
  }

  /**
   * Oculta el botón del tema (con su cantidad) y deja el bloque donde estaba ese botón, para
   * que el único "Añadir al carrito" visible sea el del final del bloque.
   */
  function placeBox() {
    var all = document.querySelectorAll('.josratr-box');
    for (var i = 1; i < all.length; i++) {
      all[i].parentNode.removeChild(all[i]);
    }
    var b = box();
    if (!b) {
      return;
    }
    var buttons = nativeButtons();
    for (var j = 0; j < buttons.length; j++) {
      var anchor = buttons[j].closest('.product-add-to-cart') || buttons[j].closest('.add') || buttons[j];
      if (anchor.contains(b)) {
        anchor = buttons[j];
      }
      anchor.classList.add('josratr-native-hidden');
      if (j === 0 && anchor.parentNode && anchor.previousElementSibling !== b && !anchor.contains(b)) {
        anchor.parentNode.insertBefore(b, anchor);
      }
    }
  }

  function refreshMode() {
    var b = box();
    if (!b) {
      return;
    }
    b.classList.toggle('is-buyer', checked('josratr_mode') === 'buyer');
    var modes = b.querySelectorAll('.josratr-mode');
    for (var i = 0; i < modes.length; i++) {
      var input = modes[i].querySelector('input');
      modes[i].classList.toggle('is-selected', !!(input && input.checked));
    }
  }

  function refreshCounter() {
    var b = box();
    var counter = b ? b.querySelector('.josratr-counter span') : null;
    if (counter) {
      counter.textContent = val('josratr-message').length;
    }
  }

  function refreshDesigns() {
    var b = box();
    if (!b) {
      return;
    }
    var labels = b.querySelectorAll('.josratr-design');
    for (var i = 0; i < labels.length; i++) {
      var input = labels[i].querySelector('input');
      labels[i].classList.toggle('is-selected', !!(input && input.checked));
    }
  }

  function validate(b) {
    if (b.getAttribute('data-free') === '1') {
      var input = document.getElementById('josratr-amount');
      var amount = parseFloat(val('josratr-amount').replace(',', '.'));
      var min = parseFloat(input.getAttribute('min'));
      var max = parseFloat(input.getAttribute('max'));
      if (!amount || amount < min || amount > max) {
        input.focus();
        var help = b.querySelector('[data-amount-help]');
        return help ? help.textContent : '';
      }
    }
    if (checked('josratr_mode') !== 'buyer') {
      if (!val('josratr-recipient-name')) {
        document.getElementById('josratr-recipient-name').focus();
        return b.getAttribute('data-error-name');
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('josratr-recipient-email'))) {
        document.getElementById('josratr-recipient-email').focus();
        return b.getAttribute('data-error-email');
      }
    }
    return '';
  }

  function submit() {
    var b = box();
    if (!b) {
      return;
    }
    var problem = validate(b);
    if (problem) {
      showError(problem);
      return;
    }
    showError('');
    var button = document.getElementById('josratr-add');
    var form = productForm();

    var data = new URLSearchParams();
    data.append('token', b.getAttribute('data-token'));
    data.append('id_product', b.getAttribute('data-id-product'));
    data.append('qty', val('josratr-qty') || '1');
    if (form) {
      var groups = form.querySelectorAll('[name^="group["]');
      for (var i = 0; i < groups.length; i++) {
        var g = groups[i];
        if ((g.type === 'radio' || g.type === 'checkbox') && !g.checked) {
          continue;
        }
        data.append(g.name, g.value);
      }
      var ipa = form.querySelector('[name="id_product_attribute"]');
      if (ipa) {
        data.append('id_product_attribute', ipa.value);
      }
    }
    data.append('mode', checked('josratr_mode') || 'recipient');
    data.append('recipient_name', val('josratr-recipient-name'));
    data.append('recipient_email', val('josratr-recipient-email'));
    data.append('send_date', val('josratr-send-date'));
    data.append('sender_name', val('josratr-sender-name'));
    data.append('message', val('josratr-message'));
    data.append('design', checked('josratr_design'));
    data.append('amount', val('josratr-amount'));

    if (button) {
      button.setAttribute('disabled', 'disabled');
    }
    fetch(b.getAttribute('data-url'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'Accept': 'application/json' },
      body: data.toString()
    }).then(function (r) {
      return r.json();
    }).then(function (resp) {
      if (button) {
        button.removeAttribute('disabled');
      }
      if (!resp || resp.hasError) {
        showError(resp && resp.errors ? resp.errors.join(' ') : b.getAttribute('data-error-generic'));
        return;
      }
      if (window.prestashop && typeof window.prestashop.emit === 'function') {
        window.prestashop.emit('updateCart', {
          reason: {
            idProduct: resp.id_product,
            idProductAttribute: resp.id_product_attribute,
            idCustomization: resp.id_customization,
            linkAction: 'add-to-cart',
            cart: resp.cart
          },
          resp: resp
        });
      } else if (resp.cart_url) {
        window.location.href = resp.cart_url;
      }
    }).catch(function () {
      if (button) {
        button.removeAttribute('disabled');
      }
      showError(b.getAttribute('data-error-generic'));
    });
  }

  document.addEventListener('click', function (e) {
    if (!box() || !e.target || !e.target.closest) {
      return;
    }
    if (e.target.closest('#josratr-add')) {
      e.preventDefault();
      submit();
      return;
    }
    // Cualquier otro "Añadir al carrito" de esta ficha (barras fijas del tema, etc.)
    var button = e.target.closest('[data-button-action="add-to-cart"], button.add-to-cart');
    if (!button) {
      return;
    }
    var form = button.closest('form');
    if (form) {
      var idField = form.querySelector('input[name="id_product"]');
      if (!idField || String(idField.value) !== String(box().getAttribute('data-id-product'))) {
        return;
      }
    }
    e.preventDefault();
    e.stopPropagation();
    if (e.stopImmediatePropagation) {
      e.stopImmediatePropagation();
    }
    submit();
  }, true);

  document.addEventListener('submit', function (e) {
    var b = box();
    if (!b || !e.target || !e.target.querySelector) {
      return;
    }
    var idField = e.target.querySelector('input[name="id_product"]');
    if (!idField || String(idField.value) !== String(b.getAttribute('data-id-product'))) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    if (e.stopImmediatePropagation) {
      e.stopImmediatePropagation();
    }
  }, true);

  document.addEventListener('keydown', function (e) {
    // Intro dentro del bloque no envía el formulario del tema
    if (e.key === 'Enter' && e.target && e.target.closest && e.target.closest('#josratr-box') && e.target.tagName !== 'TEXTAREA') {
      e.preventDefault();
    }
  });

  document.addEventListener('change', function (e) {
    if (!e.target) {
      return;
    }
    if (e.target.name === 'josratr_mode') {
      refreshMode();
    } else if (e.target.name === 'josratr_design') {
      refreshDesigns();
    }
  });

  document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'josratr-message') {
      refreshCounter();
    }
  });

  function init() {
    placeBox();
    refreshMode();
    refreshCounter();
    refreshDesigns();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
  if (window.prestashop && typeof window.prestashop.on === 'function') {
    window.prestashop.on('updatedProduct', function () {
      setTimeout(init, 0);
    });
  }
})();
