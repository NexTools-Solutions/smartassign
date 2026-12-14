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
}
