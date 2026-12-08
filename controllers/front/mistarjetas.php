<?php
/**
 * Mi cuenta > Mis tarjetas regalo: las compradas y las recibidas, con saldo, PDF y reenvío.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratarjetaregaloMistarjetasModuleFrontController extends ModuleFrontController
{
    public $auth = true;
    public $authRedirection = 'module-josratarjetaregalo-mistarjetas';
    public $ssl = true;

    protected function ownCards()
    {
        $customer = $this->context->customer;

        return Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card`
            WHERE `id_order` > 0 AND (`id_customer` = ' . (int) $customer->id . ' OR (`recipient_email` = \'' . pSQL($customer->email) . '\' AND `status` IN (\'sent\', \'delivered\')))
            ORDER BY `id_card` DESC'
        ) ?: array();
    }

    protected function findOwnCard($idCard)
    {
        foreach ($this->ownCards() as $card) {
            if ((int) $card['id_card'] === (int) $idCard) {
                return $card;
            }
        }

        return null;
    }

    public function postProcess()
    {
        $idCard = (int) Tools::getValue('id_card');
        $action = (string) Tools::getValue('action');
        if (!$idCard || $action === '') {
            return;
        }
        if (Tools::getValue('token') !== Tools::getToken(false)) {
            $this->errors[] = $this->module->l('La página ha caducado. Vuelve a intentarlo.', 'mistarjetas');

            return;
        }
        $card = $this->findOwnCard($idCard);
        if (!$card) {
            $this->errors[] = $this->module->l('Esa tarjeta no es tuya.', 'mistarjetas');

            return;
        }
        $isBuyer = (int) $card['id_customer'] === (int) $this->context->customer->id;

        if ($action === 'pdf') {
            if ($card['status'] === JosratrGiftCard::STATUS_CANCELLED) {
                $this->errors[] = $this->module->l('Esta tarjeta está anulada.', 'mistarjetas');

                return;
            }
            $pdf = JosratrGiftCard::pdf($card);
            if ($pdf === '') {
                $this->errors[] = $this->module->l('No se ha podido generar el PDF. Escríbenos y te la enviamos.', 'mistarjetas');

                return;
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="tarjeta-regalo-' . $card['code'] . '.pdf"');
            echo $pdf;
            exit;
        }

        if ($action === 'resend' && $isBuyer && $card['mode'] === JosratrGiftCard::MODE_RECIPIENT
            && in_array($card['status'], array(JosratrGiftCard::STATUS_SENT, JosratrGiftCard::STATUS_ERROR), true)) {
            $result = JosratrGiftCard::sendToRecipient($idCard);
            if ($result === true) {
                $this->success[] = sprintf($this->module->l('Hemos vuelto a enviar la tarjeta a %s.', 'mistarjetas'), $card['recipient_email']);
            } else {
                $this->errors[] = $result;
            }
        }
    }

    public function initContent()
    {
        parent::initContent();
        $cards = array();
        $token = Tools::getToken(false);
        $self = $this->context->link->getModuleLink('josratarjetaregalo', 'mistarjetas', array(), true);
        foreach ($this->ownCards() as $card) {
            $presented = $this->module->presentCard($card);
            $presented['is_buyer'] = (int) $card['id_customer'] === (int) $this->context->customer->id;
            $presented['pdf_url'] = $self . (strpos($self, '?') === false ? '?' : '&') . http_build_query(array('action' => 'pdf', 'id_card' => (int) $card['id_card'], 'token' => $token));
            $presented['resend_url'] = $self . (strpos($self, '?') === false ? '?' : '&') . http_build_query(array('action' => 'resend', 'id_card' => (int) $card['id_card'], 'token' => $token));
            $presented['can_resend'] = $presented['is_buyer'] && $card['mode'] === JosratrGiftCard::MODE_RECIPIENT
                && in_array($card['status'], array(JosratrGiftCard::STATUS_SENT, JosratrGiftCard::STATUS_ERROR), true);
            $cards[] = $presented;
        }
        $this->context->smarty->assign(array(
            'josratr_cards' => $cards,
            'josratr_balance_url' => $this->context->link->getModuleLink('josratarjetaregalo', 'saldo', array(), true),
        ));
        $this->setTemplate('module:josratarjetaregalo/views/templates/front/mistarjetas.tpl');
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = array(
            'title' => $this->module->l('Mi cuenta', 'mistarjetas'),
            'url' => $this->context->link->getPageLink('my-account', true),
        );
        $breadcrumb['links'][] = array(
            'title' => $this->module->l('Mis tarjetas regalo', 'mistarjetas'),
            'url' => $this->context->link->getModuleLink('josratarjetaregalo', 'mistarjetas', array(), true),
        );

        return $breadcrumb;
    }
}
