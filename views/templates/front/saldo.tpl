{**
 * Consulta de saldo por código.
 *}
{extends file='page.tpl'}

{block name='page_title'}
  {l s='Saldo de tu tarjeta regalo' mod='josratarjetaregalo'}
{/block}

{block name='page_content'}
  <form method="post" action="{$josratr_action|escape:'html':'UTF-8'}" class="josratr-balance-form">
    <div class="form-group">
      <label for="josratr-code">{l s='Código de la tarjeta' mod='josratarjetaregalo'}</label>
      <input type="text" id="josratr-code" name="code" class="form-control" value="{$josratr_code|escape:'html':'UTF-8'}" placeholder="XXXX-XXXX-XXXX" autocomplete="off" required>
    </div>
    <button type="submit" class="btn btn-primary">{l s='Consultar' mod='josratarjetaregalo'}</button>
  </form>

  {if $josratr_result}
    <div class="card card-block josratr-balance-result">
      <p>{l s='Código' mod='josratarjetaregalo'}: <strong>{$josratr_result.code|escape:'html':'UTF-8'}</strong></p>
      <p class="h3">{l s='Saldo' mod='josratarjetaregalo'}: {$josratr_result.balance|escape:'html':'UTF-8'}</p>
      <p>{l s='Importe inicial' mod='josratarjetaregalo'}: {$josratr_result.amount|escape:'html':'UTF-8'} · {l s='Estado' mod='josratarjetaregalo'}: {$josratr_result.state_txt|escape:'html':'UTF-8'}</p>
      {if $josratr_result.expire}<p>{l s='Válida hasta el' mod='josratarjetaregalo'} {$josratr_result.expire|escape:'html':'UTF-8'}</p>{/if}
      {if $josratr_result.state == 'active'}
        <p class="text-muted">{l s='Para usarla, escribe el código en el carrito, en el apartado de códigos de descuento.' mod='josratarjetaregalo'}</p>
      {/if}
    </div>
  {/if}
{/block}
