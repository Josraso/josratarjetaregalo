<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_1($module)
{
    // Hook actionCartSave (quita tarjetas sin datos) y productos de instalaciones anteriores
    $module->getUpdater()->registerHooks();
    if ($module->ensureSetup() !== true) {
        return false;
    }

    return $module->syncProducts(true) === true;
}
