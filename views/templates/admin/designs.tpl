<div class="panel">
  <div class="panel-heading"><i class="icon-picture"></i> {l s='Diseños de las tarjetas' mod='josratarjetaregalo'}</div>
  <p>{l s='El cliente elige uno al comprar. Sale arriba en el email y en el PDF. Los desactivados no se ofrecen, pero las tarjetas que ya los usan se siguen viendo bien.' mod='josratarjetaregalo'}</p>
  <div class="row">
    {foreach from=$josratr_designs item=design}
      <div class="col-xs-12 col-sm-6 col-md-4 col-lg-3">
        <div class="thumbnail" style="{if !$design.active}opacity:.5{/if}">
          <img src="{$design.url|escape:'html':'UTF-8'}" alt="{$design.name|escape:'html':'UTF-8'}" style="width:100%">
          <div class="caption">
            <p><strong>{$design.name|escape:'html':'UTF-8'}</strong>
              {if $design.is_default} <span class="label label-primary">{l s='Por defecto' mod='josratarjetaregalo'}</span>{/if}
              {if !$design.active} <span class="label label-default">{l s='Desactivado' mod='josratarjetaregalo'}</span>{/if}
              {if $design.custom} <span class="label label-info">{l s='Tuyo' mod='josratarjetaregalo'}</span>{/if}
            </p>
            <p>
              <a href="{$design.toggle_url|escape:'html':'UTF-8'}" class="btn btn-default btn-xs">{if $design.active}{l s='Desactivar' mod='josratarjetaregalo'}{else}{l s='Activar' mod='josratarjetaregalo'}{/if}</a>
              {if !$design.is_default}<a href="{$design.default_url|escape:'html':'UTF-8'}" class="btn btn-default btn-xs">{l s='Poner por defecto' mod='josratarjetaregalo'}</a>{/if}
              {if $design.custom}<a href="{$design.delete_url|escape:'html':'UTF-8'}" class="btn btn-danger btn-xs" onclick="return confirm('{l s='¿Borrar este diseño?' mod='josratarjetaregalo' js=1}');">{l s='Borrar' mod='josratarjetaregalo'}</a>{/if}
            </p>
          </div>
        </div>
      </div>
    {/foreach}
  </div>
</div>

<form method="post" action="{$josratr_upload_url|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="form-horizontal">
  <div class="panel">
    <div class="panel-heading"><i class="icon-upload"></i> {l s='Añadir un diseño' mod='josratarjetaregalo'}</div>
    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Nombre' mod='josratarjetaregalo'}</label>
      <div class="col-lg-6"><input type="text" name="design_name" class="form-control" placeholder="{l s='Por ejemplo: Día de la Madre' mod='josratarjetaregalo'}"></div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-3 required">{l s='Imagen' mod='josratarjetaregalo'}</label>
      <div class="col-lg-6">
        <input type="file" name="design_file" accept=".jpg,.jpeg,.png" class="form-control" required>
        <p class="help-block">{l s='JPG o PNG apaisado, mejor de 1200 × 600 píxeles. Se ajusta a ese tamaño sin recortar.' mod='josratarjetaregalo'}</p>
      </div>
    </div>
    <div class="panel-footer"><button type="submit" name="submitJosratrDesignUpload" value="1" class="btn btn-default pull-right"><i class="process-icon-upload"></i> {l s='Subir' mod='josratarjetaregalo'}</button></div>
  </div>
</form>
