{**
 * Tarjetas en venta: listado y alta.
 *}
<div class="panel">
  <div class="panel-heading">
    <i class="icon-gift"></i> {l s='Tarjetas en venta' mod='josratarjetaregalo'}
    <span class="badge">{$josratr_sale|@count}</span>
    <span class="panel-heading-action">
      <a href="{$josratr_new_url|escape:'html':'UTF-8'}" class="btn btn-primary btn-sm" style="margin-top:-4px;white-space:nowrap"><i class="icon-plus"></i> {l s='Nueva tarjeta' mod='josratarjetaregalo'}</a>
    </span>
  </div>
  {if !$josratr_sale}
    <div class="alert alert-info">
      {l s='Todavía no hay ninguna tarjeta en venta. Pulsa «Nueva tarjeta» para crear la primera: de importe fijo, de importe a elegir o con un producto tuyo.' mod='josratarjetaregalo'}
    </div>
  {else}
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>{l s='ID' mod='josratarjetaregalo'}</th>
            <th>{l s='Tarjeta' mod='josratarjetaregalo'}</th>
            <th>{l s='Tipo' mod='josratarjetaregalo'}</th>
            <th>{l s='Importe' mod='josratarjetaregalo'}</th>
            <th>{l s='IVA' mod='josratarjetaregalo'}</th>
            <th>{l s='Categoría' mod='josratarjetaregalo'}</th>
            <th>{l s='Diseños' mod='josratarjetaregalo'}</th>
            <th class="text-center">{l s='Activa' mod='josratarjetaregalo'}</th>
            <th class="text-right"></th>
          </tr>
        </thead>
        <tbody>
          {foreach from=$josratr_sale item=row}
            <tr{if !$row.active} style="opacity:.6"{/if}>
              <td>{$row.id_product|intval}</td>
              <td>
                {if $row.image_url}<img src="{$row.image_url|escape:'html':'UTF-8'}" alt="" style="width:64px;height:32px;object-fit:cover;border-radius:3px;margin-right:8px;vertical-align:middle">{/if}
                <a href="{$row.product_url|escape:'html':'UTF-8'}" target="_blank">{$row.name|escape:'html':'UTF-8'}</a>
              </td>
              <td>{$row.type_txt|escape:'html':'UTF-8'}</td>
              <td>{$row.amount_txt|escape:'html':'UTF-8'}</td>
              <td>{$row.tax_txt|escape:'html':'UTF-8'}</td>
              <td>{$row.category_txt|escape:'html':'UTF-8'}</td>
              <td>{$row.designs_txt|escape:'html':'UTF-8'}</td>
              <td class="text-center">
                <a href="{$row.toggle_url|escape:'html':'UTF-8'}" title="{if $row.active}{l s='Desactivar' mod='josratarjetaregalo'}{else}{l s='Activar' mod='josratarjetaregalo'}{/if}">
                  {if $row.active}<i class="icon-check" style="color:#72c279"></i>{else}<i class="icon-remove" style="color:#e08f95"></i>{/if}
                </a>
              </td>
              <td class="text-right" style="white-space:nowrap">
                <div class="btn-group" style="display:inline-flex">
                  <a href="{$row.edit_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm"><i class="icon-pencil"></i> {l s='Editar' mod='josratarjetaregalo'}</a>
                  {if $row.front_url}<a href="{$row.front_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm" target="_blank"><i class="icon-eye"></i> {l s='Ver' mod='josratarjetaregalo'}</a>{/if}
                  {if $row.remove_url}<a href="{$row.remove_url|escape:'html':'UTF-8'}" class="btn btn-default btn-sm" onclick="return confirm('{l s='El producto vuelve a venderse como uno normal, sin la ficha de tarjeta. ¿Quitarlo del listado?' mod='josratarjetaregalo' js=1}');"><i class="icon-trash"></i> {l s='Quitar' mod='josratarjetaregalo'}</a>{/if}
                </div>
              </td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    <p class="help-block">{l s='Desactivar una tarjeta creada por el módulo desactiva su producto (no se borra). Desactivar o quitar un producto tuyo hace que se venda como un producto normal.' mod='josratarjetaregalo'}</p>
  {/if}
</div>
