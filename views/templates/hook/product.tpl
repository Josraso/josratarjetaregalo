{**
 * Personalización de la tarjeta regalo en la ficha del producto.
 * El JS lo coloca justo encima del botón "Añadir al carrito" del tema.
 *}
<div id="josratr-box" class="josratr-box"
     data-id-product="{$josratr.id_product|intval}"
     data-url="{$josratr.ajax_url|escape:'html':'UTF-8'}"
     data-token="{$josratr.token|escape:'html':'UTF-8'}"
     data-free="{if $josratr.free}1{else}0{/if}"
     data-error-generic="{l s='No se ha podido añadir la tarjeta. Inténtalo de nuevo.' mod='josratarjetaregalo'}"
     data-error-name="{l s='Escribe el nombre de la persona que recibe la tarjeta.' mod='josratarjetaregalo'}"
     data-error-email="{l s='Escribe un email válido para enviarle la tarjeta.' mod='josratarjetaregalo'}">

  <p class="josratr-title">{l s='Personaliza tu tarjeta' mod='josratarjetaregalo'}{if $josratr.value_txt} <span class="josratr-value">{l s='Valor: %s' sprintf=[$josratr.value_txt] mod='josratarjetaregalo'}</span>{/if}</p>

  {if $josratr.free}
    <div class="josratr-field josratr-amount">
      <label for="josratr-amount">{l s='Importe' mod='josratarjetaregalo'}</label>
      <div class="josratr-amount-input">
        <input type="number" id="josratr-amount" class="form-control" min="{$josratr.free_min|floatval}" max="{$josratr.free_max|floatval}" step="1" inputmode="decimal" placeholder="{$josratr.free_min|floatval}">
        <span>{$josratr.currency_sign|escape:'html':'UTF-8'}</span>
      </div>
      <small class="josratr-help" data-amount-help>{l s='Entre %1$s y %2$s %3$s.' sprintf=[$josratr.free_min|floatval, $josratr.free_max|floatval, $josratr.currency_sign] mod='josratarjetaregalo'}</small>
    </div>
  {/if}

  <div class="josratr-modes" role="radiogroup">
    <label class="josratr-mode is-selected">
      <input type="radio" name="josratr_mode" value="recipient" checked>
      <strong>{l s='Se la enviamos por email' mod='josratarjetaregalo'}</strong>
      <small>{l s='a quien la recibe' mod='josratarjetaregalo'}</small>
    </label>
    <label class="josratr-mode">
      <input type="radio" name="josratr_mode" value="buyer">
      <strong>{l s='Te la enviamos a ti' mod='josratarjetaregalo'}</strong>
      <small>{l s='para entregarla en mano (PDF)' mod='josratarjetaregalo'}</small>
    </label>
  </div>

  <div class="josratr-grid">
    <div class="josratr-field josratr-only-recipient">
      <label for="josratr-recipient-name">{l s='Para (nombre)' mod='josratarjetaregalo'}</label>
      <input type="text" id="josratr-recipient-name" class="form-control" maxlength="128" autocomplete="off">
    </div>
    <div class="josratr-field josratr-only-recipient">
      <label for="josratr-recipient-email">{l s='Su email' mod='josratarjetaregalo'}</label>
      <input type="email" id="josratr-recipient-email" class="form-control" maxlength="255" autocomplete="off">
    </div>
    <div class="josratr-field">
      <label for="josratr-sender-name">{l s='De parte de' mod='josratarjetaregalo'}</label>
      <input type="text" id="josratr-sender-name" class="form-control" maxlength="128" value="{$josratr.sender_name|escape:'html':'UTF-8'}">
    </div>
    {if $josratr.allow_schedule}
      <div class="josratr-field josratr-only-recipient">
        <label for="josratr-send-date">{l s='Enviar el día' mod='josratarjetaregalo'} <small>({l s='opcional' mod='josratarjetaregalo'})</small></label>
        <input type="date" id="josratr-send-date" class="form-control" min="{$josratr.today|escape:'html':'UTF-8'}" max="{$josratr.max_date|escape:'html':'UTF-8'}" title="{l s='Vacío: en cuanto se confirme el pago' mod='josratarjetaregalo'}">
      </div>
    {/if}
  </div>

  <div class="josratr-field">
    <label for="josratr-message">{l s='Mensaje' mod='josratarjetaregalo'} <small>({l s='opcional' mod='josratarjetaregalo'}) · <span class="josratr-counter"><span>0</span>/{$josratr.msg_maxlen|intval}</span></small></label>
    <textarea id="josratr-message" class="form-control" rows="2" maxlength="{$josratr.msg_maxlen|intval}"></textarea>
  </div>

  <div class="josratr-field">
    <label>{l s='Diseño' mod='josratarjetaregalo'}</label>
    <div class="josratr-designs">
      {foreach from=$josratr.designs item=design}
        <label class="josratr-design{if $design.key == $josratr.default_design} is-selected{/if}" title="{$design.name|escape:'html':'UTF-8'}">
          <input type="radio" name="josratr_design" value="{$design.key|escape:'html':'UTF-8'}"{if $design.key == $josratr.default_design} checked{/if}>
          <img src="{$design.url|escape:'html':'UTF-8'}" alt="{$design.name|escape:'html':'UTF-8'}" loading="lazy">
        </label>
      {/foreach}
    </div>
  </div>

  <div class="josratr-error alert alert-danger" role="alert" style="display:none"></div>

  <div class="josratr-buy">
    <input type="number" id="josratr-qty" class="form-control" value="1" min="1" max="20" aria-label="{l s='Cantidad' mod='josratarjetaregalo'}">
    <button type="button" id="josratr-add" class="btn btn-primary">
      <i class="material-icons shopping-cart" aria-hidden="true">&#xE547;</i>
      {l s='Añadir al carrito' mod='josratarjetaregalo'}
    </button>
  </div>
  <p class="josratr-next">{l s='Válida %d meses. Si no se gasta entera, el resto queda para otra compra.' sprintf=[$josratr.expiry_months] mod='josratarjetaregalo'}</p>
</div>
