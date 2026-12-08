<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    // Hook nuevo (displayJosraTarjetaRegalo), color de la ficha y campo de tarjeta obligatorio
    $module->getUpdater()->registerHooks();
    if ($module->ensureSetup() !== true) {
        return false;
    }

    return $module->syncProducts(true) === true;
}
