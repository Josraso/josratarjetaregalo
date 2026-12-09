<?php
/**
 * Añade una tarjeta regalo personalizada al carrito (llamada AJAX desde la ficha del producto).
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratarjetaregaloComprarModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        // Solo responde JSON
    }

    public function postProcess()
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $result = $this->addToCart();
        } catch (Exception $e) {
            $result = array('hasError' => true, 'errors' => array($this->module->l('No se ha podido añadir la tarjeta al carrito:', 'comprar') . ' ' . $e->getMessage()));
        }
        echo json_encode($result);
        exit;
    }

    protected function fail($message)
    {
        return array('hasError' => true, 'errors' => array($message));
    }

    protected function addToCart()
    {
        /** @var Josratarjetaregalo $module */
        $module = $this->module;
        if (Tools::getValue('token') !== Tools::getToken(false)) {
            return $this->fail($module->l('La página ha caducado. Recárgala y vuelve a intentarlo.', 'comprar'));
        }

        // No se llama id_product: PrestaShop trata ese parámetro en las URL de módulos
        $idProduct = (int) Tools::getValue('jtr_product');
        if (!$module->isActiveGiftProduct($idProduct)) {
            return $this->fail($module->l('Este producto no es una tarjeta regalo.', 'comprar'));
        }
        $product = new Product($idProduct, true, (int) $this->context->language->id);
        if (!Validate::isLoadedObject($product) || !$product->active) {
            return $this->fail($module->l('Esta tarjeta regalo ya no está disponible.', 'comprar'));
        }

        // Combinación elegida (si el producto la tiene)
        $idAttribute = (int) Tools::getValue('id_product_attribute');
        $groups = Tools::getValue('group');
        if (is_array($groups) && $groups) {
            $idAttribute = (int) Product::getIdProductAttributeByIdAttributes($idProduct, array_map('intval', $groups));
        }
        if (!$idAttribute && $product->hasAttributes()) {
            $idAttribute = (int) Product::getDefaultAttribute($idProduct);
        }

        $qty = max(1, (int) Tools::getValue('qty', 1));
        if ($qty > 20) {
            return $this->fail($module->l('Como mucho 20 tarjetas iguales de una vez.', 'comprar'));
        }

        // Datos de la tarjeta
        $mode = Tools::getValue('mode') === JosratrGiftCard::MODE_BUYER ? JosratrGiftCard::MODE_BUYER : JosratrGiftCard::MODE_RECIPIENT;
        $recipientName = $this->clean(Tools::getValue('recipient_name'), 128);
        $recipientEmail = trim((string) Tools::getValue('recipient_email'));
        $senderName = $this->clean(Tools::getValue('sender_name'), 128);
        $maxlen = (int) Configuration::get('JOSRATR_MSG_MAXLEN');
        $message = trim(str_replace("\r\n", "\n", strip_tags((string) Tools::getValue('message'))));
        if (Tools::strlen($message) > $maxlen) {
            return $this->fail(sprintf($module->l('El mensaje no puede pasar de %d caracteres.', 'comprar'), $maxlen));
        }
        if ($mode === JosratrGiftCard::MODE_RECIPIENT) {
            if ($recipientName === '') {
                return $this->fail($module->l('Escribe el nombre de la persona que recibirá la tarjeta.', 'comprar'));
            }
            if (!Validate::isEmail($recipientEmail)) {
                return $this->fail($module->l('El email del destinatario no es válido.', 'comprar'));
            }
        } else {
            $recipientEmail = '';
        }
        $designs = $module->getCardDesigns($idProduct);
        $design = (string) Tools::getValue('design');
        if (!isset($designs[$design])) {
            $design = $module->getCardMainDesign($idProduct);
        }
        $sendDate = '';
        if ($mode === JosratrGiftCard::MODE_RECIPIENT && Configuration::get('JOSRATR_ALLOW_SCHEDULE')) {
            $sendDate = trim((string) Tools::getValue('send_date'));
            if ($sendDate !== '') {
                if (!Validate::isDate($sendDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sendDate)) {
                    return $this->fail($module->l('La fecha de envío no es válida.', 'comprar'));
                }
                if ($sendDate < date('Y-m-d') || $sendDate > date('Y-m-d', strtotime('+1 year'))) {
                    return $this->fail($module->l('La fecha de envío tiene que ser entre hoy y dentro de un año.', 'comprar'));
                }
                if ($sendDate === date('Y-m-d')) {
                    $sendDate = '';
                }
            }
        }

        // Importe libre
        $amount = 0.0;
        $priceExcl = 0.0;
        if ($module->isFreeProduct($idProduct)) {
            $amount = round((float) str_replace(',', '.', Tools::getValue('amount')), 2);
            $range = $module->getFreeRange($idProduct);
            $min = $range['min'];
            $max = $range['max'];
            if ($amount < $min || $amount > $max) {
                return $this->fail(sprintf(
                    $module->l('El importe tiene que estar entre %s y %s.', 'comprar'),
                    JosratrGiftCard::price($min),
                    JosratrGiftCard::price($max)
                ));
            }
        }

        // Carrito (si el visitante aún no tiene, se crea como hace PrestaShop)
        $cart = $this->context->cart;
        if (!Validate::isLoadedObject($cart)) {
            if ($this->context->cookie->id_guest) {
                $guest = new Guest((int) $this->context->cookie->id_guest);
                $cart->mobile_theme = $guest->mobile_theme;
            }
            $cart->add();
            if (!$cart->id) {
                return $this->fail($module->l('No se ha podido crear el carrito.', 'comprar'));
            }
            $this->context->cookie->id_cart = (int) $cart->id;
            $this->context->cookie->write();
        }

        if ($amount > 0) {
            $address = (int) $cart->{Configuration::get('PS_TAX_ADDRESS_TYPE')};
            $rate = (float) Tax::getProductTaxRate($idProduct, $address ?: null);
            $priceExcl = round($amount / (1 + $rate / 100), 6);
        }

        // Personalización propia de esta tarjeta: así cada una va en su línea del carrito
        $idField = $module->ensureCustomizationField($idProduct);
        if (!$idField) {
            return $this->fail($module->l('El producto no tiene el campo de personalización de la tarjeta. Abre la configuración del módulo para repararlo.', 'comprar'));
        }
        $summary = $this->summary($mode, $recipientName, $recipientEmail, $senderName, $sendDate, $designs[$design]['name'], $amount);
        Db::getInstance()->insert('customization', array(
            'id_cart' => (int) $cart->id,
            'id_product' => $idProduct,
            'id_product_attribute' => $idAttribute,
            'id_address_delivery' => (int) $cart->id_address_delivery,
            'quantity' => 0,
            'in_cart' => 0,
        ));
        $idCustomization = (int) Db::getInstance()->Insert_ID();
        if (!$idCustomization) {
            return $this->fail($module->l('No se han podido guardar los datos de la tarjeta.', 'comprar'));
        }
        Db::getInstance()->insert('customized_data', array(
            'id_customization' => $idCustomization,
            'type' => 1,
            'index' => $idField,
            'value' => pSQL($summary),
            'id_module' => (int) $module->id,
            'price' => $priceExcl,
            'weight' => 0,
        ));
        Db::getInstance()->insert('josratr_custom', array(
            'id_customization' => $idCustomization,
            'id_cart' => (int) $cart->id,
            'id_product' => $idProduct,
            'data' => pSQL(json_encode(array(
                'mode' => $mode,
                'recipient_name' => $recipientName,
                'recipient_email' => $recipientEmail,
                'sender_name' => $senderName,
                'message' => $message,
                'design' => $design,
                'send_date' => $sendDate,
                'amount' => $amount,
            )), true),
            'date_add' => date('Y-m-d H:i:s'),
        ));

        $update = $cart->updateQty($qty, $idProduct, $idAttribute, $idCustomization, 'up', (int) $cart->id_address_delivery);
        if ($update !== true) {
            Db::getInstance()->delete('customized_data', '`id_customization` = ' . $idCustomization);
            Db::getInstance()->delete('customization', '`id_customization` = ' . $idCustomization);
            Db::getInstance()->delete('josratr_custom', '`id_customization` = ' . $idCustomization);

            return $this->fail($update === -1
                ? $module->l('No se puede añadir esa cantidad.', 'comprar')
                : $module->l('PrestaShop no ha dejado añadir la tarjeta al carrito.', 'comprar'));
        }

        // Una tarjeta regalo no se paga con otra
        $module->cleanCart($cart);

        return array(
            'hasError' => false,
            'success' => true,
            'id_product' => $idProduct,
            'id_product_attribute' => $idAttribute,
            'id_customization' => $idCustomization,
            'quantity' => $qty,
            'cart_url' => $this->context->link->getPageLink('cart', true, null, array('action' => 'show')),
        );
    }

    protected function clean($value, $max)
    {
        $value = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));

        return Tools::substr($value, 0, $max);
    }

    /** Resumen que se ve en el carrito, el pedido y los emails de PrestaShop (máx. 255 caracteres) */
    protected function summary($mode, $name, $email, $sender, $sendDate, $designName, $amount)
    {
        $parts = array();
        if ($amount > 0) {
            $parts[] = sprintf($this->module->l('Importe: %s', 'comprar'), JosratrGiftCard::price($amount));
        }
        if ($mode === JosratrGiftCard::MODE_RECIPIENT) {
            $parts[] = sprintf($this->module->l('Para: %s (%s)', 'comprar'), $name, $email);
            $parts[] = $sendDate !== ''
                ? sprintf($this->module->l('Envío: %s', 'comprar'), JosratrGiftCard::formatDate($sendDate))
                : $this->module->l('Envío: al pagar', 'comprar');
        } else {
            $parts[] = $this->module->l('Te la enviamos a ti para entregarla', 'comprar');
        }
        if ($sender !== '') {
            $parts[] = sprintf($this->module->l('De: %s', 'comprar'), $sender);
        }
        $parts[] = sprintf($this->module->l('Diseño: %s', 'comprar'), $designName);

        return Tools::substr(implode(' · ', $parts), 0, 250);
    }
}
