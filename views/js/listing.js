/**
 * Tarjetas regalo en los listados (categorías, búsquedas, carruseles, vista rápida...).
 *
 * PrestaShop ya no da el enlace de "añadir al carrito" a un producto con personalización
 * obligatoria, pero algunos temas pintan su propio botón igualmente. Aquí se quita ese botón en
 * las tarjetas regalo y se pone uno que lleva a su ficha, donde se rellenan los datos.
 */
(function () {
  var L = window.jtrListing;
  if (!L || !L.ids || !L.ids.length) {
    return;
  }
  var ids = L.ids.map(String);
  // En la ficha de la propia tarjeta manda front.js (su botón propio)
  var current = window.jtrData && window.jtrData.idProduct ? String(window.jtrData.idProduct) : '';

  function isGift(id) {
    id = String(id || '');
    return id !== '' && id !== current && ids.indexOf(id) >= 0;
  }

  var CART_SELECTORS = [
    'form[action*="cart"]',
    '[data-button-action="add-to-cart"]',
    '.add-to-cart',
    '.ajax_add_to_cart_button',
    '.product-add-cart',
    '.btn-product-list',
    '.js-add-to-cart'
  ].join(',');

  function productUrl(item, id) {
    if (L.urls && L.urls[id]) {
      return L.urls[id];
    }
    var a = item.querySelector('a[href]:not([href="#"])');
    return a ? a.href : '';
  }

  function fixItem(item) {
    var id = item.getAttribute('data-id-product');
    if (!isGift(id)) {
      return;
    }
    var hidden = null;
    Array.prototype.forEach.call(item.querySelectorAll(CART_SELECTORS), function (el) {
      if (el.classList.contains('jtr-list-btn') || (el.closest && el.closest('.jtr-list-btn'))) {
        return;
      }
      // Lo de dentro de un formulario ya oculto no hace falta tocarlo
      if (el.parentElement && el.parentElement.closest('[data-jtr-hidden]')) {
        return;
      }
      el.style.display = 'none';
      el.setAttribute('data-jtr-hidden', '1');
      hidden = hidden || el;
    });
    if (!hidden || item.querySelector('.jtr-list-btn')) {
      return;
    }
    var url = productUrl(item, id);
    if (!url) {
      return;
    }
    var btn = document.createElement('a');
    btn.className = 'btn btn-primary jtr-list-btn';
    btn.href = url;
    btn.textContent = L.label || 'Personalizar';
    hidden.parentNode.insertBefore(btn, hidden.nextSibling);
  }

  function fixAll() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-id-product]'), fixItem);
  }

  function giftIdOf(el) {
    var form = el.closest ? el.closest('form') : null;
    var input = form ? form.querySelector('[name="id_product"]') : null;
    if (input && input.value) {
      return input.value;
    }
    var holder = el.closest ? el.closest('[data-id-product]') : null;
    return holder ? holder.getAttribute('data-id-product') : '';
  }

  // Por si algún botón se escapa (vista rápida, temas con botones propios): en vez de añadir
  // sin los datos de la tarjeta, se va a su ficha
  function intercept(e, el) {
    var id = giftIdOf(el);
    if (!isGift(id)) {
      return;
    }
    e.preventDefault();
    e.stopPropagation();
    if (e.stopImmediatePropagation) {
      e.stopImmediatePropagation();
    }
    var holder = el.closest('[data-id-product]');
    var url = (L.urls && L.urls[id]) || (holder ? productUrl(holder, id) : '');
    if (url) {
      window.location.href = url;
    }
  }

  document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('[data-button-action="add-to-cart"], .add-to-cart, .ajax_add_to_cart_button, .js-add-to-cart') : null;
    if (el) {
      intercept(e, el);
    }
  }, true);
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form && form.action && form.action.indexOf('cart') >= 0) {
      intercept(e, form);
    }
  }, true);

  var timer = null;
  function later() {
    clearTimeout(timer);
    timer = setTimeout(fixAll, 80);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fixAll);
  } else {
    fixAll();
  }
  // Filtros, scroll infinito, carruseles que se cargan después...
  if (window.MutationObserver) {
    new MutationObserver(later).observe(document.documentElement, { childList: true, subtree: true });
  }
  if (window.prestashop && window.prestashop.on) {
    window.prestashop.on('updateProductList', later);
  }
})();
