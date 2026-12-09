<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_5_0($module)
{
    // Crea la tabla de tarjetas en venta y pasa a ella las que ya había (importes, importe
    // libre y otros productos), tal como estaban
    $module->getUpdater()->registerHooks();
    if ($module->ensureSetup() !== true) {
        return false;
    }

    return $module->syncProducts(true) === true;
}
