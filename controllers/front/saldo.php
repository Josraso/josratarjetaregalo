<?php
/**
 * Consultar el saldo de una tarjeta regalo con su código, sin necesidad de cuenta.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratarjetaregaloSaldoModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    /** Consultas por IP y hora, contra quien intente adivinar códigos */
    const MAX_PER_HOUR = 10;

    protected $result = null;

    public function postProcess()
    {
        $code = JosratrGiftCard::normalizeCode(Tools::getValue('code'));
        if ($code === '') {
            return;
        }
        $ip = Tools::substr((string) Tools::getRemoteAddr(), 0, 64);
        Db::getInstance()->delete('josratr_attempt', '`date_add` < \'' . pSQL(date('Y-m-d H:i:s', strtotime('-1 day'))) . '\'');
        $count = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josratr_attempt` WHERE `ip` = \'' . pSQL($ip) . '\' AND `date_add` > \'' . pSQL(date('Y-m-d H:i:s', strtotime('-1 hour'))) . '\''
        );
        if ($count >= self::MAX_PER_HOUR) {
            $this->errors[] = $this->module->l('Has hecho demasiadas consultas seguidas. Vuelve a probar dentro de una hora.', 'saldo');

            return;
        }
        Db::getInstance()->insert('josratr_attempt', array('ip' => pSQL($ip), 'date_add' => date('Y-m-d H:i:s')));

        $card = JosratrGiftCard::getByCode($code);
        if (!$card) {
            $this->errors[] = $this->module->l('No encontramos ninguna tarjeta regalo con ese código. Revisa que esté bien escrito.', 'saldo');

            return;
        }
        $balance = JosratrGiftCard::balance($card);
        $this->result = array(
            'code' => $balance['code'],
            'amount' => JosratrGiftCard::price((float) $card['amount'], (int) $card['id_currency']),
            'balance' => JosratrGiftCard::price($balance['balance'], (int) $card['id_currency']),
            'state' => $balance['state'],
            'state_txt' => JosratrGiftCard::stateLabel($balance['state']),
            'expire' => JosratrGiftCard::formatDate($balance['date_to']),
        );
    }

    public function initContent()
    {
        parent::initContent();
        $this->context->smarty->assign(array(
            'josratr_result' => $this->result,
            'josratr_code' => JosratrGiftCard::normalizeCode(Tools::getValue('code')),
            'josratr_action' => $this->context->link->getModuleLink('josratarjetaregalo', 'saldo', array(), true),
        ));
        $this->setTemplate('module:josratarjetaregalo/views/templates/front/saldo.tpl');
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = array(
            'title' => $this->module->l('Saldo de tarjeta regalo', 'saldo'),
            'url' => $this->context->link->getModuleLink('josratarjetaregalo', 'saldo', array(), true),
        );

        return $breadcrumb;
    }
}
