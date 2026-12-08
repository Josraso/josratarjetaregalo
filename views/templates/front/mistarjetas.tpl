{**
 * Mi cuenta > Mis tarjetas regalo.
 *}
{extends file='customer/page.tpl'}

{block name='page_title'}
  {l s='Mis tarjetas regalo' mod='josratarjetaregalo'}
{/block}

{block name='page_content'}
  {if !$josratr_cards}
    <p class="alert alert-info">{l s='Todavía no tienes tarjetas regalo.' mod='josratarjetaregalo'}</p>
  {else}
    <table class="table table-striped table-bordered hidden-sm-down josratr-table">
      <thead class="thead-default">
        <tr>
          <th>{l s='Código' mod='josratarjetaregalo'}</th>
          <th>{l s='Importe' mod='josratarjetaregalo'}</th>
          <th>{l s='Saldo' mod='josratarjetaregalo'}</th>
          <th>{l s='Para' mod='josratarjetaregalo'}</th>
          <th>{l s='Estado' mod='josratarjetaregalo'}</th>
          <th>{l s='Caduca' mod='josratarjetaregalo'}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$josratr_cards item=card}
          <tr>
            <td><strong>{$card.current_code|escape:'html':'UTF-8'}</strong></td>
            <td>{$card.amount_txt|escape:'html':'UTF-8'}</td>
            <td>{$card.balance_txt|escape:'html':'UTF-8'}</td>
            <td>
              {if !$card.is_buyer}
                {l s='Para ti, de' mod='josratarjetaregalo'} {$card.sender_name|escape:'html':'UTF-8'}
              {elseif $card.mode == 'recipient'}
                {$card.recipient_name|escape:'html':'UTF-8'}<br><small>{$card.recipient_email|escape:'html':'UTF-8'}</small>
              {else}
                {l s='La entregas tú' mod='josratarjetaregalo'}
              {/if}
            </td>
            <td>
              {$card.state_txt|escape:'html':'UTF-8'}<br>
              <small>{$card.status_txt|escape:'html':'UTF-8'}{if $card.status == 'scheduled'} ({$card.send_date_txt|escape:'html':'UTF-8'}){/if}</small>
            </td>
            <td>{$card.expire_txt|escape:'html':'UTF-8'}</td>
            <td class="text-sm-center">
              {if $card.state != 'cancelled'}
                <a href="{$card.pdf_url|escape:'html':'UTF-8'}">{l s='PDF' mod='josratarjetaregalo'}</a>
              {/if}
              {if $card.can_resend}
                <br><a href="{$card.resend_url|escape:'html':'UTF-8'}">{l s='Reenviar' mod='josratarjetaregalo'}</a>
              {/if}
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>

    <div class="hidden-md-up">
      {foreach from=$josratr_cards item=card}
        <div class="card card-block josratr-mobile">
          <p><strong>{$card.current_code|escape:'html':'UTF-8'}</strong> · {$card.amount_txt|escape:'html':'UTF-8'}</p>
          <p>{l s='Saldo' mod='josratarjetaregalo'}: {$card.balance_txt|escape:'html':'UTF-8'} · {$card.state_txt|escape:'html':'UTF-8'}</p>
          <p>{l s='Caduca' mod='josratarjetaregalo'}: {$card.expire_txt|escape:'html':'UTF-8'}</p>
          {if $card.state != 'cancelled'}<a href="{$card.pdf_url|escape:'html':'UTF-8'}">{l s='Descargar PDF' mod='josratarjetaregalo'}</a>{/if}
          {if $card.can_resend} · <a href="{$card.resend_url|escape:'html':'UTF-8'}">{l s='Reenviar' mod='josratarjetaregalo'}</a>{/if}
        </div>
      {/foreach}
    </div>
  {/if}
  <p><a href="{$josratr_balance_url|escape:'html':'UTF-8'}">{l s='Consultar el saldo de cualquier tarjeta con su código' mod='josratarjetaregalo'}</a></p>
{/block}
