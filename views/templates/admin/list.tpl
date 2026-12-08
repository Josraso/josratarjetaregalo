<div class="row">
  <div class="col-sm-4">
    <div class="panel kpi-container"><div class="panel-heading"><i class="icon-gift"></i> {l s='Tarjetas vendidas' mod='josratarjetaregalo'}</div>
      <p class="h3" style="margin:0">{$josratr_count|intval} · {$josratr_sold|escape:'html':'UTF-8'}</p></div>
  </div>
  <div class="col-sm-4">
    <div class="panel kpi-container"><div class="panel-heading"><i class="icon-money"></i> {l s='Saldo pendiente de gastar' mod='josratarjetaregalo'}</div>
      <p class="h3" style="margin:0">{$josratr_outstanding|escape:'html':'UTF-8'}</p></div>
  </div>
  <div class="col-sm-4">
    <div class="panel kpi-container"><div class="panel-heading"><i class="icon-plus"></i> {l s='Regalar una tarjeta' mod='josratarjetaregalo'}</div>
      <a href="{$josratr_create_url|escape:'html':'UTF-8'}" class="btn btn-default">{l s='Crear tarjeta a mano' mod='josratarjetaregalo'}</a></div>
  </div>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-list"></i> {l s='Tarjetas regalo' mod='josratarjetaregalo'} <span class="badge">{$josratr_total|intval}</span></div>

  <form method="get" action="{$josratr_form_url|escape:'html':'UTF-8'}" class="form-inline" style="margin-bottom:15px">
    {* Los parámetros de la URL de configuración van como campos ocultos para no perderlos *}
    <input type="hidden" name="controller" value="AdminModules">
    <input type="hidden" name="configure" value="josratarjetaregalo">
    <input type="hidden" name="token" value="{$josratr_token|escape:'html':'UTF-8'}">
    <input type="hidden" name="jtab" value="cards">
    <input type="text" name="q" class="form-control" value="{$josratr_search|escape:'html':'UTF-8'}" placeholder="{l s='Código, nombre, email o n.º de pedido' mod='josratarjetaregalo'}" style="min-width:280px">
    <select name="status" class="form-control">
      <option value="">{l s='Todos los envíos' mod='josratarjetaregalo'}</option>
      {foreach from=$josratr_status_options key=key item=label}
        <option value="{$key|escape:'html':'UTF-8'}"{if $josratr_status == $key} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
      {/foreach}
    </select>
    <button type="submit" class="btn btn-default"><i class="icon-search"></i> {l s='Buscar' mod='josratarjetaregalo'}</button>
    {if $josratr_search || $josratr_status}<a href="{$josratr_reset_url|escape:'html':'UTF-8'}" class="btn btn-link">{l s='Quitar filtros' mod='josratarjetaregalo'}</a>{/if}
  </form>

  {if !$josratr_cards}
    <div class="alert alert-info">{l s='No hay tarjetas que mostrar. Aparecerán aquí en cuanto se pague un pedido con tarjetas regalo.' mod='josratarjetaregalo'}</div>
  {else}
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>{l s='Código' mod='josratarjetaregalo'}</th>
            <th class="text-right">{l s='Importe' mod='josratarjetaregalo'}</th>
            <th class="text-right">{l s='Saldo' mod='josratarjetaregalo'}</th>
            <th>{l s='Situación' mod='josratarjetaregalo'}</th>
            <th>{l s='Envío' mod='josratarjetaregalo'}</th>
            <th>{l s='Destinatario' mod='josratarjetaregalo'}</th>
            <th>{l s='Comprador' mod='josratarjetaregalo'}</th>
            <th>{l s='Pedido' mod='josratarjetaregalo'}</th>
            <th>{l s='Caduca' mod='josratarjetaregalo'}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$josratr_cards item=card}
            <tr>
              <td>{$card.id_card|intval}</td>
              <td><strong>{$card.current_code|escape:'html':'UTF-8'}</strong></td>
              <td class="text-right">{$card.amount_txt|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$card.balance_txt|escape:'html':'UTF-8'}</td>
              <td>
                <span class="label {if $card.state == 'active'}label-success{elseif $card.state == 'used'}label-default{elseif $card.state == 'pending'}label-info{else}label-danger{/if}">{$card.state_txt|escape:'html':'UTF-8'}</span>
              </td>
              <td>
                <span class="label {if $card.status == 'sent' || $card.status == 'delivered'}label-success{elseif $card.status == 'scheduled'}label-info{elseif $card.status == 'error'}label-danger{else}label-warning{/if}">{$card.status_txt|escape:'html':'UTF-8'}</span>
                {if $card.status == 'scheduled'}<br><small>{$card.send_date_txt|escape:'html':'UTF-8'}</small>{/if}
              </td>
              <td>{if $card.mode == 'recipient'}{$card.recipient_name|escape:'html':'UTF-8'}<br><small>{$card.recipient_email|escape:'html':'UTF-8'}</small>{else}<small>{l s='La entrega el comprador' mod='josratarjetaregalo'}</small>{/if}</td>
              <td>{$card.buyer_name|escape:'html':'UTF-8'}<br><small>{$card.buyer_email|escape:'html':'UTF-8'}</small></td>
              <td>{if $card.order_url}<a href="{$card.order_url|escape:'html':'UTF-8'}">{$card.id_order|intval}</a>{else}<small>{l s='a mano' mod='josratarjetaregalo'}</small>{/if}</td>
              <td>{$card.expire_txt|escape:'html':'UTF-8'}</td>
              <td class="text-right"><a href="{$card.admin_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm"><i class="icon-search"></i> {l s='Ver' mod='josratarjetaregalo'}</a></td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    {if count($josratr_pages) > 1}
      <ul class="pagination">
        {foreach from=$josratr_pages item=page}
          <li class="{if $page.active}active{/if}"><a href="{$page.url|escape:'html':'UTF-8'}">{$page.n|intval}</a></li>
        {/foreach}
      </ul>
    {/if}
  {/if}
</div>
