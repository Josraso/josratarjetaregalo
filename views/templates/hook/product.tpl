{**
 * Personalización de la tarjeta regalo en la ficha del producto.
 *}
<div id="josratr-box" class="josratr-box card card-block"
     data-id-product="{$josratr.id_product|intval}"
     data-url="{$josratr.ajax_url|escape:'html':'UTF-8'}"
     data-token="{$josratr.token|escape:'html':'UTF-8'}"
     data-maxlen="{$josratr.msg_maxlen|intval}"
     data-free="{if $josratr.free}1{else}0{/if}"
     data-error-generic="{l s='No se ha podido añadir la tarjeta. Inténtalo de nuevo.' mod='josratarjetaregalo'}">

  <h3 class="josratr-title h5">{l s='Personaliza tu tarjeta regalo' mod='josratarjetaregalo'}</h3>

  {if $josratr.free}
    <div class="form-group">
      <label for="josratr-amount">{l s='Importe' mod='josratarjetaregalo'}</label>
      <div class="input-group josratr-amount">
        <input type="number" id="josratr-amount" class="form-control" min="{$josratr.free_min|floatval}" max="{$josratr.free_max|floatval}" step="1" inputmode="decimal" placeholder="{$josratr.free_min|floatval}">
        <span class="input-group-addon input-group-text">{$josratr.currency_sign|escape:'html':'UTF-8'}</span>
      </div>
      <small class="form-text text-muted">{l s='Entre %1$s y %2$s %3$s.' sprintf=[$josratr.free_min|floatval, $josratr.free_max|floatval, $josratr.currency_sign] mod='josratarjetaregalo'}</small>
    </div>
  {/if}

  <div class="form-group josratr-modes">
    <label class="josratr-radio">
      <input type="radio" name="josratr_mode" value="recipient" checked>
      <span>{l s='Enviarla por email a quien la va a recibir' mod='josratarjetaregalo'}</span>
    </label>
    <label class="josratr-radio">
      <input type="radio" name="josratr_mode" value="buyer">
      <span>{l s='Enviármela a mí para entregarla yo (PDF para imprimir)' mod='josratarjetaregalo'}</span>
    </label>
  </div>

  <div class="josratr-recipient">
    <div class="form-group">
      <label for="josratr-recipient-name">{l s='Nombre de quien la recibe' mod='josratarjetaregalo'}</label>
      <input type="text" id="josratr-recipient-name" class="form-control" maxlength="128" autocomplete="off">
    </div>
    <div class="form-group">
      <label for="josratr-recipient-email">{l s='Su email' mod='josratarjetaregalo'}</label>
      <input type="email" id="josratr-recipient-email" class="form-control" maxlength="255" autocomplete="off">
    </div>
    {if $josratr.allow_schedule}
      <div class="form-group">
        <label for="josratr-send-date">{l s='¿Cuándo se la enviamos?' mod='josratarjetaregalo'}</label>
        <input type="date" id="josratr-send-date" class="form-control" min="{$josratr.today|escape:'html':'UTF-8'}" max="{$josratr.max_date|escape:'html':'UTF-8'}">
        <small class="form-text text-muted">{l s='Déjalo vacío para enviarla en cuanto se confirme el pago. Si eliges un día, sale esa mañana.' mod='josratarjetaregalo'}</small>
      </div>
    {/if}
  </div>

  <div class="form-group">
    <label for="josratr-sender-name">{l s='De parte de' mod='josratarjetaregalo'}</label>
    <input type="text" id="josratr-sender-name" class="form-control" maxlength="128" value="{$josratr.sender_name|escape:'html':'UTF-8'}">
  </div>

  <div class="form-group">
    <label for="josratr-message">{l s='Mensaje' mod='josratarjetaregalo'} <small class="text-muted">({l s='opcional' mod='josratarjetaregalo'})</small></label>
    <textarea id="josratr-message" class="form-control" rows="3" maxlength="{$josratr.msg_maxlen|intval}"></textarea>
    <small class="form-text text-muted josratr-counter"><span>0</span> / {$josratr.msg_maxlen|intval}</small>
  </div>

  <div class="form-group">
    <label>{l s='Diseño' mod='josratarjetaregalo'}</label>
    <div class="josratr-designs">
      {foreach from=$josratr.designs item=design}
        <label class="josratr-design{if $design.key == $josratr.default_design} is-selected{/if}" title="{$design.name|escape:'html':'UTF-8'}">
          <input type="radio" name="josratr_design" value="{$design.key|escape:'html':'UTF-8'}"{if $design.key == $josratr.default_design} checked{/if}>
          <img src="{$design.url|escape:'html':'UTF-8'}" alt="{$design.name|escape:'html':'UTF-8'}" loading="lazy">
          <span>{$design.name|escape:'html':'UTF-8'}</span>
        </label>
      {/foreach}
    </div>
  </div>

  <p class="josratr-note small text-muted">{l s='Válida durante %d meses. Se usa escribiendo el código en el carrito y, si no se gasta entera, el resto queda para otra compra.' sprintf=[$josratr.expiry_months] mod='josratarjetaregalo'}</p>
  <div class="josratr-error alert alert-danger" role="alert" style="display:none"></div>
</div>
