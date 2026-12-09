<?php
/**
 * Tarjetas regalo configurables: importes fijos o libres, personalización (destinatario,
 * mensaje, diseño y fecha de envío), vale de PrestaShop con saldo parcial, email con PDF
 * al destinatario y copia al comprador.
 *
 * @author josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosratarjetaregaloUpdater.php';
require_once dirname(__FILE__) . '/classes/JosratrGiftCard.php';

class Josratarjetaregalo extends Module
{
    /** Diseños que trae el módulo (archivo en views/img/designs/<clave>.jpg) */
    const DESIGNS = array(
        'generico' => 'Clásico',
        'cumpleanos' => 'Cumpleaños',
        'navidad' => 'Navidad',
        'elegante' => 'Elegante',
        'gracias' => 'Gracias',
    );

    /** Ajustes y sus valores por defecto */
    protected $defaults = array(
        // IVA que sale marcado al crear una tarjeta (cada tarjeta lleva el suyo)
        'JOSRATR_ID_TAX_RULES_GROUP' => -1,
        'JOSRATR_EXPIRY_MONTHS' => 12,
        'JOSRATR_CUMULABLE' => 1,
        'JOSRATR_MSG_MAXLEN' => 300,
        'JOSRATR_ALLOW_SCHEDULE' => 1,
        'JOSRATR_DESIGNS_OFF' => '[]',
        'JOSRATR_DEFAULT_DESIGN' => 'generico',
        'JOSRATR_ALLOW_DISCOUNTS' => 0,
        'JOSRATR_ACCENT' => '#8e1b22',
        'JOSRATR_SHIPPING_INCLUDED' => 0,
    );

    public function __construct()
    {
        $this->name = 'josratarjetaregalo';
        $this->tab = 'pricing_promotion';
        $this->version = '1.5.1';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.6.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Tarjetas regalo');
        $this->description = $this->l('Tarjetas regalo con importes fijos o libres, mensaje, diseño y envío por email al destinatario o al comprador, con saldo parcial.');
        $this->confirmUninstall = $this->l('Las tarjetas ya vendidas seguirán funcionando como vales, pero los productos de tarjeta regalo se desactivarán. ¿Desinstalar?');
    }

    public function getUpdater()
    {
        return new JosratarjetaregaloUpdater($this);
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                          */
    /* ------------------------------------------------------------------ */

    public function getHookList()
    {
        $hooks = array(
            'displayHeader',
            'actionFrontControllerSetMedia',
            'displayProductAdditionalInfo',
            'displayJosraTarjetaRegalo',
            'displayCustomization',
            'actionOrderStatusPostUpdate',
            'actionValidateOrder',
            'actionObjectCartRuleAddAfter',
            'actionPresentCart',
            'actionCartSave',
            'displayCustomerAccount',
        );
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            $hooks[] = 'actionValidateCartRule';
        }
        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {
            $hooks[] = 'actionProductPriceCalculation';
        }
        $hooks[] = version_compare(_PS_VERSION_, '1.7.7.0', '>=') ? 'displayAdminOrderSide' : 'displayAdminOrder';

        return array_merge($hooks, $this->getUpdater()->getHooks());
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        // Si algo de la puesta en marcha falla (por ejemplo, crear los productos), el módulo queda
        // instalado igualmente y al abrir su configuración se reintenta y se explica el motivo
        $result = $this->ensureSetup(true);
        if ($result !== true) {
            PrestaShopLogger::addLog('josratarjetaregalo: ' . $result, 2);
        }

        return true;
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        // Sin el módulo, una tarjeta comprada no generaría vale: se desactivan sus productos
        // (solo las que creó el módulo; los productos propios marcados como tarjeta siguen activos
        // y su campo de tarjeta deja de ser obligatorio para venderlos con el botón normal)
        foreach ($this->getModuleProductIds() as $idProduct) {
            Db::getInstance()->update('product', array('active' => 0), '`id_product` = ' . (int) $idProduct);
            Db::getInstance()->update('product_shop', array('active' => 0), '`id_product` = ' . (int) $idProduct);
        }
        $this->releaseCustomizationFields(true);
        $this->removeDiscountBlockers();

        foreach (array_keys($this->defaults) as $key) {
            Configuration::deleteByName($key);
        }
        foreach (array('JOSRATR_SP_IDS', 'JOSRATR_FIELD_PRODUCTS', 'JOSRATR_PRODUCTS', 'JOSRATR_FREE_PRODUCT', 'JOSRATR_ID_CATEGORY', 'JOSRATR_AMOUNTS', 'JOSRATR_FREE_ENABLED', 'JOSRATR_FREE_MIN', 'JOSRATR_FREE_MAX', 'JOSRATR_EXTRA_PRODUCTS', 'JOSRATR_SALE_MIGRATED', 'JOSRATR_PAID_STATES', 'JOSRATR_CANCEL_STATES', 'JOSRATR_CRON_TOKEN', 'JOSRATR_QUEUE_TS') as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('JOSRATARJETAREGALO_UPD_TS');
        Configuration::deleteByName('JOSRATARJETAREGALO_UPD_INFO');
        Configuration::deleteByName('JOSRATARJETAREGALO_UPD_SU');
        Configuration::deleteByName('JOSRATARJETAREGALO_UPD_LT');

        // Las tablas se conservan: guardan qué vale es de qué tarjeta y lo que se ha gastado
        return parent::uninstall();
    }

    /**
     * Instala o repara todo lo necesario: tablas, ajustes, hooks, categoría, productos y carpeta
     * de diseños. Se llama al instalar, al abrir la configuración y desde upgrade/, para que una
     * subida por FTP deje el módulo bien sin reinstalar.
     *
     * @return true|string
     */
    public function ensureSetup($installing = false)
    {
        if (!$this->createTables()) {
            return $this->l('No se han podido crear las tablas del módulo en la base de datos.');
        }

        foreach ($this->defaults as $key => $value) {
            if (Configuration::get($key) === false) {
                Configuration::updateValue($key, $value);
            }
        }
        if ((int) Configuration::get('JOSRATR_ID_TAX_RULES_GROUP') === -1) {
            Configuration::updateValue('JOSRATR_ID_TAX_RULES_GROUP', $this->guessTaxRulesGroup());
        }
        if (Configuration::get('JOSRATR_PAID_STATES') === false) {
            Configuration::updateValue('JOSRATR_PAID_STATES', json_encode($this->defaultPaidStates()));
        }
        if (Configuration::get('JOSRATR_CANCEL_STATES') === false) {
            Configuration::updateValue('JOSRATR_CANCEL_STATES', json_encode(array_values(array_filter(array(
                (int) Configuration::get('PS_OS_CANCELED'),
                (int) Configuration::get('PS_OS_REFUND'),
            )))));
        }
        if (!Configuration::get('JOSRATR_CRON_TOKEN')) {
            Configuration::updateGlobalValue('JOSRATR_CRON_TOKEN', Tools::passwdGen(24));
        }
        // La personalización de productos tiene que estar activa para separar cada tarjeta en el carrito
        if (!Configuration::get('PS_CUSTOMIZATION_FEATURE_ACTIVE')) {
            Configuration::updateGlobalValue('PS_CUSTOMIZATION_FEATURE_ACTIVE', 1);
        }

        foreach ($this->getHookList() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $this->registerHook($hook);
            }
        }

        $dir = $this->getCustomDesignDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && !file_exists($dir . 'index.php')) {
            @copy(dirname(__FILE__) . '/index.php', $dir . 'index.php');
        }

        // Tarjetas de versiones anteriores al listado (una sola vez)
        if (!Configuration::get('JOSRATR_SALE_MIGRATED')) {
            $sync = $this->syncProducts(true);
            if ($sync !== true) {
                return $sync;
            }
        }

        return true;
    }

    protected function createTables()
    {
        $engine = _MYSQL_ENGINE_;
        $p = _DB_PREFIX_;
        $sql = array(
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_card` (
                `id_card` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(32) NOT NULL,
                `id_cart_rule` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_cart_rule_current` INT UNSIGNED NOT NULL DEFAULT 0,
                `amount` DECIMAL(20,6) NOT NULL DEFAULT 0,
                `id_currency` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_lang` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_order` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_order_detail` INT UNSIGNED NOT NULL DEFAULT 0,
                `unit_index` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
                `buyer_name` VARCHAR(128) NOT NULL DEFAULT '',
                `buyer_email` VARCHAR(255) NOT NULL DEFAULT '',
                `mode` VARCHAR(16) NOT NULL DEFAULT 'buyer',
                `recipient_name` VARCHAR(128) NOT NULL DEFAULT '',
                `recipient_email` VARCHAR(255) NOT NULL DEFAULT '',
                `sender_name` VARCHAR(128) NOT NULL DEFAULT '',
                `message` TEXT NULL,
                `design` VARCHAR(64) NOT NULL DEFAULT '',
                `send_date` DATE NULL DEFAULT NULL,
                `sent_at` DATETIME NULL DEFAULT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'pending',
                `status_note` VARCHAR(255) NOT NULL DEFAULT '',
                `date_expire` DATETIME NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_card`),
                UNIQUE KEY `code` (`code`),
                KEY `id_order` (`id_order`),
                KEY `id_order_detail` (`id_order_detail`, `unit_index`),
                KEY `id_customer` (`id_customer`),
                KEY `status` (`status`, `send_date`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_rule` (
                `id_cart_rule` INT UNSIGNED NOT NULL,
                `id_card` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_cart_rule`),
                KEY `id_card` (`id_card`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_usage` (
                `id_usage` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_card` INT UNSIGNED NOT NULL,
                `id_order` INT UNSIGNED NOT NULL,
                `id_cart_rule` INT UNSIGNED NOT NULL,
                `amount` DECIMAL(20,6) NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_usage`),
                KEY `id_card` (`id_card`),
                KEY `id_order` (`id_order`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_custom` (
                `id_customization` INT UNSIGNED NOT NULL,
                `id_cart` INT UNSIGNED NOT NULL,
                `id_product` INT UNSIGNED NOT NULL,
                `data` TEXT NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_customization`),
                KEY `id_cart` (`id_cart`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_attempt` (
                `id_attempt` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `ip` VARCHAR(64) NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_attempt`),
                KEY `ip` (`ip`, `date_add`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$p}josratr_product` (
                `id_product` INT UNSIGNED NOT NULL,
                `type` VARCHAR(10) NOT NULL DEFAULT 'fixed',
                `amount` DECIMAL(20,2) NOT NULL DEFAULT 0,
                `amount_min` DECIMAL(20,2) NOT NULL DEFAULT 0,
                `amount_max` DECIMAL(20,2) NOT NULL DEFAULT 0,
                `designs` TEXT NULL,
                `design_main` VARCHAR(64) NOT NULL DEFAULT '',
                `id_image` INT UNSIGNED NOT NULL DEFAULT 0,
                `image_design` VARCHAR(64) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_product`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
        );
        foreach ($sql as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Ajustes                                                              */
    /* ------------------------------------------------------------------ */

    public function getStateList($key)
    {
        $list = json_decode((string) Configuration::get($key), true);

        return is_array($list) ? array_map('intval', $list) : array();
    }

    protected function defaultPaidStates()
    {
        $states = array();
        foreach (array('PS_OS_PAYMENT', 'PS_OS_WS_PAYMENT', 'PS_OS_OUTOFSTOCK_PAID') as $key) {
            if ((int) Configuration::get($key)) {
                $states[] = (int) Configuration::get($key);
            }
        }

        return array_values(array_unique($states));
    }

    /** Grupo de impuestos más usado en los productos de la tienda (punto de partida; se cambia en los ajustes) */
    protected function guessTaxRulesGroup()
    {
        return (int) Db::getInstance()->getValue(
            'SELECT ps.`id_tax_rules_group` FROM `' . _DB_PREFIX_ . 'product_shop` ps
            WHERE ps.`id_tax_rules_group` > 0
            GROUP BY ps.`id_tax_rules_group` ORDER BY COUNT(*) DESC'
        );
    }

    /** Porcentaje de IVA del grupo para el país por defecto de la tienda */
    public function getTaxRate($idTaxRulesGroup)
    {
        if (!(int) $idTaxRulesGroup) {
            return 0.0;
        }
        $address = new Address();
        $address->id_country = (int) Configuration::get('PS_COUNTRY_DEFAULT');
        $address->id_state = 0;
        $address->postcode = '';

        return (float) TaxManagerFactory::getManager($address, (int) $idTaxRulesGroup)->getTaxCalculator()->getTotalRate();
    }

    /* ------------------------------------------------------------------ */
    /* Tarjetas en venta (tabla josratr_product)                            */
    /* ------------------------------------------------------------------ */

    const TYPE_FIXED = 'fixed';
    const TYPE_FREE = 'free';
    const TYPE_OWN = 'own';

    /**
     * Tarjetas en venta: una fila por producto. Tipos: importe fijo y importe a elegir (productos
     * que crea el módulo) y producto propio (uno de la tienda al que se le pone la ficha de tarjeta).
     */
    public function getSaleCards($onlyActive = false)
    {
        static $cache = null;
        if ($cache === null || self::$saleCardsDirty) {
            $cache = array();
            $rows = Db::getInstance()->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'josratr_product` ORDER BY `type` = \'own\', `amount`, `id_product`');
            foreach ($rows ?: array() as $row) {
                $row['designs_list'] = json_decode((string) $row['designs'], true);
                if (!is_array($row['designs_list'])) {
                    $row['designs_list'] = array();
                }
                $cache[(int) $row['id_product']] = $row;
            }
            self::$saleCardsDirty = false;
        }
        if (!$onlyActive) {
            return $cache;
        }

        return array_filter($cache, function ($row) {
            return (int) $row['active'] === 1;
        });
    }

    /** @var bool se ha cambiado la tabla y hay que volver a leerla */
    public static $saleCardsDirty = false;

    public function getSaleCard($idProduct)
    {
        $cards = $this->getSaleCards();

        return isset($cards[(int) $idProduct]) ? $cards[(int) $idProduct] : null;
    }

    /**
     * Todos los productos de tarjeta (activos o no): un pedido de una tarjeta que luego se
     * desactiva tiene que seguir generando su vale.
     */
    public function getGiftProductIds()
    {
        return array_map('intval', array_keys($this->getSaleCards()));
    }

    /**
     * Productos que se venden ahora como tarjeta: los del módulo (activos o no, su producto ya
     * está desactivado) y los propios que estén activos en el listado. Un producto propio
     * desactivado vuelve a ser un producto normal.
     */
    public function getActiveGiftProductIds()
    {
        $ids = array();
        foreach ($this->getSaleCards() as $id => $row) {
            if ($row['type'] !== self::TYPE_OWN || (int) $row['active'] === 1) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    public function isActiveGiftProduct($idProduct)
    {
        return in_array((int) $idProduct, $this->getActiveGiftProductIds(), true);
    }

    /** Tarjetas creadas por el módulo (importe fijo e importe a elegir), no los productos propios */
    public function getModuleProductIds()
    {
        $ids = array();
        foreach ($this->getSaleCards() as $id => $row) {
            if ($row['type'] !== self::TYPE_OWN) {
                $ids[] = (int) $id;
            }
        }

        return $ids;
    }

    /**
     * Importe nominal de la tarjeta (0 si no es de importe fijo). Es lo que vale la tarjeta
     * aunque el IVA del cliente cambie lo que paga (Canarias, por ejemplo).
     */
    public function getNominalAmount($idProduct)
    {
        $card = $this->getSaleCard($idProduct);

        return $card && $card['type'] === self::TYPE_FIXED ? (float) $card['amount'] : 0.0;
    }

    public function isGiftProduct($idProduct)
    {
        return (bool) $this->getSaleCard($idProduct);
    }

    public function isFreeProduct($idProduct)
    {
        $card = $this->getSaleCard($idProduct);

        return $card && $card['type'] === self::TYPE_FREE;
    }

    /** Mínimo y máximo de una tarjeta de importe a elegir */
    public function getFreeRange($idProduct)
    {
        $card = $this->getSaleCard($idProduct);

        return array(
            'min' => $card ? (float) $card['amount_min'] : 0.0,
            'max' => $card ? (float) $card['amount_max'] : 0.0,
        );
    }

    /** Diseños que se pueden elegir en una tarjeta (todos los activos o los elegidos en su ficha) */
    public function getCardDesigns($idProduct)
    {
        $all = $this->getDesigns(true);
        $card = $this->getSaleCard($idProduct);
        if (!$card || !$card['designs_list']) {
            return $all;
        }
        $designs = array();
        foreach ($card['designs_list'] as $key) {
            if (isset($all[$key])) {
                $designs[$key] = $all[$key];
            }
        }

        return $designs ?: $all;
    }

    /** Diseño principal de una tarjeta: el que sale marcado en la ficha y en la imagen del producto */
    public function getCardMainDesign($idProduct)
    {
        $designs = $this->getCardDesigns($idProduct);
        $card = $this->getSaleCard($idProduct);
        if ($card && isset($designs[$card['design_main']])) {
            return $card['design_main'];
        }
        $default = $this->getDefaultDesign();
        if (isset($designs[$default])) {
            return $default;
        }
        reset($designs);

        return (string) key($designs);
    }

    /**
     * Guarda una tarjeta en venta. Para las de importe fijo o a elegir, crea o actualiza su
     * producto (nombre, precio, IVA, categoría, activo e imagen); para los productos propios solo
     * se les pone la ficha de tarjeta.
     *
     * @param array $data type, amount, amount_min, amount_max, name, id_tax_rules_group,
     *                    id_category, designs (lista), design_main, active, id_product (propio o al editar)
     *
     * @return int|string id_product o el motivo del error
     */
    public function saveSaleCard(array $data)
    {
        $idProduct = isset($data['id_product']) ? (int) $data['id_product'] : 0;
        $existing = $idProduct ? $this->getSaleCard($idProduct) : null;
        $type = $existing ? $existing['type'] : (string) $data['type'];
        $active = !empty($data['active']) ? 1 : 0;
        $designs = array_values(array_intersect((array) $data['designs'], array_keys($this->getDesigns())));
        $main = (string) $data['design_main'];
        if ($designs && !in_array($main, $designs, true)) {
            $main = $designs[0];
        }

        if ($type === self::TYPE_OWN) {
            if (!Validate::isLoadedObject(new Product($idProduct))) {
                return sprintf($this->l('El producto con ID %d no existe.'), $idProduct);
            }
            if ($active) {
                $this->ensureCustomizationField($idProduct);
            }
        } else {
            $amount = $type === self::TYPE_FIXED ? round((float) $data['amount'], 2) : 0.0;
            $idTax = (int) $data['id_tax_rules_group'];
            $idCategory = (int) $data['id_category'];
            $name = trim((string) $data['name']);
            if ($name === '') {
                $name = $type === self::TYPE_FIXED
                    ? sprintf($this->l('Tarjeta regalo %s'), $this->plainAmount($amount))
                    : $this->l('Tarjeta regalo (importe a elegir)');
            }
            if (!$idProduct) {
                $idProduct = $this->createGiftProduct(
                    $name,
                    $amount,
                    $idCategory,
                    $type === self::TYPE_FIXED ? 'JOSRATR-' . $this->amountKey($amount) : 'JOSRATR-LIBRE',
                    $type === self::TYPE_FIXED ? 'tarjeta-regalo-' . str_replace('.', '-', $this->amountKey($amount)) : 'tarjeta-regalo-importe-libre',
                    $idTax
                );
                if (!$idProduct) {
                    return $this->l('PrestaShop no ha dejado crear el producto de la tarjeta (revisa el nombre y la categoría).');
                }
            } else {
                $this->renameProduct($idProduct, $name);
                $this->moveProduct($idProduct, $idCategory);
            }
            $this->updateGiftProduct($idProduct, $amount, $idTax, $this->getTaxRate($idTax), $active);
        }

        $row = array(
            'id_product' => (int) $idProduct,
            'type' => pSQL($type),
            'amount' => $type === self::TYPE_FIXED ? (float) $amount : 0,
            'amount_min' => $type === self::TYPE_FREE ? round((float) $data['amount_min'], 2) : 0,
            'amount_max' => $type === self::TYPE_FREE ? round((float) $data['amount_max'], 2) : 0,
            'designs' => pSQL(json_encode($designs)),
            'design_main' => pSQL($main),
            'active' => $active,
            'date_upd' => date('Y-m-d H:i:s'),
        );
        if ($existing) {
            Db::getInstance()->update('josratr_product', $row, '`id_product` = ' . (int) $idProduct);
        } else {
            $row['id_image'] = 0;
            $row['date_add'] = $row['date_upd'];
            Db::getInstance()->insert('josratr_product', $row);
        }
        self::$saleCardsDirty = true;

        if ($type !== self::TYPE_OWN) {
            $this->syncProductImage($idProduct);
        } elseif (!$active) {
            $this->releaseCustomizationFields();
            $this->removeDiscountBlockers((int) $idProduct);
        }
        $this->applyDiscountPolicy();

        return (int) $idProduct;
    }

    /** Activa o desactiva una tarjeta en venta (y su producto, si lo creó el módulo) */
    public function setSaleCardActive($idProduct, $active)
    {
        $card = $this->getSaleCard($idProduct);
        if (!$card) {
            return;
        }
        Db::getInstance()->update('josratr_product', array('active' => $active ? 1 : 0, 'date_upd' => date('Y-m-d H:i:s')), '`id_product` = ' . (int) $idProduct);
        self::$saleCardsDirty = true;
        if ($card['type'] !== self::TYPE_OWN) {
            $this->setProductActive((int) $idProduct, $active);
        } elseif ($active) {
            $this->ensureCustomizationField((int) $idProduct);
            $this->applyDiscountPolicy();
        } else {
            $this->releaseCustomizationFields();
            $this->removeDiscountBlockers((int) $idProduct);
        }
    }

    /** Quita un producto propio del listado: vuelve a venderse como un producto normal */
    public function removeOwnSaleCard($idProduct)
    {
        $card = $this->getSaleCard($idProduct);
        if (!$card || $card['type'] !== self::TYPE_OWN) {
            return;
        }
        Db::getInstance()->delete('josratr_product', '`id_product` = ' . (int) $idProduct);
        self::$saleCardsDirty = true;
        $this->releaseCustomizationFields();
        $this->removeDiscountBlockers((int) $idProduct);
    }

    /**
     * Las tarjetas de las versiones anteriores (importes en los ajustes, importe libre y otros
     * productos por ID) pasan al listado una sola vez, tal como estaban.
     */
    protected function migrateSaleCards()
    {
        if (Configuration::get('JOSRATR_SALE_MIGRATED')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $designAll = pSQL(json_encode(array()));
        $main = pSQL((string) Configuration::get('JOSRATR_DEFAULT_DESIGN'));
        $rows = array();
        $map = json_decode((string) Configuration::get('JOSRATR_PRODUCTS'), true);
        $amounts = array();
        foreach (preg_split('/[\s,;]+/', (string) Configuration::get('JOSRATR_AMOUNTS')) as $value) {
            if ((float) $value > 0) {
                $amounts[] = $this->amountKey((float) $value);
            }
        }
        foreach (is_array($map) ? $map : array() as $key => $idProduct) {
            $rows[(int) $idProduct] = array('type' => self::TYPE_FIXED, 'amount' => (float) $key, 'active' => in_array((string) $key, $amounts, true) ? 1 : 0);
        }
        if ((int) Configuration::get('JOSRATR_FREE_PRODUCT')) {
            $rows[(int) Configuration::get('JOSRATR_FREE_PRODUCT')] = array(
                'type' => self::TYPE_FREE,
                'amount_min' => (float) Configuration::get('JOSRATR_FREE_MIN') ?: 10,
                'amount_max' => (float) Configuration::get('JOSRATR_FREE_MAX') ?: 500,
                'active' => Configuration::get('JOSRATR_FREE_ENABLED') ? 1 : 0,
            );
        }
        foreach (preg_split('/[\s,;]+/', (string) Configuration::get('JOSRATR_EXTRA_PRODUCTS')) as $id) {
            if ((int) $id > 0) {
                $rows[(int) $id] = array('type' => self::TYPE_OWN, 'active' => 1);
            }
        }
        foreach ($rows as $idProduct => $row) {
            if (!$idProduct || !Validate::isLoadedObject(new Product($idProduct))) {
                continue;
            }
            // La imagen que puso el módulo (la única del producto) se cambiará al cambiar el diseño
            $images = $row['type'] !== self::TYPE_OWN ? Image::getImages((int) Configuration::get('PS_LANG_DEFAULT'), $idProduct) : array();
            Db::getInstance()->insert('josratr_product', array(
                'id_product' => (int) $idProduct,
                'type' => pSQL($row['type']),
                'amount' => isset($row['amount']) ? (float) $row['amount'] : 0,
                'amount_min' => isset($row['amount_min']) ? (float) $row['amount_min'] : 0,
                'amount_max' => isset($row['amount_max']) ? (float) $row['amount_max'] : 0,
                'designs' => $designAll,
                'design_main' => $main,
                'id_image' => count($images) === 1 ? (int) $images[0]['id_image'] : 0,
                'active' => (int) $row['active'],
                'date_add' => $now,
                'date_upd' => $now,
            ), false, true, Db::INSERT_IGNORE);
        }
        self::$saleCardsDirty = true;
        Configuration::updateValue('JOSRATR_SALE_MIGRATED', 1);
    }

    /**
     * Repara las tarjetas en venta (subida por FTP, reinstalación...): campo de tarjeta, producto
     * activo como su fila, productos sobrantes de versiones anteriores desactivados y descuentos.
     *
     * @return true|string
     */
    public function syncProducts($quiet = false)
    {
        $this->migrateSaleCards();
        foreach ($this->getSaleCards() as $idProduct => $card) {
            if (!Validate::isLoadedObject(new Product((int) $idProduct))) {
                continue;
            }
            if ($card['type'] !== self::TYPE_OWN || (int) $card['active'] === 1) {
                $this->ensureCustomizationField((int) $idProduct);
            }
            if ($card['type'] !== self::TYPE_OWN) {
                $this->setProductActive((int) $idProduct, (int) $card['active'] === 1);
                // Tarjeta del módulo sin ninguna imagen: se le pone su diseño principal
                if (!(int) $card['id_image'] && !Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'image` WHERE `id_product` = ' . (int) $idProduct)) {
                    $this->syncProductImage((int) $idProduct);
                }
            }
        }
        $this->releaseCustomizationFields();

        // Copias de instalaciones anteriores que no están en el listado: desactivadas, para que
        // no se vendan sin la ficha de la tarjeta
        $inUse = $this->getGiftProductIds();
        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'product` p INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.`id_product` = p.`id_product`
            SET p.`active` = 0, ps.`active` = 0
            WHERE p.`reference` LIKE \'JOSRATR-%\'' . ($inUse ? ' AND p.`id_product` NOT IN (' . implode(',', array_map('intval', $inUse)) . ')' : '')
        );

        $this->applyDiscountPolicy();

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Descuentos de grupo y precios específicos en las tarjetas           */
    /* ------------------------------------------------------------------ */

    /**
     * Por defecto una tarjeta de 50 € cuesta 50 € a todo el mundo, también a los grupos con
     * descuento (profesionales…). Para eso, en cada producto de tarjeta:
     * - descuento de grupo 0 en la caché de PrestaShop (manda sobre el descuento general del grupo);
     * - un precio específico propio sin rebaja, que PrestaShop elige antes que los de las reglas
     *   de catálogo;
     * - en PrestaShop 8 y 9, además, el hook actionProductPriceCalculation deja el precio sin rebajas.
     * Si en los ajustes se permiten descuentos, se quita todo eso.
     */
    public function applyDiscountPolicy()
    {
        if (Configuration::get('JOSRATR_ALLOW_DISCOUNTS')) {
            $this->removeDiscountBlockers();

            return;
        }
        $ids = $this->getActiveGiftProductIds();
        if (!$ids) {
            return;
        }
        $groups = array();
        foreach (Group::getGroups((int) Configuration::get('PS_LANG_DEFAULT')) as $group) {
            $groups[] = (int) $group['id_group'];
        }
        foreach ($ids as $idProduct) {
            foreach ($groups as $idGroup) {
                Db::getInstance()->execute(
                    'INSERT INTO `' . _DB_PREFIX_ . 'product_group_reduction_cache` (`id_product`, `id_group`, `reduction`)
                    VALUES (' . (int) $idProduct . ', ' . (int) $idGroup . ', 0)
                    ON DUPLICATE KEY UPDATE `reduction` = 0'
                );
            }
        }

        $map = json_decode((string) Configuration::get('JOSRATR_SP_IDS'), true);
        $map = is_array($map) ? $map : array();
        foreach ($ids as $idProduct) {
            if (isset($map[$idProduct]) && Validate::isLoadedObject(new SpecificPrice((int) $map[$idProduct]))) {
                continue;
            }
            $sp = new SpecificPrice();
            $sp->id_product = (int) $idProduct;
            $sp->id_product_attribute = 0;
            $sp->id_shop = 0;
            $sp->id_shop_group = 0;
            $sp->id_currency = 0;
            $sp->id_country = 0;
            $sp->id_group = 0;
            $sp->id_customer = 0;
            $sp->id_cart = 0;
            $sp->id_specific_price_rule = 0;
            $sp->price = -1;
            $sp->from_quantity = 1;
            $sp->reduction = 0;
            $sp->reduction_type = 'amount';
            $sp->reduction_tax = 1;
            $sp->from = '0000-00-00 00:00:00';
            $sp->to = '0000-00-00 00:00:00';
            try {
                if ($sp->add()) {
                    $map[$idProduct] = (int) $sp->id;
                }
            } catch (Exception $e) {
                PrestaShopLogger::addLog('josratarjetaregalo: no se pudo crear el precio sin descuento del producto ' . (int) $idProduct . ': ' . $e->getMessage(), 2);
            }
        }
        Configuration::updateValue('JOSRATR_SP_IDS', json_encode($map));
    }

    /** Quita los bloqueos de descuento (de todas las tarjetas o de un producto) */
    protected function removeDiscountBlockers($onlyProduct = 0)
    {
        $map = json_decode((string) Configuration::get('JOSRATR_SP_IDS'), true);
        $map = is_array($map) ? $map : array();
        foreach ($map as $idProduct => $idSpecificPrice) {
            if ($onlyProduct && (int) $idProduct !== (int) $onlyProduct) {
                continue;
            }
            $sp = new SpecificPrice((int) $idSpecificPrice);
            if (Validate::isLoadedObject($sp)) {
                $sp->delete();
            }
            unset($map[$idProduct]);
        }
        Configuration::updateValue('JOSRATR_SP_IDS', json_encode($map));
        $ids = $onlyProduct ? array((int) $onlyProduct) : $this->getGiftProductIds();
        if ($ids) {
            Db::getInstance()->execute(
                'DELETE FROM `' . _DB_PREFIX_ . 'product_group_reduction_cache`
                WHERE `reduction` = 0 AND `id_product` IN (' . implode(',', array_map('intval', $ids)) . ')'
            );
        }
    }

    /**
     * PrestaShop 8 y 9: precio de la tarjeta sin rebajas de ningún tipo (salvo que se permitan).
     * Se vuelve a calcular con los mismos datos que ha usado PrestaShop (IVA, país, grupo,
     * personalización...) pero sin descuentos: así el precio con IVA sigue siendo el importe.
     */
    public function hookActionProductPriceCalculation($params)
    {
        static $busy = false;
        if ($busy || Configuration::get('JOSRATR_ALLOW_DISCOUNTS') || empty($params['id_product']) || !$this->isActiveGiftProduct((int) $params['id_product'])) {
            return;
        }
        $params['specific_price_reduction'] = 0;
        if (!empty($params['only_reduc'])) {
            return;
        }
        $busy = true;
        try {
            $specificPrice = null;
            $price = Product::priceCalculation(
                $params['id_shop'],
                (int) $params['id_product'],
                $params['id_product_attribute'],
                $params['id_country'],
                $params['id_state'],
                $params['zip_code'],
                $params['id_currency'],
                $params['id_group'],
                $params['quantity'],
                $params['use_tax'],
                6,
                false,
                false,
                $params['with_ecotax'],
                $specificPrice,
                false,
                $params['id_customer'],
                $params['use_customer_price'],
                $params['id_cart'],
                $params['real_quantity'],
                isset($params['id_customization']) ? (int) $params['id_customization'] : 0
            );
            if ($price !== null) {
                $params['price'] = (float) $price;
            }
        } catch (Exception $e) {
            // Si algo falla, se queda el precio que haya calculado PrestaShop
        }
        $busy = false;
    }

    /**
     * Importe para el nombre del producto, con espacios normales: el formato de precio de
     * PrestaShop 8/9 usa un espacio especial antes del € que no vale en nombres ni URLs.
     */
    protected function plainAmount($amount)
    {
        $decimals = floor($amount) == $amount ? 0 : 2;

        return number_format((float) $amount, $decimals, ',', '.') . ' ' . $this->currencySign();
    }

    protected function currencySign()
    {
        $currency = Currency::getCurrencyInstance((int) Configuration::get('PS_CURRENCY_DEFAULT'));
        $sign = Validate::isLoadedObject($currency) && isset($currency->sign) ? (string) $currency->sign : '€';

        return $sign !== '' ? $sign : '€';
    }

    protected function amountKey($amount)
    {
        return rtrim(rtrim(number_format((float) $amount, 2, '.', ''), '0'), '.');
    }

    /** Cambia el nombre del producto de una tarjeta (en todos los idiomas) */
    protected function renameProduct($idProduct, $name)
    {
        $product = new Product((int) $idProduct);
        if (!Validate::isLoadedObject($product)) {
            return;
        }
        foreach (Language::getLanguages(false) as $lang) {
            Db::getInstance()->update('product_lang', array('name' => pSQL($name)), '`id_product` = ' . (int) $idProduct . ' AND `id_lang` = ' . (int) $lang['id_lang']);
        }
    }

    /** Pasa el producto de una tarjeta a otra categoría (principal y asociación) */
    protected function moveProduct($idProduct, $idCategory)
    {
        $product = new Product((int) $idProduct);
        if (!Validate::isLoadedObject($product) || !$idCategory || (int) $product->id_category_default === (int) $idCategory
            || !Validate::isLoadedObject(new Category((int) $idCategory))) {
            return;
        }
        $old = (int) $product->id_category_default;
        $product->addToCategories(array((int) $idCategory));
        if ($old) {
            $product->deleteCategory($old);
        }
        Db::getInstance()->update('product', array('id_category_default' => (int) $idCategory), '`id_product` = ' . (int) $idProduct);
        Db::getInstance()->update('product_shop', array('id_category_default' => (int) $idCategory), '`id_product` = ' . (int) $idProduct);
    }

    /**
     * Imagen del producto = diseño principal de la tarjeta. Solo se cambia la imagen que puso el
     * módulo; si se han subido otras a mano, esas no se tocan.
     */
    public function syncProductImage($idProduct)
    {
        $card = $this->getSaleCard($idProduct);
        if (!$card || $card['type'] === self::TYPE_OWN) {
            return;
        }
        $main = $this->getCardMainDesign($idProduct);
        if ((int) $card['id_image'] && $card['image_design'] === $main && Validate::isLoadedObject(new Image((int) $card['id_image']))) {
            return;
        }
        $source = $this->getDesignPath($main);
        if (!$source) {
            return;
        }
        $wasCover = true;
        if ((int) $card['id_image']) {
            $old = new Image((int) $card['id_image']);
            if (Validate::isLoadedObject($old)) {
                $wasCover = (bool) $old->cover;
                $old->delete();
            }
        }
        $hasCover = (bool) Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'image` WHERE `id_product` = ' . (int) $idProduct . ' AND `cover` = 1');
        $idImage = $this->addProductImage((int) $idProduct, $source, $wasCover || !$hasCover);
        Db::getInstance()->update('josratr_product', array('id_image' => (int) $idImage, 'image_design' => pSQL($main)), '`id_product` = ' . (int) $idProduct);
        self::$saleCardsDirty = true;
    }

    protected function createGiftProduct($name, $amount, $idCategory, $reference, $linkRewrite, $idTax)
    {
        $linkRewrite = Tools::str2url($linkRewrite);
        if (!Validate::isLinkRewrite($linkRewrite)) {
            $linkRewrite = 'tarjeta-regalo';
        }
        $product = new Product();
        $product->name = array();
        $product->link_rewrite = array();
        $product->description_short = array();
        $description = $amount > 0
            ? $this->l('Tarjeta regalo para gastar en la tienda. Escribe un mensaje, elige el diseño y decide si se la enviamos por email a quien quieras o te la mandamos a ti para entregarla.')
            : $this->l('Tarjeta regalo con el importe que tú elijas. Escribe un mensaje, elige el diseño y decide si se la enviamos por email a quien quieras o te la mandamos a ti para entregarla.');
        foreach (Language::getLanguages(false) as $lang) {
            $product->name[(int) $lang['id_lang']] = $name;
            $product->link_rewrite[(int) $lang['id_lang']] = $linkRewrite;
            $product->description_short[(int) $lang['id_lang']] = '<p>' . $description . '</p>';
        }
        $product->reference = $reference;
        $product->id_category_default = (int) $idCategory;
        $product->is_virtual = 1;
        if (property_exists($product, 'product_type')) {
            $product->product_type = 'virtual';
        }
        $product->price = 0;
        $product->active = 1;
        $product->visibility = 'both';
        $product->available_for_order = 1;
        $product->show_price = 1;
        $product->minimal_quantity = 1;
        $product->out_of_stock = 1;
        $product->customizable = 1;
        $product->text_fields = 1;
        $product->id_tax_rules_group = (int) $idTax;
        if (!$product->add()) {
            return 0;
        }
        $product->addToCategories(array((int) $idCategory));
        StockAvailable::setProductOutOfStock((int) $product->id, 1);
        StockAvailable::setQuantity((int) $product->id, 0, 100000);
        $this->ensureCustomizationField((int) $product->id);

        return (int) $product->id;
    }

    /**
     * Precio sin IVA para que el final sea el importe; IVA elegido; activo y personalizable.
     */
    protected function updateGiftProduct($idProduct, $amount, $idTax, $rate, $active)
    {
        $priceExcl = $amount > 0 ? round($amount / (1 + $rate / 100), 6) : 0;
        $data = array(
            'price' => $priceExcl,
            'id_tax_rules_group' => (int) $idTax,
            'active' => $active ? 1 : 0,
            'customizable' => 1,
            'is_virtual' => 1,
        );
        $productData = $data;
        Db::getInstance()->update('product', $productData, '`id_product` = ' . (int) $idProduct);
        unset($data['is_virtual']);
        Db::getInstance()->update('product_shop', $data, '`id_product` = ' . (int) $idProduct);
        $this->ensureCustomizationField((int) $idProduct);
        if (method_exists('Product', 'flushPriceCache')) {
            Product::flushPriceCache();
        }
    }

    protected function setProductActive($idProduct, $active)
    {
        Db::getInstance()->update('product', array('active' => $active ? 1 : 0), '`id_product` = ' . (int) $idProduct);
        Db::getInstance()->update('product_shop', array('active' => $active ? 1 : 0), '`id_product` = ' . (int) $idProduct);
    }

    /**
     * Campo de personalización "de módulo" (oculto en la tienda): sirve para que cada tarjeta
     * vaya en su propia línea del carrito y del pedido, con sus datos a la vista.
     */
    public function ensureCustomizationField($idProduct)
    {
        $id = $this->getCustomizationFieldId($idProduct);
        if (!$id) {
            Db::getInstance()->insert('customization_field', array(
                'id_product' => (int) $idProduct,
                'type' => 1,
                'required' => 1,
                'is_module' => 1,
            ));
            $id = (int) Db::getInstance()->Insert_ID();
        }
        if (!$id) {
            return 0;
        }
        // Campo obligatorio (y oculto, es del módulo): así PrestaShop no deja meter la tarjeta en el
        // carrito por su botón, el de los listados o la barra fija del tema sin los datos de la
        // tarjeta, que es lo que dejaba líneas a 0 € en el importe libre
        Db::getInstance()->update('customization_field', array('required' => 1), '`id_customization_field` = ' . (int) $id);
        $tracked = json_decode((string) Configuration::get('JOSRATR_FIELD_PRODUCTS'), true);
        $tracked = is_array($tracked) ? array_map('intval', $tracked) : array();
        if (!in_array((int) $idProduct, $tracked, true)) {
            $tracked[] = (int) $idProduct;
            Configuration::updateValue('JOSRATR_FIELD_PRODUCTS', json_encode($tracked));
        }
        $shops = Shop::getShops(false, null, true);
        foreach (Language::getLanguages(false) as $lang) {
            foreach ($shops as $idShop) {
                Db::getInstance()->insert('customization_field_lang', array(
                    'id_customization_field' => (int) $id,
                    'id_lang' => (int) $lang['id_lang'],
                    'id_shop' => (int) $idShop,
                    'name' => pSQL($this->l('Tarjeta regalo')),
                ), false, true, Db::INSERT_IGNORE);
            }
        }
        $fields = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customization_field` WHERE `id_product` = ' . (int) $idProduct . ' AND `type` = 1'
            . ($this->hasColumn('customization_field', 'is_deleted') ? ' AND `is_deleted` = 0' : '')
        );
        Db::getInstance()->update('product', array('customizable' => 2, 'text_fields' => max(1, $fields)), '`id_product` = ' . (int) $idProduct);
        Db::getInstance()->update('product_shop', array('customizable' => 2, 'text_fields' => max(1, $fields)), '`id_product` = ' . (int) $idProduct);

        return $id;
    }

    /**
     * Un producto propio que deja de ser tarjeta regalo vuelve a venderse con el botón normal:
     * su campo de tarjeta deja de ser obligatorio.
     */
    protected function releaseCustomizationFields($onlyModuleProducts = false)
    {
        $tracked = json_decode((string) Configuration::get('JOSRATR_FIELD_PRODUCTS'), true);
        if (!is_array($tracked)) {
            return;
        }
        $gift = $onlyModuleProducts ? $this->getModuleProductIds() : $this->getActiveGiftProductIds();
        $keep = array();
        foreach (array_map('intval', $tracked) as $idProduct) {
            if (in_array($idProduct, $gift, true)) {
                $keep[] = $idProduct;
                continue;
            }
            $idField = $this->getCustomizationFieldId($idProduct);
            if ($idField) {
                Db::getInstance()->update('customization_field', array('required' => 0), '`id_customization_field` = ' . (int) $idField);
            }
            $deleted = $this->hasColumn('customization_field', 'is_deleted') ? ' AND `is_deleted` = 0' : '';
            $required = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customization_field` WHERE `required` = 1 AND `id_product` = ' . $idProduct . $deleted);
            if (!$required) {
                Db::getInstance()->update('product', array('customizable' => 1), '`id_product` = ' . $idProduct . ' AND `customizable` = 2');
                Db::getInstance()->update('product_shop', array('customizable' => 1), '`id_product` = ' . $idProduct . ' AND `customizable` = 2');
            }
        }
        Configuration::updateValue('JOSRATR_FIELD_PRODUCTS', json_encode($keep));
    }

    public function getCustomizationFieldId($idProduct)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `id_customization_field` FROM `' . _DB_PREFIX_ . 'customization_field`
            WHERE `id_product` = ' . (int) $idProduct . ' AND `type` = 1 AND `is_module` = 1'
            . ($this->hasColumn('customization_field', 'is_deleted') ? ' AND `is_deleted` = 0' : '')
        );
    }

    protected function hasColumn($table, $column)
    {
        static $cache = array();
        $key = $table . '.' . $column;
        if (!isset($cache[$key])) {
            $cache[$key] = (bool) Db::getInstance()->executeS('SHOW COLUMNS FROM `' . _DB_PREFIX_ . bqSQL($table) . '` LIKE \'' . pSQL($column) . '\'');
        }

        return $cache[$key];
    }

    protected function addProductImage($idProduct, $source, $cover = true)
    {
        if (!is_file($source)) {
            return 0;
        }
        try {
            if ($cover) {
                Image::deleteCover((int) $idProduct);
            }
            $image = new Image();
            $image->id_product = (int) $idProduct;
            $image->position = Image::getHighestPosition((int) $idProduct) + 1;
            $image->cover = $cover ? 1 : null;
            if (!$image->add()) {
                return 0;
            }
            $path = $image->getPathForCreation();
            ImageManager::resize($source, $path . '.jpg');
            foreach (ImageType::getImagesTypes('products') as $type) {
                ImageManager::resize($source, $path . '-' . stripslashes($type['name']) . '.jpg', (int) $type['width'], (int) $type['height']);
            }

            return (int) $image->id;
        } catch (Exception $e) {
            // Sin imagen el producto funciona igual
        } catch (Throwable $e) {
        }

        return 0;
    }

    /* ------------------------------------------------------------------ */
    /* Diseños                                                              */
    /* ------------------------------------------------------------------ */

    public function getCustomDesignDir()
    {
        return _PS_IMG_DIR_ . 'josratr/';
    }

    /**
     * Todos los diseños: clave => name, url, path, custom, active.
     */
    public function getDesigns($onlyActive = false)
    {
        $off = json_decode((string) Configuration::get('JOSRATR_DESIGNS_OFF'), true);
        $off = is_array($off) ? $off : array();
        $base = Tools::getShopDomainSsl(true) . __PS_BASE_URI__;
        $designs = array();
        foreach (self::DESIGNS as $key => $name) {
            $designs[$key] = array(
                'key' => $key,
                'name' => $this->l($name),
                'path' => dirname(__FILE__) . '/views/img/designs/' . $key . '.jpg',
                'url' => $base . 'modules/' . $this->name . '/views/img/designs/' . $key . '.jpg',
                'custom' => false,
            );
        }
        foreach (glob($this->getCustomDesignDir() . '*.jpg') ?: array() as $file) {
            $key = 'c_' . basename($file, '.jpg');
            $designs[$key] = array(
                'key' => $key,
                'name' => ucfirst(str_replace(array('-', '_'), ' ', preg_replace('/^\d+-/', '', basename($file, '.jpg')))),
                'path' => $file,
                'url' => $base . 'img/josratr/' . basename($file),
                'custom' => true,
            );
        }
        foreach ($designs as $key => &$design) {
            $design['active'] = !in_array($key, $off, true);
        }
        unset($design);
        if ($onlyActive) {
            $designs = array_filter($designs, function ($d) {
                return $d['active'];
            });
            if (!$designs) {
                $designs = array('generico' => $this->getDesigns()['generico']);
            }
        }

        return $designs;
    }

    public function getDefaultDesign()
    {
        $designs = $this->getDesigns(true);
        $key = (string) Configuration::get('JOSRATR_DEFAULT_DESIGN');

        return isset($designs[$key]) ? $key : key($designs);
    }

    public function getDesignPath($key)
    {
        $designs = $this->getDesigns();

        return isset($designs[$key]) ? $designs[$key]['path'] : $designs['generico']['path'];
    }

    public function getDesignUrl($key)
    {
        $designs = $this->getDesigns();

        return isset($designs[$key]) ? $designs[$key]['url'] : $designs['generico']['url'];
    }

    /** Idioma con plantillas de email en el módulo (si no, español o inglés) */
    public function getMailLang($idLang)
    {
        $lang = new Language((int) $idLang);
        if (Validate::isLoadedObject($lang) && is_file(dirname(__FILE__) . '/mails/' . $lang->iso_code . '/tarjeta_regalo.html')) {
            return (int) $lang->id;
        }
        foreach (array('es', 'en') as $iso) {
            $id = (int) Language::getIdByIso($iso);
            if ($id) {
                return $id;
            }
        }

        return (int) Configuration::get('PS_LANG_DEFAULT');
    }

    /* ------------------------------------------------------------------ */
    /* Hooks de la tienda                                                   */
    /* ------------------------------------------------------------------ */

    public function hookDisplayHeader($params)
    {
        // El envío programado de respaldo (si no hay tarea programada en el servidor), cada 15 minutos
        $this->maybeProcessQueue();
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        $controller = $this->context->controller;
        $page = isset($controller->php_self) ? $controller->php_self : '';

        if ($page === 'product') {
            $idProduct = (int) Tools::getValue('id_product');
            if ($this->isActiveGiftProduct($idProduct)) {
                $controller->registerStylesheet('josratr-front', 'modules/' . $this->name . '/views/css/front.css', array('media' => 'all', 'priority' => 150));
                $controller->registerJavascript('josratr-front', 'modules/' . $this->name . '/views/js/front.js', array('position' => 'bottom', 'priority' => 150));
                Media::addJsDef(array('jtrData' => $this->getFrontData($idProduct)));
            }
        }

        // Listados: sin "Añadir al carrito" en las tarjetas regalo, se van a su ficha
        $listing = $this->getListingData();
        if ($listing['ids']) {
            $controller->registerJavascript('josratr-listing', 'modules/' . $this->name . '/views/js/listing.js', array('position' => 'bottom', 'priority' => 160));
            Media::addJsDef(array('jtrListing' => $listing));
        }

        if (in_array($page, array('cart', 'order', 'order-opc'), true) && $this->cleanCart($this->context->cart)) {
            $controller->warning[] = $this->l('Una tarjeta regalo no se puede pagar con otra tarjeta regalo: hemos quitado el código del carrito. Puedes usarlo en otra compra.');
        }
    }

    /** Tarjetas en venta y la dirección de su ficha, para cambiar su botón en los listados */
    protected function getListingData()
    {
        $ids = $this->getActiveGiftProductIds();
        $urls = array();
        foreach ($ids as $id) {
            $urls[$id] = $this->context->link->getProductLink((int) $id);
        }

        return array('ids' => $ids, 'urls' => $urls, 'label' => $this->l('Personalizar'));
    }

    /**
     * Si el carrito lleva tarjetas regalo, quita los códigos de tarjeta regalo aplicados.
     *
     * @return bool si se ha quitado alguno
     */
    public function cleanCart($cart)
    {
        if (!Validate::isLoadedObject($cart) || !$this->cartHasGiftProducts($cart)) {
            return false;
        }
        $removed = false;
        foreach ($cart->getCartRules() as $rule) {
            if (JosratrGiftCard::getIdCardByRule((int) $rule['id_cart_rule'])) {
                $cart->removeCartRule((int) $rule['id_cart_rule']);
                $removed = true;
            }
        }

        return $removed;
    }

    public function cartHasGiftProducts($cart)
    {
        $ids = $this->getGiftProductIds();
        if (!$ids) {
            return false;
        }

        return (bool) Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'cart_product` WHERE `id_cart` = ' . (int) $cart->id . ' AND `id_product` IN (' . implode(',', array_map('intval', $ids)) . ')'
        );
    }

    /**
     * Una tarjeta solo entra al carrito con sus datos (desde la ficha del módulo). PrestaShop
     * avisa de que falta la personalización, pero aun así añade el producto si se usa el botón
     * del tema o el de los listados: esas líneas sin datos se quitan aquí.
     */
    public function hookActionCartSave($params)
    {
        static $busy = false;
        $cart = isset($params['cart']) ? $params['cart'] : $this->context->cart;
        if ($busy || !Validate::isLoadedObject($cart)) {
            return;
        }
        $ids = $this->getActiveGiftProductIds();
        if (!$ids) {
            return;
        }
        $busy = true;
        $where = '`id_cart` = ' . (int) $cart->id . ' AND `id_product` IN (' . implode(',', array_map('intval', $ids)) . ')
            AND (`id_customization` = 0 OR `id_customization` NOT IN (SELECT `id_customization` FROM `' . _DB_PREFIX_ . 'josratr_custom`))';
        if (Db::getInstance()->getValue('SELECT 1 FROM `' . _DB_PREFIX_ . 'cart_product` WHERE ' . $where)) {
            Db::getInstance()->delete('cart_product', $where);
            if (method_exists('Cart', 'resetStaticCache')) {
                Cart::resetStaticCache();
            }
        }
        JosratrGiftCard::syncShipping($cart);
        $busy = false;
    }

    public function hookActionPresentCart($params)
    {
        $cart = $this->context->cart;
        if (!isset($params['presentedCart'])) {
            return;
        }
        $removed = $this->cleanCart($cart);
        $shipping = JosratrGiftCard::syncShipping($cart);
        if (!$removed && !$shipping) {
            return;
        }
        // Se vuelve a presentar el carrito ya sin el código o con los portes de la tarjeta al día
        if (class_exists('PrestaShop\PrestaShop\Adapter\Presenter\Cart\CartPresenter')) {
            $presenter = new PrestaShop\PrestaShop\Adapter\Presenter\Cart\CartPresenter();
            $params['presentedCart'] = $presenter->present($cart);
        }
    }

    /** PrestaShop 9: el código no se acepta si el carrito lleva tarjetas regalo */
    public function hookActionValidateCartRule($params)
    {
        if (empty($params['cart_rule']) || empty($params['cart'])) {
            return;
        }
        if (JosratrGiftCard::getIdCardByRule((int) $params['cart_rule']->id) && $this->cartHasGiftProducts($params['cart'])) {
            $params['isValidatedByModules'] = false;
            $params['isValidatedByModulesError'] = $this->l('Una tarjeta regalo no se puede pagar con otra tarjeta regalo.');
        }
    }

    /**
     * Sitio de respaldo para la ficha de la tarjeta. El JS la coloca debajo del precio, donde van
     * las combinaciones, y solo usa este hueco si la plantilla no tiene formulario de producto.
     */
    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->renderMount($params, 'additional');
    }

    /**
     * Hook propio para colocar la ficha donde se quiera en la plantilla:
     * {hook h='displayJosraTarjetaRegalo' product=$product}
     */
    public function hookDisplayJosraTarjetaRegalo($params)
    {
        return $this->renderMount($params, 'custom');
    }

    protected function renderMount($params, $where)
    {
        static $done = array();
        $idProduct = 0;
        if (isset($params['product'])) {
            $product = $params['product'];
            $idProduct = is_array($product) || $product instanceof ArrayAccess ? (int) $product['id_product'] : (int) $product->id;
        }
        if (!$idProduct) {
            $idProduct = (int) Tools::getValue('id_product');
        }
        if (!$this->isActiveGiftProduct($idProduct) || isset($done[$where])) {
            return '';
        }
        $done[$where] = true;

        return '<div class="jtr-mount" data-jtr-mount="' . ($where === 'custom' ? 'custom' : 'additional') . '"></div>';
    }

    /** Datos y textos de la ficha para el JS (sin campos en la plantilla: lo pinta todo el JS) */
    protected function getFrontData($idProduct)
    {
        $customer = $this->context->customer;
        $currency = $this->context->currency;
        $free = null;
        if ($this->isFreeProduct($idProduct)) {
            $free = $this->getFreeRange($idProduct);
        }
        $value = $this->getNominalAmount($idProduct);
        if ($value <= 0 && !$free) {
            // Producto propio marcado como tarjeta: lo que cuesta (si tiene combinaciones, la de por defecto)
            $value = (float) Product::getPriceStatic((int) $idProduct, true, null, 2);
        }
        $designs = array();
        foreach ($this->getCardDesigns($idProduct) as $design) {
            $designs[] = array('key' => $design['key'], 'name' => $design['name'], 'url' => $design['url']);
        }
        $locale = isset($this->context->language->locale) && $this->context->language->locale
            ? $this->context->language->locale : $this->context->language->language_code;
        $accent = (string) Configuration::get('JOSRATR_ACCENT');
        $msgMax = (int) Configuration::get('JOSRATR_MSG_MAXLEN');

        return array(
            'idProduct' => (int) $idProduct,
            'ajax' => $this->context->link->getModuleLink($this->name, 'comprar', array(), true),
            'token' => Tools::getToken(false),
            'designs' => $designs,
            'defaultDesign' => $this->getCardMainDesign($idProduct),
            'free' => $free,
            'value' => round($value, 2),
            'isNominal' => $this->getNominalAmount($idProduct) > 0,
            'currency' => $currency->iso_code,
            'currencySign' => $currency->sign,
            'locale' => $locale,
            'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? $accent : '#8e1b22',
            'msgMax' => $msgMax,
            'allowSchedule' => (bool) Configuration::get('JOSRATR_ALLOW_SCHEDULE'),
            'today' => date('Y-m-d'),
            'maxDate' => date('Y-m-d', strtotime('+1 year')),
            'senderName' => Validate::isLoadedObject($customer) ? $customer->firstname : '',
            'texts' => array(
                'title' => $this->l('Personaliza tu tarjeta regalo'),
                'howMuch' => $this->l('¿Cuánto quieres regalar?'),
                'between' => sprintf($this->l('Entre %s y %s'), JosratrGiftCard::price($free ? $free['min'] : 0), JosratrGiftCard::price($free ? $free['max'] : 0)),
                'amountPh' => $this->l('Escribe el importe'),
                'how' => $this->l('¿Cómo la entregamos?'),
                'byEmail' => $this->l('Se la enviamos nosotros'),
                'byEmailSub' => $this->l('Le llega por email a quien la recibe, el día que elijas'),
                'toMe' => $this->l('Me la enviáis a mí'),
                'toMeSub' => $this->l('Te llega en PDF para imprimirla o reenviarla tú'),
                'forWho' => $this->l('¿Para quién es?'),
                'name' => $this->l('Su nombre'),
                'nameOptional' => $this->l('Su nombre (opcional, sale en la tarjeta)'),
                'email' => $this->l('Su email'),
                'when' => $this->l('¿Cuándo se la enviamos?'),
                'whenNow' => $this->l('Al confirmar el pago'),
                'whenDate' => $this->l('Un día concreto'),
                'message' => $this->l('Tu mensaje'),
                'from' => $this->l('De parte de'),
                'text' => sprintf($this->l('Mensaje (opcional, hasta %d caracteres)'), $msgMax),
                'textPh' => $this->l('¡Feliz cumpleaños! Disfrútalo.'),
                'design' => $this->l('Elige el diseño'),
                'less' => $this->l('Una menos'),
                'more' => $this->l('Una más'),
                'add' => $this->l('Añadir al carrito'),
                'addN' => $this->l('Añadir %d tarjetas al carrito'),
                'adding' => $this->l('Añadiendo…'),
                'added' => $this->l('Tarjeta añadida al carrito.'),
                'note' => sprintf($this->l('Caduca a los %d meses. Se puede gastar en varias compras hasta agotar el saldo.'), (int) Configuration::get('JOSRATR_EXPIRY_MONTHS')),
                'sumEmail' => $this->l('Se envía por email a %s'),
                'sumOn' => $this->l('el %s.'),
                'sumNow' => $this->l('al confirmar el pago.'),
                'sumMe' => $this->l('Te la enviamos a ti en PDF al confirmar el pago.'),
                'sumCard' => $this->l('Tarjeta regalo de %s'),
                'sumFor' => $this->l('para %s'),
                'sumFrom' => $this->l('De parte de %s'),
                'errAmount' => sprintf($this->l('Elige un importe entre %s y %s.'), JosratrGiftCard::price($free ? $free['min'] : 0), JosratrGiftCard::price($free ? $free['max'] : 0)),
                'errName' => $this->l('Escribe el nombre de la persona que recibe la tarjeta.'),
                'errEmail' => $this->l('Escribe un email válido para enviarle la tarjeta.'),
                'errDate' => $this->l('Elige el día en que se envía la tarjeta.'),
                'errGeneric' => $this->l('No se ha podido añadir la tarjeta al carrito. Recarga la página y vuelve a intentarlo.'),
            ),
        );
    }

    /** Texto de la personalización en el carrito, pedido y emails de PrestaShop */
    public function hookDisplayCustomization($params)
    {
        if (empty($params['customization']['value'])) {
            return '';
        }

        return htmlspecialchars((string) $params['customization']['value'], ENT_QUOTES, 'UTF-8');
    }

    public function hookDisplayCustomerAccount($params)
    {
        $this->context->smarty->assign(array(
            'josratr_cards_url' => $this->context->link->getModuleLink($this->name, 'mistarjetas', array(), true),
        ));

        return $this->display(__FILE__, 'views/templates/hook/account.tpl');
    }

    /* ------------------------------------------------------------------ */
    /* Pedidos y vales                                                      */
    /* ------------------------------------------------------------------ */

    public function hookActionOrderStatusPostUpdate($params)
    {
        if (empty($params['id_order']) || empty($params['newOrderStatus'])) {
            return;
        }
        $idState = (int) $params['newOrderStatus']->id;
        try {
            $order = new Order((int) $params['id_order']);
            if (!Validate::isLoadedObject($order)) {
                return;
            }
            if (in_array($idState, $this->getStateList('JOSRATR_PAID_STATES'), true)) {
                JosratrGiftCard::processPaidOrder($order);
            } elseif (in_array($idState, $this->getStateList('JOSRATR_CANCEL_STATES'), true)) {
                JosratrGiftCard::processCancelledOrder($order);
            }
        } catch (Exception $e) {
            PrestaShopLogger::addLog('josratarjetaregalo: pedido ' . (int) $params['id_order'] . ': ' . $e->getMessage(), 3, null, 'Order', (int) $params['id_order'], true);
        }
    }

    public function hookActionValidateOrder($params)
    {
        if (!empty($params['order']) && Validate::isLoadedObject($params['order'])) {
            JosratrGiftCard::registerUsage($params['order']);
        }
    }

    public function hookActionObjectCartRuleAddAfter($params)
    {
        if (!empty($params['object']) && $params['object'] instanceof CartRule) {
            JosratrGiftCard::onCartRuleAdded($params['object']);
        }
    }

    public function hookDisplayAdminOrderSide($params)
    {
        return $this->renderAdminOrder(isset($params['id_order']) ? (int) $params['id_order'] : 0);
    }

    public function hookDisplayAdminOrder($params)
    {
        // En 1.7.7+ la página de pedido es la nueva y el bloque sale por displayAdminOrderSide
        if (version_compare(_PS_VERSION_, '1.7.7.0', '>=')) {
            return '';
        }

        return $this->renderAdminOrder(isset($params['id_order']) ? (int) $params['id_order'] : 0);
    }

    protected function renderAdminOrder($idOrder)
    {
        if (!$idOrder) {
            return '';
        }
        $bought = Db::getInstance()->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'josratr_card` WHERE `id_order` = ' . (int) $idOrder . ' ORDER BY `id_card`') ?: array();
        $used = Db::getInstance()->executeS(
            'SELECT u.`amount`, c.* FROM `' . _DB_PREFIX_ . 'josratr_usage` u
            INNER JOIN `' . _DB_PREFIX_ . 'josratr_card` c ON c.`id_card` = u.`id_card`
            WHERE u.`id_order` = ' . (int) $idOrder
        ) ?: array();
        if (!$bought && !$used) {
            return '';
        }
        $rows = array();
        foreach ($bought as $card) {
            $rows[] = $this->presentCard($card);
        }
        $usedRows = array();
        foreach ($used as $use) {
            $row = $this->presentCard($use);
            $row['used_amount'] = JosratrGiftCard::price((float) $use['amount'], (int) $use['id_currency']);
            $usedRows[] = $row;
        }
        $this->context->smarty->assign(array(
            'josratr_bought' => $rows,
            'josratr_used' => $usedRows,
            'josratr_ps177' => version_compare(_PS_VERSION_, '1.7.7.0', '>='),
        ));

        return $this->display(__FILE__, 'views/templates/admin/order.tpl');
    }

    public function presentCard(array $card)
    {
        $balance = JosratrGiftCard::balance($card);

        return array_merge($card, array(
            'amount_txt' => JosratrGiftCard::price((float) $card['amount'], (int) $card['id_currency']),
            'balance_txt' => JosratrGiftCard::price($balance['balance'], (int) $card['id_currency']),
            'balance' => $balance['balance'],
            'state' => $balance['state'],
            'state_txt' => JosratrGiftCard::stateLabel($balance['state']),
            'status_txt' => JosratrGiftCard::statusLabel($card['status']),
            'current_code' => $balance['code'],
            'expire_txt' => JosratrGiftCard::formatDate($balance['date_to'] ?: $card['date_expire']),
            'send_date_txt' => JosratrGiftCard::formatDate($card['send_date']),
            'sent_at_txt' => $card['sent_at'] ? date('d/m/Y H:i', strtotime($card['sent_at'])) : '',
            'date_add_txt' => date('d/m/Y H:i', strtotime($card['date_add'])),
            // Solo en el back-office: fuera de él no hay empleado para el token
            'admin_url' => defined('_PS_ADMIN_DIR_') && isset($this->context->employee->id) ? $this->getConfigUrl(array('jtab' => 'card', 'id_card' => (int) $card['id_card'])) : '',
        ));
    }

    /* ------------------------------------------------------------------ */
    /* Envíos programados                                                  */
    /* ------------------------------------------------------------------ */

    public function maybeProcessQueue()
    {
        $last = (int) Configuration::getGlobalValue('JOSRATR_QUEUE_TS');
        if ($last > time() - 900) {
            return;
        }
        Configuration::updateGlobalValue('JOSRATR_QUEUE_TS', time());
        try {
            // PrestaShop rehace la caché de descuentos de grupo al tocar las reducciones por categoría
            if (!Configuration::get('JOSRATR_ALLOW_DISCOUNTS')) {
                $this->applyDiscountPolicy();
            }
            JosratrGiftCard::processQueue(10);
        } catch (Exception $e) {
            PrestaShopLogger::addLog('josratarjetaregalo: envío programado: ' . $e->getMessage(), 2);
        }
    }

    public function getCronUrl()
    {
        return $this->context->link->getModuleLink($this->name, 'cron', array('token' => Configuration::getGlobalValue('JOSRATR_CRON_TOKEN')), true);
    }

    /* ------------------------------------------------------------------ */
    /* Back-office                                                          */
    /* ------------------------------------------------------------------ */

    /** Actualizador: aviso periódico y envíos programados de respaldo */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
        $this->maybeProcessQueue();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    public function getConfigUrl(array $extra = array())
    {
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) . '/' : '';
        $url = Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . $adminDir
            . 'index.php?controller=AdminModules&configure=' . $this->name
            . '&token=' . Tools::getAdminTokenLite('AdminModules');
        foreach ($extra as $key => $value) {
            $url .= '&' . $key . '=' . urlencode((string) $value);
        }

        return $url;
    }

    public function getContent()
    {
        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        $setup = $this->ensureSetup();
        if ($setup !== true) {
            $output .= $this->displayError($setup);
        }

        require_once dirname(__FILE__) . '/classes/JosratrAdmin.php';
        $admin = new JosratrAdmin($this);
        $output .= $admin->processRequest();
        $content = $admin->render();

        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $content
            : $output . $content . $panel;
    }
}
