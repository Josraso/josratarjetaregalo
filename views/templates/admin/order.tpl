<div class="{if $josratr_ps177}card mt-2{else}panel{/if}" id="josratr-order">
  <div class="{if $josratr_ps177}card-header{else}panel-heading{/if}">
    <h3 class="{if $josratr_ps177}card-header-title{/if}"><i class="{if $josratr_ps177}material-icons{else}icon-gift{/if}">{if $josratr_ps177}card_giftcard{/if}</i> {l s='Tarjetas regalo' mod='josratarjetaregalo'}</h3>
  </div>
  <div class="{if $josratr_ps177}card-body{/if}">
    {if $josratr_bought}
      <p><strong>{l s='Compradas en este pedido' mod='josratarjetaregalo'}</strong></p>
      <ul class="list-unstyled">
        {foreach from=$josratr_bought item=card}
          <li style="margin-bottom:6px">
            <a href="{$card.admin_url|escape:'html':'UTF-8'}">{$card.current_code|escape:'html':'UTF-8'}</a> · {$card.amount_txt|escape:'html':'UTF-8'}
            <br><small>{$card.state_txt|escape:'html':'UTF-8'} ({l s='saldo' mod='josratarjetaregalo'} {$card.balance_txt|escape:'html':'UTF-8'}) · {$card.status_txt|escape:'html':'UTF-8'}{if $card.mode == 'recipient'} · {$card.recipient_email|escape:'html':'UTF-8'}{/if}</small>
          </li>
        {/foreach}
      </ul>
    {/if}
    {if $josratr_used}
      <p><strong>{l s='Pagado con tarjeta regalo' mod='josratarjetaregalo'}</strong></p>
      <ul class="list-unstyled">
        {foreach from=$josratr_used item=card}
          <li><a href="{$card.admin_url|escape:'html':'UTF-8'}">{$card.code|escape:'html':'UTF-8'}</a> · {$card.used_amount|escape:'html':'UTF-8'}</li>
        {/foreach}
      </ul>
    {/if}
  </div>
</div>
