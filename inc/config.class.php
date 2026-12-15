<?php

// Antigo PluginSmartAssignConfig ou PluginRoundRobinConfig
class PluginSmartassignMenu extends CommonGLPI
{
    // Sem redeclarar $rightname: o GLPI 12 tipou a propriedade (string) e o GLPI 10 nao
    public static function canView(): bool
    {
        return Session::haveRight('config', READ);
    }

    public static $PLUGIN_SMARTASSIGN_CODE = 'smartassign';

    public static function init()
    {
        global $PLUGIN_HOOKS;

        $code = self::$PLUGIN_SMARTASSIGN_CODE;

        $PLUGIN_HOOKS['item_add'][$code] = [
            'Ticket'       => 'plugin_smartassign_hook_item_add_handler',
            'ITILCategory' => 'plugin_smartassign_hook_item_add_handler',
        ];
        $PLUGIN_HOOKS['item_delete'][$code] = [
            'ITILCategory' => 'plugin_smartassign_hook_item_delete_handler',
        ];
        $PLUGIN_HOOKS['item_purge'][$code] = [
            'ITILCategory' => 'plugin_smartassign_hook_item_purge_handler',
        ];
    }

    /**
     * O modulo Smart Assign do NexTool substitui este plugin. Com ele ativo o plugin nao atribui,
     * para o mesmo chamado nao ser atribuido duas vezes.
     */
    public static function isNextoolModuleActive()
    {
        global $DB;
        static $active = null;

        if ($active !== null) {
            return $active;
        }
        $active = false;
        $plugin = new Plugin();
        if ($plugin->isActivated('nextool') && $DB->tableExists('glpi_plugin_nextool_main_modules')) {
            $row = $DB->request([
                'SELECT' => ['is_enabled'],
                'FROM'   => 'glpi_plugin_nextool_main_modules',
                'WHERE'  => ['module_key' => 'smartassign'],
            ])->current();
            $active = $row !== null && (int) $row['is_enabled'] === 1;
        }
        return $active;
    }

    public static function getTypeName($nb = 0)
    {
        return __('Smart Assign', 'smartassign');
    }

    public static function getRrAssignmentTable()
    {
        return 'glpi_plugin_' . self::$PLUGIN_SMARTASSIGN_CODE . '_assignments';
    }

    public static function getRrOptionsTable()
    {
        return 'glpi_plugin_' . self::$PLUGIN_SMARTASSIGN_CODE . '_options';
    }

    /**
     * URL da pagina de configuracao (GLPI 10 com marketplace usa /marketplace, 11/12 roteiam /plugins)
     */
    public static function getConfigUrl()
    {
        global $CFG_GLPI;

        if (method_exists('Plugin', 'getWebDir') && version_compare(GLPI_VERSION, '11.0.0', '<')) {
            return Plugin::getWebDir('smartassign') . '/front/config.form.php';
        }
        return $CFG_GLPI['root_doc'] . '/plugins/smartassign/front/config.form.php';
    }

    public static function getMenuName()
    {
        return __('Smart Assign', 'smartassign');
    }

    public static function getMenuContent()
    {
        if (!static::canView()) {
            return false;
        }
        return [
            'title' => __('Smart Assign', 'smartassign'),
            'page'  => self::getConfigUrl(),
            'icon'  => 'fas fa-user-check',
        ];
    }

    public static function getIcon()
    {
        return 'fas fa-user-check';
    }

    // ------------------------------------------------------------------ abas da pagina do plugin

    /** Abas na vertical, como nas telas do NexTool (atribuido aqui: no GLPI 12 a propriedade e tipada). */
    public function __construct()
    {
        parent::__construct();
        $this->taborientation = 'vertical';
    }

    public const TAB_CONFIG = 1;
    public const TAB_CATEGORIES = 2;
    public const TAB_ABOUT = 3;

    public static function getFormURL($full = true)
    {
        return self::getConfigUrl();
    }

    public static function getSearchURL($full = true)
    {
        return self::getConfigUrl();
    }

    public static function tabKey($num)
    {
        return self::class . '$' . (int) $num;
    }

    public function defineTabs($options = [])
    {
        $tabs = [];
        $this->addStandardTab(self::class, $tabs, $options);
        $tabs['no_all_tab'] = true;
        return $tabs;
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if (!$item instanceof self || !static::canView()) {
            return '';
        }
        return [
            self::TAB_CONFIG     => self::createTabEntry(__('Settings', 'smartassign'), 0, self::class, 'ti ti-settings'),
            self::TAB_CATEGORIES => self::createTabEntry(__('Categories', 'smartassign'), 0, self::class, 'ti ti-category'),
            self::TAB_ABOUT      => self::createTabEntry(__('About', 'smartassign'), 0, self::class, 'ti ti-info-circle'),
        ];
    }

    /** O carregador de abas nao checa direito em CommonGLPI: a checagem fica aqui. */
    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if (!$item instanceof self || !static::canView()) {
            return false;
        }
        $form = new PluginSmartassignConfigForm();
        switch ((int) $tabnum) {
            case self::TAB_CONFIG:
                $form->showSettingsTab();
                break;
            case self::TAB_CATEGORIES:
                $form->showCategoriesTab();
                break;
            case self::TAB_ABOUT:
                $form->showAboutTab();
                break;
        }
        return true;
    }
}
