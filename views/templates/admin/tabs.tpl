<ul class="nav nav-tabs josratr-tabs" style="margin-bottom:15px">
  {foreach from=$josratr_tabs item=tab}
    <li class="nav-item{if $tab.active} active{/if}">
      <a class="nav-link{if $tab.active} active{/if}" href="{$tab.url|escape:'html':'UTF-8'}">{$tab.label|escape:'html':'UTF-8'}</a>
    </li>
  {/foreach}
</ul>
