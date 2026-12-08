<?php
/**
 * Envío de las tarjetas programadas. Para una tarea programada de Plesk de tipo "Recuperar una URL".
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratarjetaregaloCronModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        header('Content-Type: text/plain; charset=utf-8');
        $token = (string) Configuration::getGlobalValue('JOSRATR_CRON_TOKEN');
        if ($token === '' || !hash_equals($token, (string) Tools::getValue('token'))) {
            http_response_code(403);
            echo 'Clave incorrecta: copia la dirección completa desde la configuración del módulo.';
            exit;
        }
        Configuration::updateGlobalValue('JOSRATR_QUEUE_TS', time());
        $sent = JosratrGiftCard::processQueue(50);
        echo 'OK ' . date('d/m/Y H:i') . ': ' . (int) $sent . ' tarjetas programadas enviadas.';
        exit;
    }
}
