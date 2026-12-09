{**
 * Ficha de una tarjeta en venta (nueva o editar).
 *}
<form method="post" action="{$josratr_form_url|escape:'html':'UTF-8'}" class="form-horizontal" id="josratr-sale-form">
  <input type="hidden" name="id_product" value="{$f.id_product|intval}">
  <div class="panel">
    <div class="panel-heading"><i class="icon-gift"></i> {if $f.id_product}{$josratr_form_title|escape:'html':'UTF-8'}{else}{l s='Nueva tarjeta' mod='josratarjetaregalo'}{/if}</div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Tipo' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        {if $f.id_product}
          <p class="form-control-static"><strong>{$f.type_txt|escape:'html':'UTF-8'}</strong></p>
          <input type="hidden" name="type" value="{$f.type|escape:'html':'UTF-8'}">
        {else}
          {foreach from=$josratr_types key=key item=label}
            <div class="radio"><label><input type="radio" name="type" value="{$key|escape:'html':'UTF-8'}"{if $f.type == $key} checked="checked"{/if}> {$label|escape:'html':'UTF-8'}</label></div>
          {/foreach}
        {/if}
      </div>
    </div>

    <div class="form-group" data-josratr-for="fixed">
      <label class="control-label col-lg-3 required">{l s='Importe' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <div class="input-group fixed-width-md"><input type="text" name="amount" class="form-control" value="{$f.amount|escape:'html':'UTF-8'}"><span class="input-group-addon">{$josratr_sign|escape:'html':'UTF-8'}</span></div>
        <p class="help-block">{l s='Lo que vale la tarjeta y lo que paga el cliente, con IVA incluido.' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group" data-josratr-for="free">
      <label class="control-label col-lg-3 required">{l s='Importe mínimo' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9"><div class="input-group fixed-width-md"><input type="text" name="amount_min" class="form-control" value="{$f.amount_min|escape:'html':'UTF-8'}"><span class="input-group-addon">{$josratr_sign|escape:'html':'UTF-8'}</span></div></div>
    </div>
    <div class="form-group" data-josratr-for="free">
      <label class="control-label col-lg-3 required">{l s='Importe máximo' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <div class="input-group fixed-width-md"><input type="text" name="amount_max" class="form-control" value="{$f.amount_max|escape:'html':'UTF-8'}"><span class="input-group-addon">{$josratr_sign|escape:'html':'UTF-8'}</span></div>
        <p class="help-block">{l s='El cliente escribe el importe que quiera entre estos dos.' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group" data-josratr-for="own">
      <label class="control-label col-lg-3 required">{l s='ID del producto' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        {if $f.id_product}
          <p class="form-control-static">{$f.id_product|intval}</p>
        {else}
          <input type="text" name="own_id_product" class="form-control fixed-width-md" value="{$f.own_id_product|escape:'html':'UTF-8'}">
        {/if}
        <p class="help-block">{l s='Un producto tuyo (por ejemplo, con una combinación por importe). El módulo solo le añade la ficha de la tarjeta: su nombre, precio, IVA, categoría e imágenes no se tocan. La tarjeta vale lo que se paga por cada unidad.' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group" data-josratr-for="fixed free">
      <label class="control-label col-lg-3">{l s='Nombre del producto' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <input type="text" name="name" class="form-control" value="{$f.name|escape:'html':'UTF-8'}" maxlength="128">
        <p class="help-block">{l s='Vacío: «Tarjeta regalo 50 €» o «Tarjeta regalo (importe a elegir)».' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group" data-josratr-for="fixed free">
      <label class="control-label col-lg-3">{l s='IVA' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <select name="id_tax_rules_group" class="fixed-width-xxl">
          {foreach from=$josratr_taxes item=tax}
            <option value="{$tax.id|intval}"{if $f.id_tax_rules_group == $tax.id} selected="selected"{/if}>{$tax.name|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
        <p class="help-block">{l s='El precio final sigue siendo el importe: lo que cambia es cuánto es base y cuánto IVA. Consulta con tu asesor qué IVA corresponde.' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group" data-josratr-for="fixed free">
      <label class="control-label col-lg-3 required">{l s='Categoría' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">{$josratr_tree nofilter}</div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Diseños que puede elegir el cliente' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <div class="radio"><label><input type="radio" name="designs_mode" value="all"{if !$f.designs} checked="checked"{/if}> {l s='Todos los diseños activos' mod='josratarjetaregalo'}</label></div>
        <div class="radio"><label><input type="radio" name="designs_mode" value="some"{if $f.designs} checked="checked"{/if}> {l s='Solo los que marque (uno o varios)' mod='josratarjetaregalo'}</label></div>
        <div class="row" id="josratr-design-pick" style="margin-top:8px">
          {foreach from=$josratr_designs item=design}
            <div class="col-xs-6 col-sm-4 col-md-3">
              <label class="thumbnail" style="cursor:pointer;font-weight:normal;{if !$design.active}opacity:.5{/if}">
                <img src="{$design.url|escape:'html':'UTF-8'}" alt="" style="width:100%">
                <span style="display:block;padding:4px 2px">
                  <input type="checkbox" name="designs[]" value="{$design.key|escape:'html':'UTF-8'}"{if in_array($design.key, $f.designs)} checked="checked"{/if}>
                  {$design.name|escape:'html':'UTF-8'}{if !$design.active} ({l s='desactivado' mod='josratarjetaregalo'}){/if}
                </span>
              </label>
            </div>
          {/foreach}
        </div>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Diseño principal' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <select name="design_main" class="fixed-width-xxl">
          {foreach from=$josratr_designs item=design}
            <option value="{$design.key|escape:'html':'UTF-8'}"{if $f.design_main == $design.key} selected="selected"{/if}>{$design.name|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
        <p class="help-block">{l s='Sale elegido al abrir la ficha y, en las tarjetas creadas por el módulo, es la imagen del producto en la tienda.' mod='josratarjetaregalo'}</p>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Activa' mod='josratarjetaregalo'}</label>
      <div class="col-lg-9">
        <span class="switch prestashop-switch fixed-width-lg">
          <input type="radio" name="active" id="josratr_active_on" value="1"{if $f.active} checked="checked"{/if}><label for="josratr_active_on">{l s='Sí' mod='josratarjetaregalo'}</label>
          <input type="radio" name="active" id="josratr_active_off" value="0"{if !$f.active} checked="checked"{/if}><label for="josratr_active_off">{l s='No' mod='josratarjetaregalo'}</label>
          <a class="slide-button btn"></a>
        </span>
      </div>
    </div>

    <div class="panel-footer">
      <a href="{$josratr_back_url|escape:'html':'UTF-8'}" class="btn btn-default"><i class="process-icon-back"></i> {l s='Volver' mod='josratarjetaregalo'}</a>
      <button type="submit" name="submitJosratrSale" value="1" class="btn btn-primary pull-right"><i class="icon-save"></i> {l s='Guardar' mod='josratarjetaregalo'}</button>
    </div>
  </div>
</form>
<script>
{literal}
(function () {
  var form = document.getElementById('josratr-sale-form');
  if (!form) { return; }
  function type() {
    var checked = form.querySelector('input[name="type"]:checked') || form.querySelector('input[name="type"]');
    return checked ? checked.value : 'fixed';
  }
  function refresh() {
    var t = type();
    Array.prototype.forEach.call(form.querySelectorAll('[data-josratr-for]'), function (el) {
      el.style.display = (' ' + el.getAttribute('data-josratr-for') + ' ').indexOf(' ' + t + ' ') >= 0 ? '' : 'none';
    });
    var some = form.querySelector('input[name="designs_mode"][value="some"]').checked;
    document.getElementById('josratr-design-pick').style.display = some ? '' : 'none';
  }
  form.addEventListener('change', refresh);
  refresh();
})();
{/literal}
</script>
