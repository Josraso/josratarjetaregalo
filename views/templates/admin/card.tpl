<div class="panel">
  <div class="panel-heading">
    <i class="icon-gift"></i> {l s='Tarjeta' mod='josratarjetaregalo'} {$josratr_card.current_code|escape:'html':'UTF-8'}
    <span class="panel-heading-action"><a href="{$josratr_back_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm"><i class="icon-arrow-left"></i> {l s='Volver al listado' mod='josratarjetaregalo'}</a></span>
  </div>
  <div class="row">
    <div class="col-md-5">
      <img src="{$josratr_design.url|escape:'html':'UTF-8'}" alt="" class="img-responsive img-thumbnail" style="margin-bottom:10px">
      {if $josratr_card.message}<blockquote style="font-size:14px;white-space:pre-line">{$josratr_card.message|escape:'html':'UTF-8'}</blockquote>{/if}
    </div>
    <div class="col-md-7">
      <table class="table">
        <tr><th>{l s='Importe' mod='josratarjetaregalo'}</th><td>{$josratr_card.amount_txt|escape:'html':'UTF-8'}</td></tr>
        <tr><th>{l s='Saldo' mod='josratarjetaregalo'}</th><td><strong>{$josratr_card.balance_txt|escape:'html':'UTF-8'}</strong> · {$josratr_card.state_txt|escape:'html':'UTF-8'}</td></tr>
        <tr><th>{l s='Código original' mod='josratarjetaregalo'}</th><td>{$josratr_card.code|escape:'html':'UTF-8'}{if $josratr_card.code != $josratr_card.current_code} · {l s='código vigente del resto' mod='josratarjetaregalo'}: <strong>{$josratr_card.current_code|escape:'html':'UTF-8'}</strong>{/if}</td></tr>
        <tr><th>{l s='Envío' mod='josratarjetaregalo'}</th><td>{$josratr_card.status_txt|escape:'html':'UTF-8'}{if $josratr_card.sent_at_txt} ({$josratr_card.sent_at_txt|escape:'html':'UTF-8'}){/if}{if $josratr_card.status == 'scheduled'} · {l s='programada para el' mod='josratarjetaregalo'} {$josratr_card.send_date_txt|escape:'html':'UTF-8'}{/if}
          {if $josratr_card.status_note}<br><small class="text-muted">{$josratr_card.status_note|escape:'html':'UTF-8'}</small>{/if}</td></tr>
        <tr><th>{l s='Destinatario' mod='josratarjetaregalo'}</th><td>{if $josratr_card.mode == 'recipient'}{$josratr_card.recipient_name|escape:'html':'UTF-8'} &lt;{$josratr_card.recipient_email|escape:'html':'UTF-8'}&gt;{else}{l s='La entrega el comprador en mano' mod='josratarjetaregalo'}{if $josratr_card.recipient_name} ({$josratr_card.recipient_name|escape:'html':'UTF-8'}){/if}{/if}</td></tr>
        <tr><th>{l s='De parte de' mod='josratarjetaregalo'}</th><td>{$josratr_card.sender_name|escape:'html':'UTF-8'}</td></tr>
        <tr><th>{l s='Comprador' mod='josratarjetaregalo'}</th><td>{$josratr_card.buyer_name|escape:'html':'UTF-8'}{if $josratr_card.buyer_email} &lt;{$josratr_card.buyer_email|escape:'html':'UTF-8'}&gt;{/if}</td></tr>
        <tr><th>{l s='Pedido' mod='josratarjetaregalo'}</th><td>{if $josratr_card.order_url}<a href="{$josratr_card.order_url|escape:'html':'UTF-8'}">{$josratr_card.id_order|intval}</a>{else}{l s='Creada a mano' mod='josratarjetaregalo'}{/if}</td></tr>
        <tr><th>{l s='Creada' mod='josratarjetaregalo'}</th><td>{$josratr_card.date_add_txt|escape:'html':'UTF-8'}</td></tr>
        <tr><th>{l s='Caduca' mod='josratarjetaregalo'}</th><td>{$josratr_card.expire_txt|escape:'html':'UTF-8'}</td></tr>
      </table>
      <p>
        <a class="btn btn-default" href="{$josratr_action_url|escape:'html':'UTF-8'}&amp;josratr_card_action=pdf"><i class="icon-file-text"></i> {l s='Descargar PDF' mod='josratarjetaregalo'}</a>
        {if $josratr_card.mode == 'recipient' && $josratr_card.status != 'cancelled'}
          <a class="btn btn-default" href="{$josratr_action_url|escape:'html':'UTF-8'}&amp;josratr_card_action=resend_recipient" onclick="return confirm('{l s='¿Enviar la tarjeta al destinatario ahora?' mod='josratarjetaregalo' js=1}');"><i class="icon-envelope"></i> {l s='Enviar al destinatario' mod='josratarjetaregalo'}</a>
        {/if}
        {if $josratr_card.buyer_email}
          <a class="btn btn-default" href="{$josratr_action_url|escape:'html':'UTF-8'}&amp;josratr_card_action=resend_buyer"><i class="icon-envelope-alt"></i> {l s='Enviar copia al comprador' mod='josratarjetaregalo'}</a>
        {/if}
        {if $josratr_card.state == 'active'}
          <a class="btn btn-danger" href="{$josratr_action_url|escape:'html':'UTF-8'}&amp;josratr_card_action=disable" onclick="return confirm('{l s='¿Desactivar la tarjeta? Su código dejará de funcionar.' mod='josratarjetaregalo' js=1}');"><i class="icon-ban"></i> {l s='Desactivar' mod='josratarjetaregalo'}</a>
        {elseif $josratr_card.state == 'disabled' || $josratr_card.state == 'cancelled'}
          <a class="btn btn-default" href="{$josratr_action_url|escape:'html':'UTF-8'}&amp;josratr_card_action=enable"><i class="icon-check"></i> {l s='Activar de nuevo' mod='josratarjetaregalo'}</a>
        {/if}
      </p>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <form method="post" action="{$josratr_action_url|escape:'html':'UTF-8'}" class="form-horizontal">
      <input type="hidden" name="josratr_card_action" value="recipient">
      <div class="panel">
        <div class="panel-heading"><i class="icon-user"></i> {l s='Cambiar destinatario' mod='josratarjetaregalo'}</div>
        <div class="form-group"><label class="control-label col-lg-4">{l s='Nombre' mod='josratarjetaregalo'}</label><div class="col-lg-8"><input type="text" name="recipient_name" class="form-control" value="{$josratr_card.recipient_name|escape:'html':'UTF-8'}"></div></div>
        <div class="form-group"><label class="control-label col-lg-4">{l s='Email' mod='josratarjetaregalo'}</label><div class="col-lg-8"><input type="email" name="recipient_email" class="form-control" value="{$josratr_card.recipient_email|escape:'html':'UTF-8'}" required></div></div>
        <div class="form-group"><label class="control-label col-lg-4">{l s='Programar para el' mod='josratarjetaregalo'}</label><div class="col-lg-8"><input type="date" name="send_date" class="form-control" min="{$josratr_today|escape:'html':'UTF-8'}"><p class="help-block">{l s='Opcional. Vacío: no se envía hasta que pulses "Enviar al destinatario".' mod='josratarjetaregalo'}</p></div></div>
        <div class="panel-footer"><button type="submit" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Guardar' mod='josratarjetaregalo'}</button></div>
      </div>
    </form>
  </div>
  <div class="col-md-6">
    <form method="post" action="{$josratr_action_url|escape:'html':'UTF-8'}" class="form-horizontal">
      <input type="hidden" name="josratr_card_action" value="expiry">
      <div class="panel">
        <div class="panel-heading"><i class="icon-calendar"></i> {l s='Caducidad' mod='josratarjetaregalo'}</div>
        <div class="form-group"><label class="control-label col-lg-4">{l s='Caduca el' mod='josratarjetaregalo'}</label><div class="col-lg-8"><input type="date" name="date_expire" class="form-control" value="{$josratr_expire_value|escape:'html':'UTF-8'}" required></div></div>
        <div class="panel-footer"><button type="submit" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Guardar' mod='josratarjetaregalo'}</button></div>
      </div>
    </form>

    <div class="panel">
      <div class="panel-heading"><i class="icon-shopping-cart"></i> {l s='Usos' mod='josratarjetaregalo'}</div>
      {if !$josratr_usage}
        <p class="text-muted">{l s='Todavía no se ha usado.' mod='josratarjetaregalo'}</p>
      {else}
        <table class="table">
          <thead><tr><th>{l s='Fecha' mod='josratarjetaregalo'}</th><th>{l s='Pedido' mod='josratarjetaregalo'}</th><th class="text-right">{l s='Gastado' mod='josratarjetaregalo'}</th></tr></thead>
          <tbody>
            {foreach from=$josratr_usage item=use}
              <tr><td>{$use.date|escape:'html':'UTF-8'}</td><td><a href="{$use.order_url|escape:'html':'UTF-8'}">{$use.id_order|intval}</a></td><td class="text-right">{$use.amount|escape:'html':'UTF-8'}</td></tr>
            {/foreach}
          </tbody>
        </table>
      {/if}
    </div>
  </div>
</div>
