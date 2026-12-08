<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    $module->getUpdater()->registerHooks();
    if ($module->ensureSetup() !== true) {
        return false;
    }
    // Nuevo: por defecto las tarjetas no llevan descuentos de grupo ni precios específicos
    $module->applyDiscountPolicy();

    return true;
}
