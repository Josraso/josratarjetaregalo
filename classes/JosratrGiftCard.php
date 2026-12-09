<?php
/**
 * Tarjetas regalo: creación de vales, saldo, envíos y PDF.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratrGiftCard
{
    const STATUS_PENDING = 'pending';
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_SENT = 'sent';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_ERROR = 'error';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_DISABLED = 'disabled';

    const MODE_RECIPIENT = 'recipient';
    const MODE_BUYER = 'buyer';

    /** Hora (Europe/Madrid u hora de la tienda) a partir de la que salen las tarjetas programadas */
    const SEND_HOUR = 8;

    /** Evita que el alta de nuestros propios vales se tome como un "resto" de PrestaShop */
    public static $creatingRule = false;

    /** @var Josratarjetaregalo */
    protected static $module;

    public static function module()
    {
        if (!self::$module) {
            self::$module = Module::getInstanceByName('josratarjetaregalo');
        }

        return self::$module;
    }

    public static function l($string)
    {
        return self::module()->l($string, 'josratrgiftcard');
    }

    /* ------------------------------------------------------------------ */
    /* Lectura                                                              */
    /* ------------------------------------------------------------------ */

    public static function get($idCard)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `id_card` = ' . (int) $idCard);

        return $row ?: null;
    }

    public static function getByCode($code)
    {
        $code = self::normalizeCode($code);
        if ($code === '') {
            return null;
        }
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `code` = \'' . pSQL($code) . '\'');
        if ($row) {
            return $row;
        }
        // Código de un resto de PrestaShop (CODIGO-2, CODIGO-3…)
        $idCard = (int) Db::getInstance()->getValue(
            'SELECT r.`id_card` FROM `' . _DB_PREFIX_ . 'josratr_rule` r
            INNER JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`id_cart_rule` = r.`id_cart_rule`
            WHERE cr.`code` = \'' . pSQL($code) . '\''
        );

        return $idCard ? self::get($idCard) : null;
    }

    public static function normalizeCode($code)
    {
        $code = Tools::strtoupper(trim((string) $code));

        return preg_replace('/[^A-Z0-9\-]/', '', $code);
    }

    /**
     * Tarjeta a la que pertenece un vale de PrestaShop (el original o cualquiera de sus restos).
     */
    public static function getIdCardByRule($idCartRule)
    {
        return (int) Db::getInstance()->getValue('SELECT `id_card` FROM `' . _DB_PREFIX_ . 'josratr_rule` WHERE `id_cart_rule` = ' . (int) $idCartRule);
    }

    /**
     * Saldo y situación de una tarjeta, leídos del vale vigente de PrestaShop.
     *
     * @return array balance, state (active|used|expired|disabled|cancelled|pending), date_to, code
     */
    public static function balance(array $card)
    {
        $out = array(
            'balance' => 0.0,
            'state' => 'pending',
            'date_to' => $card['date_expire'],
            'code' => $card['code'],
        );
        if ($card['status'] === self::STATUS_CANCELLED) {
            $out['state'] = 'cancelled';

            return $out;
        }
        if (!(int) $card['id_cart_rule_current']) {
            return $out;
        }
        $rule = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'cart_rule` WHERE `id_cart_rule` = ' . (int) $card['id_cart_rule_current']);
        if (!$rule) {
            $out['state'] = 'disabled';

            return $out;
        }
        $out['code'] = $rule['code'];
        $out['date_to'] = $rule['date_to'];
        if ((int) $rule['quantity'] <= 0) {
            $out['state'] = 'used';
        } elseif (!(int) $rule['active']) {
            $out['state'] = 'disabled';
        } elseif ($rule['date_to'] && strtotime($rule['date_to']) < time()) {
            $out['state'] = 'expired';
            $out['balance'] = (float) $rule['reduction_amount'];
        } else {
            $out['state'] = 'active';
            $out['balance'] = (float) $rule['reduction_amount'];
        }

        return $out;
    }

    public static function stateLabel($state)
    {
        $labels = array(
            'active' => self::l('Activa'),
            'used' => self::l('Gastada'),
            'expired' => self::l('Caducada'),
            'disabled' => self::l('Desactivada'),
            'cancelled' => self::l('Anulada'),
            'pending' => self::l('Pendiente de pago'),
        );

        return isset($labels[$state]) ? $labels[$state] : $state;
    }

    public static function statusLabel($status)
    {
        $labels = array(
            self::STATUS_PENDING => self::l('Pendiente de envío'),
            self::STATUS_SCHEDULED => self::l('Programada'),
            self::STATUS_SENT => self::l('Enviada al destinatario'),
            self::STATUS_DELIVERED => self::l('Enviada al comprador'),
            self::STATUS_ERROR => self::l('Error al enviar'),
            self::STATUS_CANCELLED => self::l('Anulada'),
            self::STATUS_DISABLED => self::l('Desactivada'),
        );

        return isset($labels[$status]) ? $labels[$status] : $status;
    }

    /* ------------------------------------------------------------------ */
    /* Creación                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Código aleatorio XXXX-XXXX-XXXX solo con letras (sin I, O ni L), para que los restos
     * que crea PrestaShop (CODIGO-2, CODIGO-3…) se reconozcan sin confusión.
     */
    public static function generateCode()
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        $max = Tools::strlen($alphabet) - 1;
        for ($try = 0; $try < 20; ++$try) {
            $code = '';
            for ($i = 0; $i < 12; ++$i) {
                if ($i && $i % 4 === 0) {
                    $code .= '-';
                }
                $code .= $alphabet[self::randomInt(0, $max)];
            }
            $exists = Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'cart_rule` WHERE `code` = \'' . pSQL($code) . '\'')
                || Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `code` = \'' . pSQL($code) . '\'');
            if (!$exists) {
                return $code;
            }
        }

        return '';
    }

    protected static function randomInt($min, $max)
    {
        if (function_exists('random_int')) {
            return random_int($min, $max);
        }

        return mt_rand($min, $max);
    }

    /**
     * Crea la tarjeta y su vale de PrestaShop.
     *
     * @param array $data amount, id_currency, id_shop, id_lang, id_order, id_order_detail, unit_index,
     *                    id_customer, buyer_name, buyer_email, mode, recipient_name, recipient_email,
     *                    sender_name, message, design, send_date (Y-m-d o vacío)
     *
     * @return int|string id_card o el motivo del fallo
     */
    public static function create(array $data)
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            return self::l('El importe de la tarjeta debe ser mayor que cero.');
        }
        $code = self::generateCode();
        if ($code === '') {
            return self::l('No se ha podido generar un código único para la tarjeta.');
        }
        $months = max(1, (int) Configuration::get('JOSRATR_EXPIRY_MONTHS'));
        $expire = date('Y-m-d 23:59:59', strtotime('+' . $months . ' months'));
        if (!empty($data['date_expire'])) {
            $expire = date('Y-m-d 23:59:59', strtotime($data['date_expire']));
        }

        $rule = new CartRule();
        $rule->code = $code;
        $rule->description = 'josratarjetaregalo';
        $rule->date_from = date('Y-m-d 00:00:00');
        $rule->date_to = $expire;
        $rule->quantity = 1;
        $rule->quantity_per_user = 1;
        $rule->partial_use = 1;
        $rule->reduction_amount = $amount;
        $rule->reduction_tax = 1;
        $rule->reduction_currency = (int) $data['id_currency'];
        $rule->minimum_amount_currency = (int) $data['id_currency'];
        $rule->highlight = 0;
        $rule->active = 1;
        $rule->cart_rule_restriction = Configuration::get('JOSRATR_CUMULABLE') ? 0 : 1;
        $rule->id_customer = 0;
        $rule->priority = 99;
        $name = sprintf(self::l('Tarjeta regalo %s'), $code);
        $rule->name = array();
        foreach (Language::getLanguages(false) as $lang) {
            $rule->name[(int) $lang['id_lang']] = $name;
        }

        self::$creatingRule = true;
        $ok = $rule->add();
        self::$creatingRule = false;
        if (!$ok) {
            return self::l('PrestaShop no ha dejado crear el vale de la tarjeta (revisa el registro de errores).');
        }

        $sendDate = !empty($data['send_date']) ? date('Y-m-d', strtotime($data['send_date'])) : null;
        $status = self::STATUS_PENDING;
        if ($sendDate && $data['mode'] === self::MODE_RECIPIENT && $sendDate > date('Y-m-d')) {
            $status = self::STATUS_SCHEDULED;
        }

        $row = array(
            'id_shop' => (int) $data['id_shop'],
            'code' => pSQL($code),
            'id_cart_rule' => (int) $rule->id,
            'id_cart_rule_current' => (int) $rule->id,
            'amount' => $amount,
            'id_currency' => (int) $data['id_currency'],
            'id_lang' => (int) $data['id_lang'],
            'id_order' => (int) $data['id_order'],
            'id_order_detail' => (int) $data['id_order_detail'],
            'unit_index' => (int) $data['unit_index'],
            'id_customer' => (int) $data['id_customer'],
            'buyer_name' => pSQL(Tools::substr((string) $data['buyer_name'], 0, 128)),
            'buyer_email' => pSQL(Tools::substr((string) $data['buyer_email'], 0, 255)),
            'mode' => pSQL($data['mode'] === self::MODE_RECIPIENT ? self::MODE_RECIPIENT : self::MODE_BUYER),
            'recipient_name' => pSQL(Tools::substr((string) $data['recipient_name'], 0, 128)),
            'recipient_email' => pSQL(Tools::substr((string) $data['recipient_email'], 0, 255)),
            'sender_name' => pSQL(Tools::substr((string) $data['sender_name'], 0, 128)),
            'message' => pSQL(strip_tags((string) $data['message']), true),
            'design' => pSQL(Tools::substr((string) $data['design'], 0, 64)),
            'send_date' => $sendDate,
            'status' => pSQL($status),
            'status_note' => '',
            'date_expire' => pSQL($expire),
            'date_add' => date('Y-m-d H:i:s'),
            'date_upd' => date('Y-m-d H:i:s'),
        );
        if ($sendDate === null) {
            unset($row['send_date']);
        }
        if (!Db::getInstance()->insert('josratr_card', $row)) {
            $rule->delete();

            return self::l('No se ha podido guardar la tarjeta en la base de datos.');
        }
        $idCard = (int) Db::getInstance()->Insert_ID();
        Db::getInstance()->insert('josratr_rule', array('id_cart_rule' => (int) $rule->id, 'id_card' => $idCard));

        return $idCard;
    }

    public static function update($idCard, array $fields)
    {
        $fields['date_upd'] = date('Y-m-d H:i:s');

        return Db::getInstance()->update('josratr_card', $fields, '`id_card` = ' . (int) $idCard);
    }

    /**
     * PrestaShop ha creado un vale nuevo: si es el resto de una tarjeta (CODIGO-2, CODIGO-3…),
     * se enlaza a ella y pasa a ser su vale vigente.
     */
    public static function onCartRuleAdded(CartRule $rule)
    {
        if (self::$creatingRule || !Validate::isLoadedObject($rule)) {
            return;
        }
        $code = (string) $rule->code;
        if (!preg_match('/^(.+?)(-\d+)+$/', $code, $m)) {
            return;
        }
        $base = $m[1];
        $card = Db::getInstance()->getRow('SELECT `id_card`, `id_cart_rule_current` FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `code` = \'' . pSQL($base) . '\'');
        if (!$card) {
            return;
        }
        if ($rule->free_shipping) {
            self::fixRemainingWithShipping($rule, (int) $card['id_card']);
        }
        Db::getInstance()->insert('josratr_rule', array('id_cart_rule' => (int) $rule->id, 'id_card' => (int) $card['id_card']), false, true, Db::INSERT_IGNORE);
        self::update((int) $card['id_card'], array('id_cart_rule_current' => (int) $rule->id));
    }

    /**
     * Tarjeta que paga los portes: al gastarla en parte, PrestaShop calcula el resto restando lo
     * usado (que ya incluye los portes) y luego vuelve a restar los portes. Aquí se deja el resto
     * bien (lo que tenía menos lo gastado en este pedido) antes de que PrestaShop lo guarde en el
     * email del vale nuevo; el vale nuevo no paga portes hasta que el carrito vuelva a decidirlo.
     */
    protected static function fixRemainingWithShipping(CartRule $rule, $idCard)
    {
        $cart = Context::getContext()->cart;
        if (!Validate::isLoadedObject($cart)) {
            return;
        }
        // El vale de esta tarjeta que se ha usado en el carrito
        $idParent = (int) Db::getInstance()->getValue(
            'SELECT ccr.`id_cart_rule` FROM `' . _DB_PREFIX_ . 'cart_cart_rule` ccr
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = ccr.`id_cart_rule`
            WHERE ccr.`id_cart` = ' . (int) $cart->id . ' AND r.`id_card` = ' . (int) $idCard . ' AND ccr.`id_cart_rule` != ' . (int) $rule->id
        );
        if (!$idParent) {
            return;
        }
        $parent = new CartRule((int) $idParent);
        $idOrder = (int) Order::getIdByCartId((int) $cart->id);
        if (!Validate::isLoadedObject($parent) || !$idOrder) {
            return;
        }
        // Con la tarjeta como único vale del pedido, lo gastado es el descuento del pedido. Si hay
        // más vales, se corrige al terminar el pedido (registerUsage) con lo que guarda PrestaShop.
        $inCart = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'cart_cart_rule` WHERE `id_cart` = ' . (int) $cart->id);
        if ($inCart !== 1) {
            return;
        }
        $order = new Order($idOrder);
        $used = (float) ($parent->reduction_tax ? $order->total_discounts_tax_incl : $order->total_discounts_tax_excl);
        $remaining = Tools::ps_round((float) $parent->reduction_amount - $used, 2);
        if ($remaining > 0 && abs($remaining - (float) $rule->reduction_amount) >= 0.01) {
            $rule->reduction_amount = $remaining;
            Db::getInstance()->update('cart_rule', array('reduction_amount' => $remaining), '`id_cart_rule` = ' . (int) $rule->id);
        }
        // En la base de datos el vale nuevo queda sin portes (se decide en cada carrito). El objeto
        // no se toca: PrestaShop lo usa justo después para apuntar lo gastado con los portes.
        Db::getInstance()->update('cart_rule', array('free_shipping' => 0), '`id_cart_rule` = ' . (int) $rule->id);
    }

    /**
     * Portes pagados con la tarjeta (ajuste «La tarjeta paga los portes»). PrestaShop no deja que
     * un vale de importe pague los portes; solo puede ponerlos gratis. Así que el vale de la
     * tarjeta lleva «portes gratis» solo cuando su saldo llega para todo (productos + portes):
     * entonces paga los portes y PrestaShop los descuenta del saldo. Si no llega, el cliente paga
     * los portes y la tarjeta se gasta en los productos.
     *
     * @return bool si ha cambiado algo (para volver a calcular el carrito)
     */
    public static function syncShipping($cart)
    {
        if (!Validate::isLoadedObject($cart)) {
            return false;
        }
        $rules = Db::getInstance()->executeS(
            'SELECT cr.`id_cart_rule`, cr.`reduction_amount`, cr.`free_shipping`
            FROM `' . _DB_PREFIX_ . 'cart_cart_rule` ccr
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = ccr.`id_cart_rule`
            INNER JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`id_cart_rule` = ccr.`id_cart_rule`
            WHERE ccr.`id_cart` = ' . (int) $cart->id . '
            ORDER BY cr.`reduction_amount` DESC'
        );
        if (!$rules) {
            return false;
        }
        $pay = false;
        if (Configuration::get('JOSRATR_SHIPPING_INCLUDED') && !$cart->isVirtualCart()) {
            $shipping = (float) $cart->getOrderTotal(true, Cart::ONLY_SHIPPING);
            $products = (float) $cart->getOrderTotal(true, Cart::ONLY_PRODUCTS);
            $balance = 0.0;
            foreach ($rules as $row) {
                $balance += (float) $row['reduction_amount'];
            }
            $pay = $shipping > 0 && $balance + 0.001 >= $products + $shipping;
        }
        $changed = false;
        foreach ($rules as $i => $row) {
            // Solo una tarjeta (la de más saldo) se encarga de los portes
            $want = $pay && $i === 0 ? 1 : 0;
            if ((int) $row['free_shipping'] !== $want) {
                Db::getInstance()->update('cart_rule', array('free_shipping' => $want), '`id_cart_rule` = ' . (int) $row['id_cart_rule']);
                $changed = true;
            }
        }
        if ($changed) {
            Cache::clean('Cart::getCartRules_' . (int) $cart->id . '-*');
            Cache::clean('CartRule::*');
            Cart::resetStaticCache();
        }

        return $changed;
    }

    /**
     * Apunta los usos de tarjetas en un pedido.
     */
    public static function registerUsage(Order $order)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT ocr.`id_cart_rule`, ocr.`value`, ocr.`free_shipping`, r.`id_card`
            FROM `' . _DB_PREFIX_ . 'order_cart_rule` ocr
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = ocr.`id_cart_rule`
            WHERE ocr.`id_order` = ' . (int) $order->id
        );
        foreach ($rows ?: array() as $row) {
            $exists = Db::getInstance()->getValue(
                'SELECT 1 FROM `' . _DB_PREFIX_ . 'josratr_usage` WHERE `id_order` = ' . (int) $order->id . ' AND `id_cart_rule` = ' . (int) $row['id_cart_rule']
            );
            if ($exists) {
                continue;
            }
            if (!empty($row['free_shipping'])) {
                self::fixRemainingAfterOrder((int) $row['id_card'], (int) $row['id_cart_rule'], (float) $row['value']);
            }
            Db::getInstance()->insert('josratr_usage', array(
                'id_card' => (int) $row['id_card'],
                'id_order' => (int) $order->id,
                'id_cart_rule' => (int) $row['id_cart_rule'],
                'amount' => (float) $row['value'],
                'date_add' => date('Y-m-d H:i:s'),
            ));
        }
    }

    /** Resto bien calculado de una tarjeta que ha pagado portes (ver fixRemainingWithShipping) */
    protected static function fixRemainingAfterOrder($idCard, $idParent, $used)
    {
        $parent = new CartRule((int) $idParent);
        $idClone = (int) Db::getInstance()->getValue(
            'SELECT MAX(`id_cart_rule`) FROM `' . _DB_PREFIX_ . 'josratr_rule` WHERE `id_card` = ' . (int) $idCard . ' AND `id_cart_rule` > ' . (int) $idParent
        );
        if (!Validate::isLoadedObject($parent) || !$idClone) {
            return;
        }
        $remaining = Tools::ps_round((float) $parent->reduction_amount - $used, 2);
        if ($remaining > 0) {
            Db::getInstance()->update('cart_rule', array('reduction_amount' => $remaining, 'free_shipping' => 0), '`id_cart_rule` = ' . (int) $idClone);
        }
    }

    public static function getUsage($idCard)
    {
        return Db::getInstance()->executeS(
            'SELECT u.*, o.`reference` FROM `' . _DB_PREFIX_ . 'josratr_usage` u
            LEFT JOIN `' . _DB_PREFIX_ . 'orders` o ON o.`id_order` = u.`id_order`
            WHERE u.`id_card` = ' . (int) $idCard . ' ORDER BY u.`date_add`'
        ) ?: array();
    }

    /** Activa o desactiva todos los vales de una tarjeta que aún tengan saldo */
    public static function setRulesActive($idCard, $active)
    {
        return Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'cart_rule` cr
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = cr.`id_cart_rule`
            SET cr.`active` = ' . ($active ? 1 : 0) . ', cr.`date_upd` = NOW()
            WHERE r.`id_card` = ' . (int) $idCard . ($active ? ' AND cr.`quantity` > 0' : '')
        );
    }

    public static function setExpiry($idCard, $date)
    {
        $date = date('Y-m-d 23:59:59', strtotime($date));
        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'cart_rule` cr
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = cr.`id_cart_rule`
            SET cr.`date_to` = \'' . pSQL($date) . '\', cr.`date_upd` = NOW()
            WHERE r.`id_card` = ' . (int) $idCard
        );

        return self::update($idCard, array('date_expire' => pSQL($date)));
    }

    /* ------------------------------------------------------------------ */
    /* Pedidos                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * Pedido pagado: crea las tarjetas de sus líneas de tarjeta regalo (una por unidad) y las envía.
     * Si el pedido se había anulado y vuelve a estar pagado, reactiva las que no se usaron.
     */
    public static function processPaidOrder(Order $order)
    {
        $module = self::module();
        $details = $order->getOrderDetailList();
        $customer = new Customer((int) $order->id_customer);
        $created = array();

        foreach ($details as $detail) {
            if (!$module->isGiftProduct((int) $detail['product_id'])) {
                continue;
            }
            $idCustomization = isset($detail['id_customization']) ? (int) $detail['id_customization'] : 0;
            $custom = $idCustomization ? self::getCustomizationData($idCustomization) : array();
            // Un producto propio que ya no está como tarjeta se vende normal: sin datos de tarjeta, no genera vale
            if (!$custom && !$module->isActiveGiftProduct((int) $detail['product_id'])) {
                continue;
            }
            $qty = max(0, (int) $detail['product_quantity'] - (int) $detail['product_quantity_refunded'] - (int) $detail['product_quantity_return']);
            // Importe de la tarjeta: el nominal del producto, el elegido en el importe libre o, en
            // productos propios marcados como tarjeta, lo pagado por unidad
            $amount = $module->getNominalAmount((int) $detail['product_id']);
            if ($amount <= 0 && !empty($custom['amount'])) {
                $amount = (float) $custom['amount'];
            }
            if ($amount <= 0) {
                $amount = (float) $detail['unit_price_tax_incl'];
            }
            $amount = round($amount, 2);
            if ($amount <= 0) {
                PrestaShopLogger::addLog('josratarjetaregalo: pedido ' . (int) $order->id . ': la línea del producto ' . (int) $detail['product_id'] . ' no tiene importe (se añadió al carrito sin los datos de la tarjeta), no se crea tarjeta.', 3, null, 'Order', (int) $order->id, true);
                continue;
            }

            for ($unit = 1; $unit <= $qty; ++$unit) {
                $existing = Db::getInstance()->getRow(
                    'SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `id_order_detail` = ' . (int) $detail['id_order_detail'] . ' AND `unit_index` = ' . (int) $unit
                );
                if ($existing) {
                    if ($existing['status'] === self::STATUS_CANCELLED && !self::getUsage((int) $existing['id_card'])) {
                        self::setRulesActive((int) $existing['id_card'], true);
                        $scheduled = $existing['send_date'] && $existing['mode'] === self::MODE_RECIPIENT && $existing['send_date'] > date('Y-m-d');
                        self::update((int) $existing['id_card'], array(
                            'status' => $scheduled ? self::STATUS_SCHEDULED : self::STATUS_PENDING,
                            'status_note' => pSQL(self::l('Reactivada: el pedido vuelve a estar pagado.')),
                        ));
                        $created[] = (int) $existing['id_card'];
                    }
                    continue;
                }

                $mode = isset($custom['mode']) && $custom['mode'] === self::MODE_RECIPIENT && Validate::isEmail($custom['recipient_email'])
                    ? self::MODE_RECIPIENT : self::MODE_BUYER;
                $result = self::create(array(
                    'amount' => $amount,
                    'id_currency' => (int) $order->id_currency,
                    'id_shop' => (int) $order->id_shop,
                    'id_lang' => (int) $order->id_lang,
                    'id_order' => (int) $order->id,
                    'id_order_detail' => (int) $detail['id_order_detail'],
                    'unit_index' => $unit,
                    'id_customer' => (int) $order->id_customer,
                    'buyer_name' => trim($customer->firstname . ' ' . $customer->lastname),
                    'buyer_email' => $customer->email,
                    'mode' => $mode,
                    'recipient_name' => isset($custom['recipient_name']) ? $custom['recipient_name'] : '',
                    'recipient_email' => isset($custom['recipient_email']) ? $custom['recipient_email'] : '',
                    'sender_name' => isset($custom['sender_name']) && $custom['sender_name'] !== '' ? $custom['sender_name'] : $customer->firstname,
                    'message' => isset($custom['message']) ? $custom['message'] : '',
                    'design' => isset($custom['design']) ? $custom['design'] : $module->getDefaultDesign(),
                    'send_date' => isset($custom['send_date']) ? $custom['send_date'] : '',
                ));
                if (is_int($result)) {
                    $created[] = $result;
                } else {
                    PrestaShopLogger::addLog('josratarjetaregalo: pedido ' . (int) $order->id . ': ' . $result, 3, null, 'Order', (int) $order->id, true);
                }
            }
        }

        foreach ($created as $idCard) {
            self::sendOnPurchase($idCard);
        }

        return $created;
    }

    /**
     * Pedido anulado o devuelto: se desactiva lo que quede de sus tarjetas.
     */
    public static function processCancelledOrder(Order $order)
    {
        $cards = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `id_order` = ' . (int) $order->id . ' AND `status` <> \'' . self::STATUS_CANCELLED . '\''
        );
        foreach ($cards ?: array() as $card) {
            $used = 0.0;
            foreach (self::getUsage((int) $card['id_card']) as $use) {
                $used += (float) $use['amount'];
            }
            self::setRulesActive((int) $card['id_card'], false);
            $note = $used > 0
                ? sprintf(self::l('Pedido anulado o devuelto. Ojo: ya se habían gastado %s de esta tarjeta; se ha desactivado el resto.'), self::price($used, (int) $card['id_currency']))
                : self::l('Pedido anulado o devuelto: tarjeta desactivada sin usar.');
            self::update((int) $card['id_card'], array('status' => self::STATUS_CANCELLED, 'status_note' => pSQL($note)));
        }
    }

    /* ------------------------------------------------------------------ */
    /* Personalización guardada en el carrito                              */
    /* ------------------------------------------------------------------ */

    public static function getCustomizationData($idCustomization)
    {
        $raw = Db::getInstance()->getValue('SELECT `data` FROM `' . _DB_PREFIX_ . 'josratr_custom` WHERE `id_customization` = ' . (int) $idCustomization);
        $data = $raw ? json_decode($raw, true) : null;

        return is_array($data) ? $data : array();
    }

    /* ------------------------------------------------------------------ */
    /* Envíos                                                               */
    /* ------------------------------------------------------------------ */

    /**
     * Al pagar: al destinatario (si toca ya) y la copia al comprador con el PDF.
     */
    public static function sendOnPurchase($idCard)
    {
        $card = self::get($idCard);
        if (!$card) {
            return;
        }
        if ($card['mode'] === self::MODE_RECIPIENT && $card['status'] !== self::STATUS_SCHEDULED) {
            self::sendToRecipient($idCard);
        }
        self::sendToBuyer($idCard);
    }

    /**
     * @return true|string
     */
    public static function sendToRecipient($idCard)
    {
        $card = self::get($idCard);
        if (!$card || $card['mode'] !== self::MODE_RECIPIENT || !Validate::isEmail($card['recipient_email'])) {
            return self::l('La tarjeta no tiene un email de destinatario válido.');
        }
        $vars = self::mailVars($card);
        $subject = sprintf(self::l('%s te ha regalado una tarjeta regalo de %s'), $card['sender_name'] !== '' ? $card['sender_name'] : Configuration::get('PS_SHOP_NAME'), $vars['{amount}']);
        $ok = self::mail($card, 'tarjeta_regalo', $subject, $vars, $card['recipient_email'], $card['recipient_name']);
        if ($ok) {
            self::update($idCard, array('status' => self::STATUS_SENT, 'sent_at' => date('Y-m-d H:i:s'), 'status_note' => ''));

            return true;
        }
        $reason = self::l('PrestaShop no ha podido enviar el email al destinatario (revisa la configuración de correo de la tienda).');
        self::update($idCard, array('status' => self::STATUS_ERROR, 'status_note' => pSQL($reason)));

        return $reason;
    }

    /**
     * Copia al comprador, con el PDF. En el modo "la entrego yo" es el único envío.
     *
     * @return true|string
     */
    public static function sendToBuyer($idCard)
    {
        $card = self::get($idCard);
        if (!$card || !Validate::isEmail($card['buyer_email'])) {
            return self::l('La tarjeta no tiene un email de comprador válido.');
        }
        $vars = self::mailVars($card);
        if ($card['mode'] === self::MODE_RECIPIENT) {
            if ($card['status'] === self::STATUS_SCHEDULED) {
                $vars['{intro}'] = sprintf(self::l('Tu tarjeta regalo para %s está lista. Se la enviaremos a %s el %s.'), $card['recipient_name'], $card['recipient_email'], self::formatDate($card['send_date']));
            } elseif ($card['status'] === self::STATUS_SENT) {
                $vars['{intro}'] = sprintf(self::l('Hemos enviado tu tarjeta regalo a %s (%s). Te dejamos una copia por si quieres imprimirla.'), $card['recipient_name'], $card['recipient_email']);
            } else {
                $vars['{intro}'] = sprintf(self::l('Tu tarjeta regalo para %s está lista. Te dejamos una copia por si quieres imprimirla.'), $card['recipient_name']);
            }
        } else {
            $vars['{intro}'] = self::l('Aquí tienes tu tarjeta regalo para entregarla tú. Va adjunta en PDF, lista para imprimir.');
        }
        $subject = sprintf(self::l('Tu tarjeta regalo de %s'), $vars['{amount}']);
        $ok = self::mail($card, 'tarjeta_regalo_comprador', $subject, $vars, $card['buyer_email'], $card['buyer_name']);
        if ($ok && $card['mode'] === self::MODE_BUYER && in_array($card['status'], array(self::STATUS_PENDING, self::STATUS_ERROR), true)) {
            self::update($idCard, array('status' => self::STATUS_DELIVERED, 'sent_at' => date('Y-m-d H:i:s'), 'status_note' => ''));
        }
        if (!$ok) {
            $reason = self::l('PrestaShop no ha podido enviar el email al comprador (revisa la configuración de correo de la tienda).');
            if ($card['mode'] === self::MODE_BUYER) {
                self::update($idCard, array('status' => self::STATUS_ERROR, 'status_note' => pSQL($reason)));
            }

            return $reason;
        }

        return true;
    }

    /**
     * Envía las tarjetas programadas cuya fecha ha llegado (desde las 8:00).
     *
     * @return int cuántas se han enviado
     */
    public static function processQueue($limit = 30)
    {
        if ((int) date('G') < self::SEND_HOUR) {
            return 0;
        }
        $rows = Db::getInstance()->executeS(
            'SELECT `id_card` FROM `' . _DB_PREFIX_ . 'josratr_card`
            WHERE `status` = \'' . self::STATUS_SCHEDULED . '\' AND `send_date` <= \'' . pSQL(date('Y-m-d')) . '\'
            ORDER BY `send_date`, `id_card` LIMIT ' . (int) $limit
        );
        $sent = 0;
        foreach ($rows ?: array() as $row) {
            // Se marca antes de enviar para que dos procesos a la vez no la manden dos veces
            $affected = Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'josratr_card` SET `status` = \'' . self::STATUS_PENDING . '\'
                WHERE `id_card` = ' . (int) $row['id_card'] . ' AND `status` = \'' . self::STATUS_SCHEDULED . '\''
            ) && Db::getInstance()->Affected_Rows();
            if (!$affected) {
                continue;
            }
            if (self::sendToRecipient((int) $row['id_card']) === true) {
                ++$sent;
            }
        }

        return $sent;
    }

    protected static function mail(array $card, $template, $subject, array $vars, $to, $toName)
    {
        $module = self::module();
        $idLang = $module->getMailLang((int) $card['id_lang']);
        $attachment = null;
        $pdf = self::pdf($card);
        if ($pdf !== '') {
            $attachment = array(
                'content' => $pdf,
                'name' => 'tarjeta-regalo-' . $card['code'] . '.pdf',
                'mime' => 'application/pdf',
            );
        }

        return (bool) Mail::Send(
            $idLang,
            $template,
            $subject,
            $vars,
            $to,
            $toName !== '' ? $toName : null,
            null,
            null,
            $attachment,
            null,
            _PS_MODULE_DIR_ . 'josratarjetaregalo/mails/',
            false,
            (int) $card['id_shop']
        );
    }

    public static function mailVars(array $card)
    {
        $module = self::module();
        $context = Context::getContext();
        $balance = self::balance($card);
        $message = (string) $card['message'];
        $esc = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };

        return array(
            '{amount}' => self::price((float) $card['amount'], (int) $card['id_currency']),
            '{balance}' => self::price($balance['balance'], (int) $card['id_currency']),
            '{code}' => $balance['code'],
            '{expire}' => self::formatDate($card['date_expire']),
            '{recipient_name}' => $esc($card['recipient_name'] !== '' ? $card['recipient_name'] : ''),
            '{sender_name}' => $esc($card['sender_name']),
            '{buyer_name}' => $esc($card['buyer_name']),
            '{message}' => $message !== '' ? nl2br($esc($message)) : '',
            '{message_block}' => $message !== ''
                ? '<div style="margin:18px 0;padding:14px 18px;background:#f7f5f0;border-left:4px solid #c9a227;font-style:italic;font-size:15px;line-height:1.5;color:#333">' . nl2br($esc($message)) . '</div>'
                : '',
            '{message_txt}' => $message,
            '{design_url}' => $module->getDesignUrl($card['design']),
            '{balance_url}' => $context->link->getModuleLink('josratarjetaregalo', 'saldo', array('code' => $balance['code']), true, (int) $card['id_lang'], (int) $card['id_shop']),
            '{shop_link}' => $context->link->getPageLink('index', true, (int) $card['id_lang'], null, false, (int) $card['id_shop']),
            '{intro}' => '',
        );
    }

    /**
     * Precio con formato de la tienda (Tools::displayPrice ya no existe en PrestaShop 9).
     */
    public static function price($amount, $idCurrency = null)
    {
        $context = Context::getContext();
        $currency = $idCurrency ? Currency::getCurrencyInstance((int) $idCurrency) : $context->currency;
        if (!Validate::isLoadedObject($currency)) {
            $currency = Currency::getCurrencyInstance((int) Configuration::get('PS_CURRENCY_DEFAULT'));
        }
        try {
            $locale = null;
            if (method_exists('Tools', 'getContextLocale')) {
                $locale = Tools::getContextLocale($context);
            } elseif (method_exists($context, 'getCurrentLocale')) {
                $locale = $context->getCurrentLocale();
            }
            if ($locale) {
                return $locale->formatPrice((float) $amount, $currency->iso_code);
            }
        } catch (Exception $e) {
        } catch (Throwable $e) {
        }
        if (method_exists('Tools', 'displayPrice')) {
            return call_user_func(array('Tools', 'displayPrice'), (float) $amount, $currency);
        }

        return number_format((float) $amount, 2, ',', '.') . ' ' . $currency->sign;
    }

    public static function formatDate($date)
    {
        if (!$date || strpos((string) $date, '0000') === 0) {
            return '';
        }

        return date('d/m/Y', strtotime($date));
    }

    /* ------------------------------------------------------------------ */
    /* PDF                                                                  */
    /* ------------------------------------------------------------------ */

    /**
     * PDF de la tarjeta (A5 apaisado) con el TCPDF que trae PrestaShop. Devuelve el contenido o ''.
     */
    /** Color #rrggbb a RGB (el de la ficha), con el de por defecto si no es válido */
    protected static function hexToRgb($hex)
    {
        if (!preg_match('/^#([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/', $hex, $m)) {
            return array(142, 27, 34);
        }

        return array(hexdec($m[1]), hexdec($m[2]), hexdec($m[3]));
    }

    public static function pdf(array $card)
    {
        if (!class_exists('TCPDF')) {
            return '';
        }
        try {
            $module = self::module();
            $balance = self::balance($card);
            $shopName = Configuration::get('PS_SHOP_NAME', null, null, (int) $card['id_shop']);

            // A4 vertical con la tarjeta a tamaño real (85,6 x 54 mm, como una de crédito):
            // la cara con el diseño, el importe y el código, y al lado el reverso con el mensaje,
            // las dos con marcas para recortar
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->SetCreator($shopName);
            $pdf->SetAuthor($shopName);
            $pdf->SetTitle(self::l('Tarjeta regalo') . ' ' . $balance['code']);
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetMargins(0, 0, 0);
            $pdf->SetAutoPageBreak(false, 0);
            $pdf->AddPage();
            // Interlineado holgado: con el alto fijo de línea, algunos visores montaban las líneas
            $pdf->setCellHeightRatio(1.4);

            $font = 'dejavusans';
            $pageW = $pdf->getPageWidth();
            $cw = 85.6;
            $ch = 54;
            $r = 3.2;
            $gap = 10;
            $x1 = ($pageW - 2 * $cw - $gap) / 2;
            $x2 = $x1 + $cw + $gap;
            $y = 40;
            $accent = self::hexToRgb((string) Configuration::get('JOSRATR_ACCENT'));
            $amount = self::price((float) $card['amount'], (int) $card['id_currency']);

            // Encabezado
            $pdf->SetTextColor(40, 40, 40);
            $pdf->SetFont($font, 'B', 16);
            $pdf->SetXY($x1, 16);
            $pdf->Cell(2 * $cw + $gap, 8, self::l('Tu tarjeta regalo') . ' · ' . $shopName, 0, 2, 'L');
            $pdf->SetFont($font, '', 9);
            $pdf->SetTextColor(110, 110, 110);
            $pdf->Cell(2 * $cw + $gap, 5, self::l('Imprímela a tamaño real (100 %), recorta las dos caras y pégalas o dóblala por la mitad.'), 0, 0, 'L');

            // Cara: diseño arriba, franja con el código abajo
            $imgH = $cw / 2;
            $pdf->StartTransform();
            $pdf->RoundedRect($x1, $y, $cw, $ch, $r, '1111', 'CNZ');
            $pdf->SetFillColor($accent[0], $accent[1], $accent[2]);
            $pdf->Rect($x1, $y, $cw, $ch, 'F');
            $image = $module->getDesignPath($card['design']);
            if ($image && is_file($image)) {
                $pdf->Image($image, $x1, $y, $cw, $imgH, '', '', '', true, 300);
            }
            $pdf->StopTransform();

            // Importe sobre el diseño
            $pdf->SetFont($font, 'B', 11);
            $pillW = $pdf->GetStringWidth($amount) + 5;
            $pdf->SetFillColor(255, 255, 255);
            $pdf->RoundedRect($x1 + $cw - $pillW - 3, $y + $imgH - 9, $pillW, 6.5, 1.5, '1111', 'F');
            $pdf->SetTextColor(30, 30, 30);
            $pdf->SetXY($x1 + $cw - $pillW - 3, $y + $imgH - 9);
            $pdf->Cell($pillW, 6.5, $amount, 0, 0, 'C');

            // Código en la franja
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont($font, '', 5.5);
            $pdf->SetXY($x1 + 4, $y + $imgH + 1.6);
            $pdf->Cell($cw - 8, 3, Tools::strtoupper(self::l('Código')), 0, 2, 'L');
            $pdf->SetFont('dejavusansmono', 'B', 12);
            $pdf->SetX($x1 + 4);
            $pdf->Cell($cw - 8, 5.5, $balance['code'], 0, 0, 'L');
            $pdf->SetFont($font, '', 5.5);
            $pdf->SetXY($x1 + 4, $y + $imgH + 1.6);
            $pdf->Cell($cw - 8, 3, self::l('Válida hasta') . ' ' . self::formatDate($card['date_expire']), 0, 0, 'R');

            // Reverso
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->SetLineWidth(0.2);
            $pdf->RoundedRect($x2, $y, $cw, $ch, $r, '1111', 'D');
            $pdf->SetFillColor($accent[0], $accent[1], $accent[2]);
            $pdf->Rect($x2 + 5, $y + 5, 10, 0.8, 'F');
            $pdf->SetTextColor(40, 40, 40);
            $by = $y + 8;
            $pdf->SetFont($font, '', 8);
            foreach (array(
                array(self::l('Para:'), (string) $card['recipient_name']),
                array(self::l('De:'), (string) $card['sender_name']),
            ) as $row) {
                if ($row[1] === '') {
                    continue;
                }
                $pdf->SetXY($x2 + 5, $by);
                $pdf->SetFont($font, '', 7);
                $pdf->SetTextColor(120, 120, 120);
                $pdf->Cell(9, 4.5, $row[0], 0, 0, 'L');
                $pdf->SetFont($font, 'B', 8.5);
                $pdf->SetTextColor(40, 40, 40);
                $pdf->Cell($cw - 19, 4.5, $row[1], 0, 0, 'L', false, '', 1);
                $by += 5;
            }
            if ((string) $card['message'] !== '') {
                $pdf->SetFont($font, 'I', 8);
                $pdf->MultiCell($cw - 10, 0, (string) $card['message'], 0, 'L', false, 1, $x2 + 5, $by + 1, true, 0, false, true, $y + $ch - 12 - ($by + 1), 'T', true);
            }
            $pdf->SetFont($font, '', 5.5);
            $pdf->SetTextColor(120, 120, 120);
            $pdf->MultiCell($cw - 10, 0, sprintf(
                self::l('Úsala en %s escribiendo el código en el carrito. Si no la gastas entera, el resto queda para otra compra.'),
                Tools::getShopDomainSsl(false)
            ), 0, 'L', false, 1, $x2 + 5, $y + $ch - 9.5, true, 0, false, true, 7, 'T', true);

            // Marcas de corte
            $pdf->SetDrawColor(170, 170, 170);
            $pdf->SetLineWidth(0.15);
            foreach (array($x1, $x2) as $cx) {
                foreach (array(array($cx, $y), array($cx + $cw, $y), array($cx, $y + $ch), array($cx + $cw, $y + $ch)) as $c) {
                    $dx = $c[0] == $cx ? -1 : 1;
                    $dy = $c[1] == $y ? -1 : 1;
                    $pdf->Line($c[0] + $dx * 1.5, $c[1], $c[0] + $dx * 5, $c[1]);
                    $pdf->Line($c[0], $c[1] + $dy * 1.5, $c[0], $c[1] + $dy * 5);
                }
            }

            // Resumen debajo, por si se reenvía el PDF sin imprimir
            $sy = $y + $ch + 16;
            $pdf->SetTextColor(40, 40, 40);
            $pdf->SetFont($font, 'B', 11);
            $pdf->SetXY($x1, $sy);
            $pdf->Cell(2 * $cw + $gap, 6, self::l('Cómo se usa'), 0, 2, 'L');
            $pdf->SetFont($font, '', 9.5);
            $pdf->SetTextColor(70, 70, 70);
            $pdf->MultiCell(2 * $cw + $gap, 0, sprintf(
                self::l('Entra en %s, elige lo que quieras y, en el carrito, escribe el código %s en el apartado de códigos de descuento. La tarjeta vale %s y se puede usar hasta el %s. Si no la gastas entera, el resto queda para otra compra; el saldo se puede consultar en la tienda.'),
                Tools::getShopDomainSsl(false),
                $balance['code'],
                $amount,
                self::formatDate($card['date_expire'])
            ), 0, 'L', false, 1, $x1, $sy + 7);

            return $pdf->Output('', 'S');
        } catch (Exception $e) {
            PrestaShopLogger::addLog('josratarjetaregalo: no se pudo generar el PDF: ' . $e->getMessage(), 2);
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('josratarjetaregalo: no se pudo generar el PDF: ' . $e->getMessage(), 2);
        }

        return '';
    }
}
