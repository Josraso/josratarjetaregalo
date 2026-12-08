/**
 * Tarjetas regalo: personalización en la ficha y botón "Añadir al carrito".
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

  /**
   * Coloca el bloque justo encima del botón "Añadir al carrito" del tema, para que el cliente
   * rellene los datos y el botón le quede debajo (el hook de PrestaShop lo pinta después).
   */
  function placeBox() {
    // Al cambiar cantidad o combinación algunos temas vuelven a pintar el hook: se queda el
    // primer bloque (el ya colocado, con lo que el cliente haya escrito) y se quitan los demás
    var all = document.querySelectorAll('.josratr-box');
    for (var i = 1; i < all.length; i++) {
      all[i].parentNode.removeChild(all[i]);
    }
    var b = box();
    if (!b) {
      return;
    }
    var form = productForm(null);
    var button = form ? form.querySelector('[data-button-action="add-to-cart"], button.add-to-cart') : null;
    if (!button) {
      return;
    }
    var anchor = button.closest('.product-add-to-cart') || button.closest('.add') || button.parentNode;
    if (!anchor || !anchor.parentNode || anchor.contains(b)) {
      return;
    }
    if (anchor.previousElementSibling !== b) {
      anchor.parentNode.insertBefore(b, anchor);
    }
  }

  function refreshCounter() {
    var b = box();
    if (!b) {
      return;
    }
    var counter = b.querySelector('.josratr-counter span');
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

  /** Formulario nativo de la ficha (el que lleva id_product de esta tarjeta) */
  function productForm(fromEl) {
    var b = box();
    var form = fromEl && fromEl.closest ? fromEl.closest('form') : null;
    if (!form) {
      form = document.getElementById('add-to-cart-or-refresh');
    }
    if (!form || !b) {
      return null;
    }
    var idField = form.querySelector('[name="id_product"]');
    if (!idField || String(idField.value) !== String(b.getAttribute('data-id-product'))) {
      return null;
    }
    return form;
  }

  function validate(b) {
    var recipient = checked('josratr_mode') !== 'buyer';
    if (b.getAttribute('data-free') === '1') {
      var amount = parseFloat(val('josratr-amount').replace(',', '.'));
      var input = document.getElementById('josratr-amount');
      var min = parseFloat(input.getAttribute('min'));
      var max = parseFloat(input.getAttribute('max'));
      if (!amount || amount < min || amount > max) {
        input.focus();
        var help = b.querySelector('[data-amount-help]');
        return help ? help.textContent : '';
      }
    }
    if (recipient) {
      if (!val('josratr-recipient-name')) {
        document.getElementById('josratr-recipient-name').focus();
        return document.querySelector('label[for="josratr-recipient-name"]').textContent;
      }
      var email = val('josratr-recipient-email');
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        document.getElementById('josratr-recipient-email').focus();
        return document.querySelector('label[for="josratr-recipient-email"]').textContent;
      }
    }
    return '';
  }

  function submit(button) {
    var b = box();
    var form = productForm(button);
    if (!b || !form) {
      return false;
    }
    var problem = validate(b);
    if (problem) {
      showError(problem);
      return true;
    }
    showError('');

    var data = new URLSearchParams();
    data.append('token', b.getAttribute('data-token'));
    data.append('id_product', b.getAttribute('data-id-product'));
    var qty = form.querySelector('[name="qty"]');
    data.append('qty', qty ? qty.value : '1');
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
    return true;
  }

  // Se captura el botón nativo antes que el tema, solo en la ficha de esta tarjeta
  document.addEventListener('click', function (e) {
    if (!box() || !e.target || !e.target.closest) {
      return;
    }
    var button = e.target.closest('[data-button-action="add-to-cart"], button.add-to-cart');
    if (!button || !productForm(button)) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    if (e.stopImmediatePropagation) {
      e.stopImmediatePropagation();
    }
    submit(button);
  }, true);

  document.addEventListener('submit', function (e) {
    if (!box() || !e.target || e.target.id !== 'add-to-cart-or-refresh' || !productForm(e.target.querySelector('[name="id_product"]'))) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    if (e.stopImmediatePropagation) {
      e.stopImmediatePropagation();
    }
    submit(e.target.querySelector('[data-button-action="add-to-cart"]'));
  }, true);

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

  // Al cambiar de combinación, el tema vuelve a pintar la ficha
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
    window.prestashop.on('updatedProduct', init);
  }
})();
