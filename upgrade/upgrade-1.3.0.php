<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_3_0($module)
{
    // Ajuste nuevo JOSRATR_SHIPPING_INCLUDED (apagado por defecto)
    $module->getUpdater()->registerHooks();
    if ($module->ensureSetup() !== true) {
        return false;
    }

    return $module->syncProducts(true) === true;
}
