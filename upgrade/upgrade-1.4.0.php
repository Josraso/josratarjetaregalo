<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_4_0($module)
{
    // Nada que crear: las tiendas que ya tienen tarjetas las conservan tal cual
    $module->getUpdater()->registerHooks();

    return $module->ensureSetup() === true;
}
