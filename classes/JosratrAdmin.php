<?php
/**
 * Configuración del módulo: tarjetas en venta, tarjetas vendidas, ficha, alta manual, ajustes,
 * diseños y ayuda.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class JosratrAdmin
{
    const PER_PAGE = 50;

    /** @var Josratarjetaregalo */
    protected $module;

    /** @var Context */
    protected $context;

    protected $tab = 'cards';

    public function __construct($module)
    {
        $this->module = $module;
        $this->context = Context::getContext();
        $tab = (string) Tools::getValue('jtab', 'cards');
        $this->tab = in_array($tab, array('cards', 'card', 'create', 'sale', 'sale_edit', 'settings', 'designs', 'help'), true) ? $tab : 'cards';
    }

    protected function l($string)
    {
        return $this->module->l($string, 'josratradmin');
    }

    protected function url(array $extra = array())
    {
        return $this->module->getConfigUrl($extra);
    }

    /* ------------------------------------------------------------------ */
    /* Acciones                                                             */
    /* ------------------------------------------------------------------ */

    public function processRequest()
    {
        $html = '';
        if (Tools::getValue('josratr_ok')) {
            $html .= $this->module->displayConfirmation(Tools::safeOutput((string) Tools::getValue('josratr_ok')));
        }

        if (Tools::isSubmit('submitJosratrSettings')) {
            $html .= $this->saveSettings();
        } elseif (Tools::isSubmit('submitJosratrSale')) {
            $html .= $this->saveSale();
        } elseif (Tools::getValue('josratr_sale_action')) {
            $html .= $this->saleAction();
        } elseif (Tools::isSubmit('submitJosratrCreate')) {
            $html .= $this->createManual();
        } elseif (Tools::isSubmit('submitJosratrDesignUpload')) {
            $html .= $this->uploadDesign();
        } elseif (Tools::getValue('josratr_design_action')) {
            $html .= $this->designAction();
        } elseif (Tools::getValue('josratr_card_action')) {
            $html .= $this->cardAction();
        }

        return $html;
    }

    protected function redirect(array $params, $message)
    {
        $params['josratr_ok'] = $message;
        Tools::redirectAdmin($this->url($params));
    }

    protected function saveSettings()
    {
        $errors = array();
        $months = (int) Tools::getValue('JOSRATR_EXPIRY_MONTHS');
        if ($months < 1 || $months > 120) {
            $errors[] = $this->l('La caducidad tiene que estar entre 1 y 120 meses.');
        }
        $maxlen = (int) Tools::getValue('JOSRATR_MSG_MAXLEN');
        if ($maxlen < 20 || $maxlen > 1000) {
            $errors[] = $this->l('La longitud del mensaje tiene que estar entre 20 y 1000 caracteres.');
        }
        $accent = trim((string) Tools::getValue('JOSRATR_ACCENT'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $errors[] = $this->l('El color de la ficha tiene que ser un color en formato #rrggbb, por ejemplo #8e1b22.');
        }
        $paid = $this->postedStates('JOSRATR_PAID_STATES');
        if (!$paid) {
            $errors[] = $this->l('Marca al menos un estado de pedido pagado: es cuando se crean y se envían las tarjetas.');
        }
        $cancel = $this->postedStates('JOSRATR_CANCEL_STATES');
        if (array_intersect($paid, $cancel)) {
            $errors[] = $this->l('Un mismo estado no puede ser a la vez "pagado" y "anulado".');
        }

        if ($errors) {
            return $this->module->displayError(implode('<br>', array_map('Tools::safeOutput', $errors)));
        }

        $oldCumulable = (int) Configuration::get('JOSRATR_CUMULABLE');
        Configuration::updateValue('JOSRATR_EXPIRY_MONTHS', $months);
        Configuration::updateValue('JOSRATR_CUMULABLE', (int) Tools::getValue('JOSRATR_CUMULABLE'));
        Configuration::updateValue('JOSRATR_SHIPPING_INCLUDED', (int) Tools::getValue('JOSRATR_SHIPPING_INCLUDED'));
        Configuration::updateValue('JOSRATR_ALLOW_DISCOUNTS', (int) Tools::getValue('JOSRATR_ALLOW_DISCOUNTS'));
        Configuration::updateValue('JOSRATR_MSG_MAXLEN', $maxlen);
        Configuration::updateValue('JOSRATR_ACCENT', $accent);
        Configuration::updateValue('JOSRATR_ALLOW_SCHEDULE', (int) Tools::getValue('JOSRATR_ALLOW_SCHEDULE'));
        Configuration::updateValue('JOSRATR_PAID_STATES', json_encode($paid));
        Configuration::updateValue('JOSRATR_CANCEL_STATES', json_encode($cancel));

        // Acumulable con otros cupones: se aplica también a las tarjetas ya vendidas
        if ($oldCumulable !== (int) Configuration::get('JOSRATR_CUMULABLE')) {
            Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'cart_rule` cr INNER JOIN `' . _DB_PREFIX_ . 'josratr_rule` r ON r.`id_cart_rule` = cr.`id_cart_rule`
                SET cr.`cart_rule_restriction` = ' . (Configuration::get('JOSRATR_CUMULABLE') ? 0 : 1)
            );
        }

        // Descuentos de grupo / reglas de catálogo: se aplica el ajuste a las tarjetas en venta
        $sync = $this->module->syncProducts();
        if ($sync !== true) {
            return $this->module->displayError($sync);
        }

        $this->redirect(array('jtab' => 'settings'), $this->l('Ajustes guardados.'));

        return '';
    }

    /** Guarda la ficha de una tarjeta en venta (nueva o editada) */
    protected function saveSale()
    {
        $idProduct = (int) Tools::getValue('id_product');
        $existing = $idProduct ? $this->module->getSaleCard($idProduct) : null;
        if ($idProduct && !$existing) {
            return $this->module->displayError($this->l('Esa tarjeta ya no está en el listado: vuelve al listado y créala de nuevo.'));
        }
        $type = $existing ? $existing['type'] : (string) Tools::getValue('type');
        if (!in_array($type, array(Josratarjetaregalo::TYPE_FIXED, Josratarjetaregalo::TYPE_FREE, Josratarjetaregalo::TYPE_OWN), true)) {
            return $this->module->displayError($this->l('Elige el tipo de tarjeta: importe fijo, importe a elegir o un producto tuyo.'));
        }
        $errors = array();
        $amount = $this->number(Tools::getValue('amount'));
        $min = $this->number(Tools::getValue('amount_min'));
        $max = $this->number(Tools::getValue('amount_max'));
        $idCategory = (int) Tools::getValue('id_category');
        $idTax = (int) Tools::getValue('id_tax_rules_group');

        if ($type === Josratarjetaregalo::TYPE_FIXED && $amount <= 0) {
            $errors[] = $this->l('Escribe el importe de la tarjeta (un número mayor que cero, por ejemplo 50).');
        }
        if ($type === Josratarjetaregalo::TYPE_FREE && ($min <= 0 || $max < $min)) {
            $errors[] = $this->l('El importe a elegir necesita un mínimo mayor que cero y un máximo igual o mayor que el mínimo.');
        }
        if ($type === Josratarjetaregalo::TYPE_OWN && !$existing) {
            $idProduct = (int) Tools::getValue('own_id_product');
            if (!$idProduct || !Validate::isLoadedObject(new Product($idProduct))) {
                $errors[] = sprintf($this->l('No hay ningún producto con el ID "%s".'), Tools::getValue('own_id_product'));
            } elseif ($this->module->getSaleCard($idProduct)) {
                $errors[] = sprintf($this->l('El producto con ID %d ya está en el listado de tarjetas.'), $idProduct);
            }
        }
        if ($type !== Josratarjetaregalo::TYPE_OWN) {
            if (!$idCategory || !Validate::isLoadedObject(new Category($idCategory))) {
                $errors[] = $this->l('Elige la categoría donde va la tarjeta.');
            }
            if ($idTax && !Validate::isLoadedObject(new TaxRulesGroup($idTax))) {
                $errors[] = $this->l('El IVA elegido ya no existe: elige otro.');
            }
            $name = trim((string) Tools::getValue('name'));
            if ($name !== '' && !Validate::isCatalogName($name)) {
                $errors[] = $this->l('El nombre lleva caracteres que PrestaShop no admite en un producto (< > ; = # { }).');
            }
        }
        $designs = array();
        if (Tools::getValue('designs_mode') === 'some') {
            $designs = array_values(array_intersect((array) Tools::getValue('designs', array()), array_keys($this->module->getDesigns())));
            if (!$designs) {
                $errors[] = $this->l('Has marcado «Solo los que marque» pero no has marcado ningún diseño.');
            }
        }
        if ($errors) {
            return $this->module->displayError(implode('<br>', array_map('Tools::safeOutput', $errors)));
        }

        $result = $this->module->saveSaleCard(array(
            'id_product' => $idProduct,
            'type' => $type,
            'amount' => $amount,
            'amount_min' => $min,
            'amount_max' => $max,
            'name' => (string) Tools::getValue('name'),
            'id_tax_rules_group' => $idTax,
            'id_category' => $idCategory,
            'designs' => $designs,
            'design_main' => (string) Tools::getValue('design_main'),
            'active' => (int) Tools::getValue('active'),
        ));
        if (!is_int($result)) {
            return $this->module->displayError(Tools::safeOutput($result));
        }
        if ($type !== Josratarjetaregalo::TYPE_OWN) {
            // El último IVA usado sale propuesto en la siguiente tarjeta
            Configuration::updateValue('JOSRATR_ID_TAX_RULES_GROUP', $idTax);
        }

        $this->redirect(array('jtab' => 'sale'), $existing ? $this->l('Tarjeta guardada.') : $this->l('Tarjeta creada y puesta en venta.'));

        return '';
    }

    protected function saleAction()
    {
        $idProduct = (int) Tools::getValue('id_product');
        $card = $this->module->getSaleCard($idProduct);
        if (!$card) {
            return $this->module->displayError($this->l('Esa tarjeta ya no está en el listado.'));
        }
        switch ((string) Tools::getValue('josratr_sale_action')) {
            case 'toggle':
                $this->module->setSaleCardActive($idProduct, !(int) $card['active']);
                $this->redirect(array('jtab' => 'sale'), (int) $card['active'] ? $this->l('Tarjeta desactivada.') : $this->l('Tarjeta activada.'));
                break;
            case 'remove':
                if ($card['type'] !== Josratarjetaregalo::TYPE_OWN) {
                    return $this->module->displayError($this->l('Las tarjetas creadas por el módulo no se quitan del listado: desactívala y su producto deja de venderse.'));
                }
                $this->module->removeOwnSaleCard($idProduct);
                $this->redirect(array('jtab' => 'sale'), $this->l('Producto quitado del listado: ahora se vende como un producto normal.'));
                break;
        }

        return '';
    }

    protected function number($value)
    {
        return round((float) str_replace(',', '.', trim((string) $value)), 2);
    }

    protected function postedStates($key)
    {
        $ids = array();
        foreach (OrderState::getOrderStates((int) $this->context->language->id) as $state) {
            if (Tools::getValue($key . '_' . (int) $state['id_order_state'])) {
                $ids[] = (int) $state['id_order_state'];
            }
        }

        return $ids;
    }

    protected function createManual()
    {
        $errors = array();
        $amount = (float) str_replace(',', '.', Tools::getValue('amount'));
        if ($amount <= 0) {
            $errors[] = $this->l('Escribe un importe mayor que cero.');
        }
        $email = trim((string) Tools::getValue('recipient_email'));
        if ($email !== '' && !Validate::isEmail($email)) {
            $errors[] = $this->l('El email del destinatario no es válido.');
        }
        $sendDate = trim((string) Tools::getValue('send_date'));
        if ($sendDate !== '' && !Validate::isDate($sendDate)) {
            $errors[] = $this->l('La fecha de envío no es válida.');
        }
        $expire = trim((string) Tools::getValue('date_expire'));
        if ($expire !== '' && (!Validate::isDate($expire) || $expire < date('Y-m-d'))) {
            $errors[] = $this->l('La fecha de caducidad no es válida o ya ha pasado.');
        }
        $designs = $this->module->getDesigns();
        $design = (string) Tools::getValue('design');
        if (!isset($designs[$design])) {
            $design = $this->module->getDefaultDesign();
        }
        if ($errors) {
            return $this->module->displayError(implode('<br>', array_map('Tools::safeOutput', $errors)));
        }

        $employee = $this->context->employee;
        $result = JosratrGiftCard::create(array(
            'amount' => $amount,
            'id_currency' => (int) Configuration::get('PS_CURRENCY_DEFAULT'),
            'id_shop' => (int) $this->context->shop->id,
            'id_lang' => (int) Configuration::get('PS_LANG_DEFAULT'),
            'id_order' => 0,
            'id_order_detail' => 0,
            'unit_index' => 0,
            'id_customer' => 0,
            'buyer_name' => trim($employee->firstname . ' ' . $employee->lastname),
            'buyer_email' => '',
            'mode' => $email !== '' ? JosratrGiftCard::MODE_RECIPIENT : JosratrGiftCard::MODE_BUYER,
            'recipient_name' => trim((string) Tools::getValue('recipient_name')),
            'recipient_email' => $email,
            'sender_name' => trim((string) Tools::getValue('sender_name')) !== '' ? trim((string) Tools::getValue('sender_name')) : Configuration::get('PS_SHOP_NAME'),
            'message' => trim(strip_tags((string) Tools::getValue('message'))),
            'design' => $design,
            'send_date' => $sendDate,
            'date_expire' => $expire,
        ));
        if (!is_int($result)) {
            return $this->module->displayError(Tools::safeOutput($result));
        }
        JosratrGiftCard::update($result, array('status_note' => pSQL($this->l('Creada a mano desde el panel.'))));

        $msg = $this->l('Tarjeta creada.');
        $card = JosratrGiftCard::get($result);
        if ($email !== '' && $card['status'] !== JosratrGiftCard::STATUS_SCHEDULED) {
            $sent = JosratrGiftCard::sendToRecipient($result);
            $msg .= ' ' . ($sent === true ? sprintf($this->l('Enviada a %s.'), $email) : $sent);
        } elseif ($email !== '') {
            $msg .= ' ' . sprintf($this->l('Se enviará a %s el %s.'), $email, JosratrGiftCard::formatDate($card['send_date']));
        } else {
            $msg .= ' ' . $this->l('No se ha enviado a nadie: descarga el PDF desde su ficha.');
        }
        $this->redirect(array('jtab' => 'card', 'id_card' => $result), $msg);

        return '';
    }

    protected function cardAction()
    {
        $idCard = (int) Tools::getValue('id_card');
        $card = JosratrGiftCard::get($idCard);
        if (!$card) {
            return $this->module->displayError($this->l('La tarjeta no existe.'));
        }
        $action = (string) Tools::getValue('josratr_card_action');
        $back = array('jtab' => 'card', 'id_card' => $idCard);

        switch ($action) {
            case 'pdf':
                $pdf = JosratrGiftCard::pdf($card);
                if ($pdf === '') {
                    return $this->module->displayError($this->l('No se ha podido generar el PDF (falta la librería TCPDF de PrestaShop o la imagen del diseño).'));
                }
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="tarjeta-regalo-' . $card['code'] . '.pdf"');
                echo $pdf;
                exit;

            case 'resend_recipient':
                $result = JosratrGiftCard::sendToRecipient($idCard);
                if ($result === true) {
                    $this->redirect($back, sprintf($this->l('Tarjeta enviada a %s.'), $card['recipient_email']));
                }

                return $this->module->displayError(Tools::safeOutput($result));

            case 'resend_buyer':
                $result = JosratrGiftCard::sendToBuyer($idCard);
                if ($result === true) {
                    $this->redirect($back, sprintf($this->l('Copia enviada a %s.'), $card['buyer_email']));
                }

                return $this->module->displayError(Tools::safeOutput($result));

            case 'recipient':
                $email = trim((string) Tools::getValue('recipient_email'));
                if (!Validate::isEmail($email)) {
                    return $this->module->displayError($this->l('El email del destinatario no es válido.'));
                }
                $fields = array(
                    'recipient_email' => pSQL($email),
                    'recipient_name' => pSQL(trim((string) Tools::getValue('recipient_name'))),
                    'mode' => JosratrGiftCard::MODE_RECIPIENT,
                );
                $sendDate = trim((string) Tools::getValue('send_date'));
                if ($sendDate !== '' && Validate::isDate($sendDate) && $sendDate > date('Y-m-d') && !in_array($card['status'], array(JosratrGiftCard::STATUS_CANCELLED), true)) {
                    $fields['send_date'] = pSQL($sendDate);
                    $fields['status'] = JosratrGiftCard::STATUS_SCHEDULED;
                }
                JosratrGiftCard::update($idCard, $fields);
                $this->redirect($back, $this->l('Datos del destinatario guardados. Si quieres que le llegue ya, pulsa "Enviar al destinatario".'));
                break;

            case 'expiry':
                $date = trim((string) Tools::getValue('date_expire'));
                if (!Validate::isDate($date)) {
                    return $this->module->displayError($this->l('La fecha de caducidad no es válida.'));
                }
                JosratrGiftCard::setExpiry($idCard, $date);
                $this->redirect($back, sprintf($this->l('Caducidad cambiada al %s.'), JosratrGiftCard::formatDate($date)));
                break;

            case 'disable':
                JosratrGiftCard::setRulesActive($idCard, false);
                JosratrGiftCard::update($idCard, array('status' => JosratrGiftCard::STATUS_DISABLED, 'status_note' => pSQL(sprintf($this->l('Desactivada a mano el %s.'), date('d/m/Y H:i')))));
                $this->redirect($back, $this->l('Tarjeta desactivada: su código ya no se puede usar.'));
                break;

            case 'enable':
                JosratrGiftCard::setRulesActive($idCard, true);
                JosratrGiftCard::update($idCard, array('status' => $card['sent_at'] ? ($card['mode'] === JosratrGiftCard::MODE_RECIPIENT ? JosratrGiftCard::STATUS_SENT : JosratrGiftCard::STATUS_DELIVERED) : JosratrGiftCard::STATUS_PENDING, 'status_note' => pSQL(sprintf($this->l('Activada a mano el %s.'), date('d/m/Y H:i')))));
                $this->redirect($back, $this->l('Tarjeta activada de nuevo.'));
                break;
        }

        return '';
    }

    protected function uploadDesign()
    {
        if (empty($_FILES['design_file']['tmp_name']) || !is_uploaded_file($_FILES['design_file']['tmp_name'])) {
            return $this->module->displayError($this->l('No ha llegado ninguna imagen. Elige un archivo JPG o PNG.'));
        }
        $file = $_FILES['design_file'];
        $error = ImageManager::validateUpload($file, 8 * 1024 * 1024, array('jpg', 'jpeg', 'png'));
        if ($error) {
            return $this->module->displayError(Tools::safeOutput($error));
        }
        $name = trim((string) Tools::getValue('design_name'));
        if ($name === '') {
            $name = pathinfo($file['name'], PATHINFO_FILENAME);
        }
        $slug = Tools::str2url($name);
        if ($slug === '') {
            $slug = 'diseno';
        }
        $dir = $this->module->getCustomDesignDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return $this->module->displayError(sprintf($this->l('No se puede crear la carpeta %s: revisa los permisos de la carpeta img de la tienda.'), $dir));
        }
        $dest = $dir . time() . '-' . $slug . '.jpg';
        if (!ImageManager::resize($file['tmp_name'], $dest, 1200, 600, 'jpg')) {
            return $this->module->displayError($this->l('No se ha podido procesar la imagen. Prueba con otro JPG o PNG.'));
        }
        $this->redirect(array('jtab' => 'designs'), $this->l('Diseño añadido.'));

        return '';
    }

    protected function designAction()
    {
        $key = (string) Tools::getValue('design');
        $designs = $this->module->getDesigns();
        if (!isset($designs[$key])) {
            return $this->module->displayError($this->l('Ese diseño no existe.'));
        }
        $off = json_decode((string) Configuration::get('JOSRATR_DESIGNS_OFF'), true);
        $off = is_array($off) ? $off : array();
        switch ((string) Tools::getValue('josratr_design_action')) {
            case 'toggle':
                if (in_array($key, $off, true)) {
                    $off = array_values(array_diff($off, array($key)));
                } else {
                    $off[] = $key;
                }
                Configuration::updateValue('JOSRATR_DESIGNS_OFF', json_encode(array_values(array_unique($off))));
                break;
            case 'default':
                Configuration::updateValue('JOSRATR_DEFAULT_DESIGN', $key);
                $off = array_values(array_diff($off, array($key)));
                Configuration::updateValue('JOSRATR_DESIGNS_OFF', json_encode($off));
                break;
            case 'delete':
                if (!$designs[$key]['custom']) {
                    return $this->module->displayError($this->l('Los diseños de serie no se borran; puedes desactivarlos.'));
                }
                @unlink($designs[$key]['path']);
                break;
        }
        // La imagen de las tarjetas sigue a su diseño principal (si se ha desactivado o borrado, pasa a otro)
        foreach ($this->module->getModuleProductIds() as $idProduct) {
            $this->module->syncProductImage($idProduct);
        }
        $this->redirect(array('jtab' => 'designs'), $this->l('Diseños actualizados.'));

        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Pantallas                                                            */
    /* ------------------------------------------------------------------ */

    public function render()
    {
        $tabs = array(
            'cards' => $this->l('Tarjetas vendidas'),
            'sale' => $this->l('Tarjetas en venta'),
            'create' => $this->l('Crear tarjeta a mano'),
            'settings' => $this->l('Ajustes'),
            'designs' => $this->l('Diseños'),
            'help' => $this->l('Ayuda'),
        );
        $links = array();
        foreach ($tabs as $key => $label) {
            $links[] = array(
                'key' => $key,
                'label' => $label,
                'url' => $this->url(array('jtab' => $key)),
                'active' => $this->tab === $key || ($this->tab === 'card' && $key === 'cards') || ($this->tab === 'sale_edit' && $key === 'sale'),
            );
        }
        $this->context->smarty->assign(array('josratr_tabs' => $links));
        $html = $this->module->display($this->module->getLocalPath() . $this->module->name . '.php', 'views/templates/admin/tabs.tpl');

        switch ($this->tab) {
            case 'sale':
                return $html . $this->renderSaleList();
            case 'sale_edit':
                return $html . $this->renderSaleForm();
            case 'card':
                return $html . $this->renderCard();
            case 'create':
                return $html . $this->renderCreate();
            case 'settings':
                return $html . $this->renderSettings();
            case 'designs':
                return $html . $this->renderDesigns();
            case 'help':
                return $html . $this->renderHelp();
            default:
                return $html . $this->renderList();
        }
    }

    protected function tpl($file)
    {
        return $this->module->display($this->module->getLocalPath() . $this->module->name . '.php', 'views/templates/admin/' . $file);
    }

    protected function renderList()
    {
        $search = trim((string) Tools::getValue('q'));
        $status = (string) Tools::getValue('status');
        $page = max(1, (int) Tools::getValue('p'));
        $where = array('1');
        if ($search !== '') {
            $like = '\'%' . pSQL($search) . '%\'';
            $where[] = '(c.`code` LIKE ' . $like . ' OR c.`recipient_email` LIKE ' . $like . ' OR c.`recipient_name` LIKE ' . $like
                . ' OR c.`buyer_email` LIKE ' . $like . ' OR c.`buyer_name` LIKE ' . $like . ' OR c.`id_order` = ' . (int) $search . ')';
        }
        if ($status !== '' && array_key_exists($status, $this->statusOptions())) {
            $where[] = 'c.`status` = \'' . pSQL($status) . '\'';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'josratr_card` c WHERE ' . $whereSql);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $rows = Db::getInstance()->executeS(
            'SELECT c.* FROM `' . _DB_PREFIX_ . 'josratr_card` c WHERE ' . $whereSql . '
            ORDER BY c.`id_card` DESC LIMIT ' . (int) (($page - 1) * self::PER_PAGE) . ', ' . (int) self::PER_PAGE
        ) ?: array();
        $cards = array();
        foreach ($rows as $row) {
            $card = $this->module->presentCard($row);
            $card['order_url'] = $row['id_order'] ? $this->orderUrl((int) $row['id_order']) : '';
            $cards[] = $card;
        }

        $totals = Db::getInstance()->getRow(
            'SELECT COUNT(*) AS n, SUM(`amount`) AS sold FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `status` NOT IN (\'cancelled\')'
        );
        $outstanding = (float) Db::getInstance()->getValue(
            'SELECT SUM(cr.`reduction_amount`) FROM `' . _DB_PREFIX_ . 'josratr_card` c
            INNER JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`id_cart_rule` = c.`id_cart_rule_current`
            WHERE cr.`active` = 1 AND cr.`quantity` > 0 AND (cr.`date_to` IS NULL OR cr.`date_to` >= NOW())'
        );

        $pageLinks = array();
        for ($i = 1; $i <= $pages; ++$i) {
            if ($pages > 12 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 2) {
                continue;
            }
            $pageLinks[] = array('n' => $i, 'url' => $this->url(array('jtab' => 'cards', 'q' => $search, 'status' => $status, 'p' => $i)), 'active' => $i === $page);
        }

        $this->context->smarty->assign(array(
            'josratr_cards' => $cards,
            'josratr_total' => $total,
            'josratr_search' => $search,
            'josratr_status' => $status,
            'josratr_status_options' => $this->statusOptions(),
            'josratr_pages' => $pageLinks,
            'josratr_form_url' => $this->url(),
            'josratr_token' => Tools::getAdminTokenLite('AdminModules'),
            'josratr_reset_url' => $this->url(array('jtab' => 'cards')),
            'josratr_create_url' => $this->url(array('jtab' => 'create')),
            'josratr_sold' => JosratrGiftCard::price((float) $totals['sold']),
            'josratr_count' => (int) $totals['n'],
            'josratr_outstanding' => JosratrGiftCard::price($outstanding),
        ));

        return $this->tpl('list.tpl');
    }

    protected function statusOptions()
    {
        $options = array();
        foreach (array('pending', 'scheduled', 'sent', 'delivered', 'error', 'cancelled', 'disabled') as $status) {
            $options[$status] = JosratrGiftCard::statusLabel($status);
        }

        return $options;
    }

    protected function orderUrl($idOrder)
    {
        return $this->context->link->getAdminLink('AdminOrders', true, array('orderId' => (int) $idOrder), array('id_order' => (int) $idOrder, 'vieworder' => 1));
    }

    protected function renderCard()
    {
        $card = JosratrGiftCard::get((int) Tools::getValue('id_card'));
        if (!$card) {
            return $this->module->displayError($this->l('La tarjeta no existe.')) . $this->renderList();
        }
        $presented = $this->module->presentCard($card);
        $presented['order_url'] = $card['id_order'] ? $this->orderUrl((int) $card['id_order']) : '';
        $usage = array();
        foreach (JosratrGiftCard::getUsage((int) $card['id_card']) as $use) {
            $usage[] = array(
                'date' => date('d/m/Y H:i', strtotime($use['date_add'])),
                'amount' => JosratrGiftCard::price((float) $use['amount'], (int) $card['id_currency']),
                'id_order' => (int) $use['id_order'],
                'reference' => $use['reference'],
                'order_url' => $this->orderUrl((int) $use['id_order']),
            );
        }
        $designs = $this->module->getDesigns();
        $this->context->smarty->assign(array(
            'josratr_card' => $presented,
            'josratr_usage' => $usage,
            'josratr_design' => isset($designs[$card['design']]) ? $designs[$card['design']] : $designs['generico'],
            'josratr_action_url' => $this->url(array('jtab' => 'card', 'id_card' => (int) $card['id_card'])),
            'josratr_back_url' => $this->url(array('jtab' => 'cards')),
            'josratr_today' => date('Y-m-d'),
            'josratr_expire_value' => date('Y-m-d', strtotime($card['date_expire'])),
        ));

        return $this->tpl('card.tpl');
    }

    protected function renderCreate()
    {
        $designs = array();
        foreach ($this->module->getDesigns(true) as $key => $design) {
            $designs[] = array('id' => $key, 'name' => $design['name']);
        }
        $fields = array(
            'form' => array(
                'legend' => array('title' => $this->l('Crear una tarjeta a mano'), 'icon' => 'icon-gift'),
                'description' => $this->l('Para regalos, sorteos o compensaciones sin pedido. Si escribes un email se la enviamos; si no, la creas y descargas el PDF desde su ficha.'),
                'input' => array(
                    array('type' => 'text', 'name' => 'amount', 'label' => $this->l('Importe'), 'suffix' => $this->context->currency->sign, 'class' => 'fixed-width-sm', 'required' => true),
                    array('type' => 'text', 'name' => 'recipient_name', 'label' => $this->l('Nombre del destinatario')),
                    array('type' => 'text', 'name' => 'recipient_email', 'label' => $this->l('Email del destinatario'), 'desc' => $this->l('Déjalo vacío si no quieres enviarla por email.')),
                    array('type' => 'text', 'name' => 'sender_name', 'label' => $this->l('De parte de'), 'desc' => $this->l('Si lo dejas vacío pondrá el nombre de la tienda.')),
                    array('type' => 'textarea', 'name' => 'message', 'label' => $this->l('Mensaje'), 'rows' => 4),
                    array('type' => 'select', 'name' => 'design', 'label' => $this->l('Diseño'), 'options' => array('query' => $designs, 'id' => 'id', 'name' => 'name')),
                    array('type' => 'date', 'name' => 'send_date', 'label' => $this->l('Enviar el día'), 'desc' => $this->l('Vacío: se envía ahora.')),
                    array('type' => 'date', 'name' => 'date_expire', 'label' => $this->l('Caduca el'), 'desc' => sprintf($this->l('Vacío: dentro de %d meses.'), (int) Configuration::get('JOSRATR_EXPIRY_MONTHS'))),
                ),
                'submit' => array('title' => $this->l('Crear tarjeta'), 'icon' => 'process-icon-save'),
            ),
        );
        $helper = $this->helperForm('submitJosratrCreate', 'create');
        $helper->fields_value = array(
            'amount' => Tools::getValue('amount', ''),
            'recipient_name' => Tools::getValue('recipient_name', ''),
            'recipient_email' => Tools::getValue('recipient_email', ''),
            'sender_name' => Tools::getValue('sender_name', Configuration::get('PS_SHOP_NAME')),
            'message' => Tools::getValue('message', ''),
            'design' => Tools::getValue('design', $this->module->getDefaultDesign()),
            'send_date' => Tools::getValue('send_date', ''),
            'date_expire' => Tools::getValue('date_expire', ''),
        );

        return $helper->generateForm(array($fields));
    }

    protected function helperForm($submit, $tab)
    {
        $helper = new HelperForm();
        $helper->module = $this->module;
        $helper->name_controller = $this->module->name;
        $helper->identifier = 'id_card';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = $this->url(array('jtab' => $tab));
        $helper->show_toolbar = false;
        $helper->submit_action = $submit;
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();

        return $helper;
    }

    protected function taxOptions()
    {
        $taxes = array(array('id' => 0, 'name' => $this->l('Sin IVA (0 %)')));
        foreach (TaxRulesGroup::getTaxRulesGroups(true) as $group) {
            $taxes[] = array('id' => (int) $group['id_tax_rules_group'], 'name' => $group['name'] . ' (' . $this->rateText($this->module->getTaxRate((int) $group['id_tax_rules_group'])) . ')');
        }

        return $taxes;
    }

    protected function rateText($rate)
    {
        return rtrim(rtrim(number_format((float) $rate, 2, ',', ''), '0'), ',') . ' %';
    }

    protected function saleTypes()
    {
        return array(
            Josratarjetaregalo::TYPE_FIXED => $this->l('Importe fijo'),
            Josratarjetaregalo::TYPE_FREE => $this->l('Importe a elegir por el cliente'),
            Josratarjetaregalo::TYPE_OWN => $this->l('Un producto mío'),
        );
    }

    protected function renderSaleList()
    {
        $idLang = (int) $this->context->language->id;
        $types = $this->saleTypes();
        $designs = $this->module->getDesigns();
        $rows = array();
        foreach ($this->module->getSaleCards() as $idProduct => $card) {
            $product = new Product((int) $idProduct, false, $idLang);
            $exists = Validate::isLoadedObject($product);
            if ($card['type'] === Josratarjetaregalo::TYPE_FIXED) {
                $amountTxt = JosratrGiftCard::price((float) $card['amount']);
            } elseif ($card['type'] === Josratarjetaregalo::TYPE_FREE) {
                $amountTxt = JosratrGiftCard::price((float) $card['amount_min']) . ' – ' . JosratrGiftCard::price((float) $card['amount_max']);
            } else {
                $amountTxt = $this->l('Precio del producto');
            }
            $taxTxt = '';
            $categoryTxt = '';
            if ($exists) {
                $taxTxt = (int) $product->id_tax_rules_group
                    ? $this->rateText($this->module->getTaxRate((int) $product->id_tax_rules_group))
                    : $this->l('Sin IVA');
                $category = new Category((int) $product->id_category_default, $idLang);
                $categoryTxt = Validate::isLoadedObject($category) ? $category->name : '';
            }
            if ($card['designs_list']) {
                $names = array();
                foreach ($card['designs_list'] as $key) {
                    if (isset($designs[$key])) {
                        $names[] = $designs[$key]['name'];
                    }
                }
                $designsTxt = implode(', ', $names);
            } else {
                $designsTxt = $this->l('Todos');
            }
            $main = $this->module->getCardMainDesign((int) $idProduct);
            $rows[] = array(
                'id_product' => (int) $idProduct,
                'name' => $exists ? $product->name : sprintf($this->l('Producto %d (ya no existe)'), $idProduct),
                'image_url' => isset($designs[$main]) ? $designs[$main]['url'] : '',
                'product_url' => $exists ? $this->productUrl((int) $idProduct) : '',
                'front_url' => $exists && (int) $card['active'] ? $this->context->link->getProductLink($product) : '',
                'type_txt' => isset($types[$card['type']]) ? $types[$card['type']] : $card['type'],
                'amount_txt' => $amountTxt,
                'tax_txt' => $taxTxt,
                'category_txt' => $categoryTxt,
                'designs_txt' => $designsTxt,
                'active' => (int) $card['active'],
                'toggle_url' => $this->url(array('jtab' => 'sale', 'josratr_sale_action' => 'toggle', 'id_product' => (int) $idProduct)),
                'edit_url' => $this->url(array('jtab' => 'sale_edit', 'id_product' => (int) $idProduct)),
                'remove_url' => $card['type'] === Josratarjetaregalo::TYPE_OWN
                    ? $this->url(array('jtab' => 'sale', 'josratr_sale_action' => 'remove', 'id_product' => (int) $idProduct))
                    : '',
            );
        }
        $this->context->smarty->assign(array(
            'josratr_sale' => $rows,
            'josratr_new_url' => $this->url(array('jtab' => 'sale_edit')),
        ));

        return $this->tpl('sale_list.tpl');
    }

    protected function renderSaleForm()
    {
        $idLang = (int) $this->context->language->id;
        $idProduct = (int) Tools::getValue('id_product');
        $card = $idProduct ? $this->module->getSaleCard($idProduct) : null;
        if ($idProduct && !$card) {
            return $this->module->displayError($this->l('Esa tarjeta ya no está en el listado.')) . $this->renderSaleList();
        }
        $types = $this->saleTypes();
        $posted = Tools::isSubmit('submitJosratrSale');
        $f = array(
            'id_product' => $card ? (int) $idProduct : 0,
            'type' => Josratarjetaregalo::TYPE_FIXED,
            'amount' => '',
            'amount_min' => '10',
            'amount_max' => '500',
            'own_id_product' => '',
            'name' => '',
            'id_tax_rules_group' => (int) Configuration::get('JOSRATR_ID_TAX_RULES_GROUP'),
            'id_category' => (int) Configuration::get('PS_HOME_CATEGORY'),
            'designs' => array(),
            'design_main' => $this->module->getDefaultDesign(),
            'active' => 1,
        );
        if ($card) {
            $product = new Product((int) $idProduct, false, $idLang);
            $f['type'] = $card['type'];
            $f['amount'] = $card['type'] === Josratarjetaregalo::TYPE_FIXED ? $this->numberText($card['amount']) : '';
            $f['amount_min'] = $this->numberText($card['amount_min']);
            $f['amount_max'] = $this->numberText($card['amount_max']);
            $f['designs'] = $card['designs_list'];
            $f['design_main'] = $this->module->getCardMainDesign((int) $idProduct);
            $f['active'] = (int) $card['active'];
            if (Validate::isLoadedObject($product)) {
                $f['name'] = $product->name;
                $f['id_tax_rules_group'] = (int) $product->id_tax_rules_group;
                $f['id_category'] = (int) $product->id_category_default;
            }
        }
        if ($posted) {
            foreach (array('amount', 'amount_min', 'amount_max', 'own_id_product', 'name') as $key) {
                $f[$key] = (string) Tools::getValue($key);
            }
            if (!$card) {
                $f['type'] = (string) Tools::getValue('type', $f['type']);
            }
            $f['id_tax_rules_group'] = (int) Tools::getValue('id_tax_rules_group');
            $f['id_category'] = (int) Tools::getValue('id_category') ?: $f['id_category'];
            $f['designs'] = Tools::getValue('designs_mode') === 'some' ? (array) Tools::getValue('designs', array()) : array();
            $f['design_main'] = (string) Tools::getValue('design_main');
            $f['active'] = (int) Tools::getValue('active');
        }
        $f['type_txt'] = isset($types[$f['type']]) ? $types[$f['type']] : '';

        $tree = new HelperTreeCategories('josratr-sale-category');
        $tree->setUseCheckBox(false)
            ->setInputName('id_category')
            ->setSelectedCategories(array((int) $f['id_category']))
            ->setUseSearch(true);

        $designs = array();
        foreach ($this->module->getDesigns() as $key => $design) {
            $designs[] = array('key' => $key, 'name' => $design['name'], 'url' => $design['url'], 'active' => !empty($design['active']));
        }

        $this->context->smarty->assign(array(
            'f' => $f,
            'josratr_types' => $types,
            'josratr_taxes' => $this->taxOptions(),
            'josratr_tree' => $tree->render(),
            'josratr_designs' => $designs,
            'josratr_sign' => $this->context->currency->sign,
            'josratr_form_url' => $this->url(array('jtab' => 'sale_edit') + ($card ? array('id_product' => (int) $idProduct) : array())),
            'josratr_back_url' => $this->url(array('jtab' => 'sale')),
            'josratr_form_title' => $card ? sprintf($this->l('Tarjeta: %s'), $f['name'] !== '' ? $f['name'] : 'ID ' . (int) $idProduct) : '',
        ));

        return $this->tpl('sale_form.tpl');
    }

    protected function numberText($value)
    {
        return (float) $value > 0 ? rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',') : '';
    }

    protected function renderSettings()
    {
        $states = OrderState::getOrderStates((int) $this->context->language->id);

        $fields = array(
            array('form' => array(
                'legend' => array('title' => $this->l('Precio de las tarjetas'), 'icon' => 'icon-eur'),
                'description' => $this->l('Las tarjetas que vendes (importes, IVA, categoría y diseños) se crean y se cambian en la pestaña «Tarjetas en venta».'),
                'input' => array(
                    array(
                        'type' => 'switch', 'name' => 'JOSRATR_ALLOW_DISCOUNTS', 'label' => $this->l('Aplicar descuentos a las tarjetas'), 'is_bool' => true,
                        'desc' => $this->l('Descuentos de grupo (profesionales…), reglas de catálogo y precios específicos. Si está en No, una tarjeta de 50 € cuesta 50 € a todos los clientes. Los cupones del carrito no dependen de esto.'),
                        'values' => $this->switchValues('discounts'),
                    ),
                ),
                'submit' => array('title' => $this->l('Guardar'), 'name' => 'submitJosratrSettings'),
            )),
            array('form' => array(
                'legend' => array('title' => $this->l('Uso de la tarjeta'), 'icon' => 'icon-ticket'),
                'input' => array(
                    array('type' => 'text', 'name' => 'JOSRATR_EXPIRY_MONTHS', 'label' => $this->l('Caducidad'), 'suffix' => $this->l('meses'), 'class' => 'fixed-width-sm', 'desc' => $this->l('Desde que se paga el pedido. Para las ya vendidas se cambia en la ficha de cada una.')),
                    array(
                        'type' => 'switch', 'name' => 'JOSRATR_CUMULABLE', 'label' => $this->l('Se puede juntar con otros cupones'), 'is_bool' => true,
                        'desc' => $this->l('Si lo desactivas, en un pedido con tarjeta regalo no se puede usar ningún otro código (tampoco una segunda tarjeta). Se aplica también a las ya vendidas.'),
                        'values' => $this->switchValues('cumulable'),
                    ),
                    array(
                        'type' => 'switch', 'name' => 'JOSRATR_SHIPPING_INCLUDED', 'label' => $this->l('La tarjeta paga los portes'), 'is_bool' => true,
                        'desc' => $this->l('Si está en Sí y el saldo de la tarjeta llega para todo el pedido (productos y portes), los portes también se pagan con la tarjeta y se descuentan de su saldo. Si el saldo no llega para todo, la tarjeta paga los productos y el cliente paga los portes. Si está en No, los portes los paga siempre el cliente. Vale también para las tarjetas ya vendidas.'),
                        'values' => $this->switchValues('shipping'),
                    ),
                ),
                'submit' => array('title' => $this->l('Guardar'), 'name' => 'submitJosratrSettings'),
            )),
            array('form' => array(
                'legend' => array('title' => $this->l('Personalización y envío'), 'icon' => 'icon-envelope'),
                'input' => array(
                    array(
                        'type' => 'color', 'name' => 'JOSRATR_ACCENT', 'label' => $this->l('Color de la ficha'),
                        'desc' => $this->l('Color de los botones y de lo elegido en la ficha de la tarjeta regalo. Por defecto #8e1b22.'),
                    ),
                    array('type' => 'text', 'name' => 'JOSRATR_MSG_MAXLEN', 'label' => $this->l('Longitud máxima del mensaje'), 'suffix' => $this->l('caracteres'), 'class' => 'fixed-width-sm'),
                    array(
                        'type' => 'switch', 'name' => 'JOSRATR_ALLOW_SCHEDULE', 'label' => $this->l('Dejar elegir la fecha de envío'), 'is_bool' => true,
                        'desc' => $this->l('Las programadas salen ese día a partir de las 8:00.'),
                        'values' => $this->switchValues('schedule'),
                    ),
                    array(
                        'type' => 'html', 'name' => 'josratr_cron', 'label' => $this->l('Envío programado'),
                        'html_content' => '<p class="form-control-static">' . $this->l('Para que salgan a su hora, crea en Plesk (Tareas programadas, tipo "Recuperar una URL") una tarea que abra esta dirección cada 15 minutos:') . '</p>'
                            . '<input type="text" class="form-control" readonly value="' . Tools::safeOutput($this->module->getCronUrl()) . '" onclick="this.select()">'
                            . '<p class="form-control-static">' . $this->l('O, si la tarea es de tipo "Ejecutar un comando", una de estas:') . '</p>'
                            . '<input type="text" class="form-control" readonly value="' . Tools::safeOutput("wget -q -O /dev/null '" . $this->module->getCronUrl() . "'") . '" onclick="this.select()">'
                            . '<input type="text" class="form-control" style="margin-top:6px" readonly value="' . Tools::safeOutput("curl -s -o /dev/null '" . $this->module->getCronUrl() . "'") . '" onclick="this.select()">'
                            . '<p class="help-block">' . $this->l('Si no la creas, también salen cuando alguien visita la tienda o entra en el back-office (como mucho cada 15 minutos).') . '</p>',
                    ),
                ),
                'submit' => array('title' => $this->l('Guardar'), 'name' => 'submitJosratrSettings'),
            )),
            array('form' => array(
                'legend' => array('title' => $this->l('Estados de pedido'), 'icon' => 'icon-time'),
                'input' => array(
                    array(
                        'type' => 'html', 'name' => 'josratr_paid_states', 'label' => $this->l('Pedido pagado'),
                        'html_content' => $this->stateBoxes('JOSRATR_PAID_STATES', $states, $this->l('Al pasar a uno de estos estados se crean las tarjetas y se envían.')),
                    ),
                    array(
                        'type' => 'html', 'name' => 'josratr_cancel_states', 'label' => $this->l('Pedido anulado o devuelto'),
                        'html_content' => $this->stateBoxes('JOSRATR_CANCEL_STATES', $states, $this->l('Al pasar a uno de estos estados se desactiva lo que quede de sus tarjetas.')),
                    ),
                ),
                'submit' => array('title' => $this->l('Guardar'), 'name' => 'submitJosratrSettings'),
            )),
        );

        $helper = $this->helperForm('submitJosratrSettings', 'settings');
        $values = array();
        foreach (array('JOSRATR_EXPIRY_MONTHS', 'JOSRATR_CUMULABLE', 'JOSRATR_ALLOW_DISCOUNTS', 'JOSRATR_MSG_MAXLEN', 'JOSRATR_ALLOW_SCHEDULE', 'JOSRATR_ACCENT', 'JOSRATR_SHIPPING_INCLUDED') as $key) {
            $values[$key] = Tools::getValue($key, Configuration::get($key));
        }
        $values['josratr_cron'] = '';
        $values['josratr_paid_states'] = '';
        $values['josratr_cancel_states'] = '';
        $helper->fields_value = $values;

        return $helper->generateForm($fields);
    }

    /**
     * Grupo de casillas de estados pintado a mano (el tipo checkbox de HelperForm es para un solo
     * sí/no). Va dentro del formulario de ajustes, con los mismos nombres que lee postedStates().
     */
    protected function stateBoxes($key, array $states, $help)
    {
        $selected = Tools::isSubmit('submitJosratrSettings') ? $this->postedStates($key) : $this->module->getStateList($key);
        $html = '';
        foreach ($states as $state) {
            $id = (int) $state['id_order_state'];
            $html .= '<div class="checkbox"><label><input type="checkbox" name="' . $key . '_' . $id . '" value="1"'
                . (in_array($id, $selected, true) ? ' checked="checked"' : '') . '> '
                . Tools::safeOutput($state['name']) . '</label></div>';
        }

        return $html . '<p class="help-block">' . Tools::safeOutput($help) . '</p>';
    }

    protected function productUrl($idProduct)
    {
        if (version_compare(_PS_VERSION_, '1.7.0.0', '>=')) {
            return $this->context->link->getAdminLink('AdminProducts', true, array('id' => (int) $idProduct, 'productId' => (int) $idProduct), array('id_product' => (int) $idProduct, 'updateproduct' => 1));
        }

        return $this->context->link->getAdminLink('AdminProducts') . '&id_product=' . (int) $idProduct . '&updateproduct';
    }

    protected function switchValues($id)
    {
        return array(
            array('id' => $id . '_on', 'value' => 1, 'label' => $this->l('Sí')),
            array('id' => $id . '_off', 'value' => 0, 'label' => $this->l('No')),
        );
    }

    protected function renderDesigns()
    {
        $designs = array();
        $default = $this->module->getDefaultDesign();
        foreach ($this->module->getDesigns() as $key => $design) {
            $design['is_default'] = $key === $default;
            $design['toggle_url'] = $this->url(array('jtab' => 'designs', 'josratr_design_action' => 'toggle', 'design' => $key));
            $design['default_url'] = $this->url(array('jtab' => 'designs', 'josratr_design_action' => 'default', 'design' => $key));
            $design['delete_url'] = $this->url(array('jtab' => 'designs', 'josratr_design_action' => 'delete', 'design' => $key));
            $designs[] = $design;
        }
        $this->context->smarty->assign(array(
            'josratr_designs' => $designs,
            'josratr_upload_url' => $this->url(array('jtab' => 'designs')),
        ));

        return $this->tpl('designs.tpl');
    }

    protected function renderHelp()
    {
        $this->context->smarty->assign(array(
            'josratr_cron_url' => $this->module->getCronUrl(),
            'josratr_balance_url' => $this->context->link->getModuleLink($this->module->name, 'saldo', array(), true),
            'josratr_account_url' => $this->context->link->getModuleLink($this->module->name, 'mistarjetas', array(), true),
        ));

        return $this->tpl('help.tpl');
    }
}
