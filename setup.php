<?php

define('PLUGIN_SMARTASSIGN_VERSION', '2.4.0');
define('PLUGIN_SMARTASSIGN_MIN_GLPI', '10.0.0');
define('PLUGIN_SMARTASSIGN_MAX_GLPI', '12.0.99');

if (!defined('PLUGIN_SMARTASSIGN_DIR')) {
    define('PLUGIN_SMARTASSIGN_DIR', __DIR__);
}

require_once PLUGIN_SMARTASSIGN_DIR . '/inc/logger.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/config.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/RRAssignmentsEntity.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/IHookItemHandler.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/TicketHookHandler.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/ITILCategoryHookHandler.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/config.form.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/offer.class.php';
require_once PLUGIN_SMARTASSIGN_DIR . '/inc/assignment.class.php';

/**
 * Inicializa os hooks do plugin
 */
function plugin_init_smartassign()
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['smartassign'] = true;

    $plugin = new Plugin();
    if (!$plugin->isActivated('smartassign')) {
        return;
    }

    $PLUGIN_HOOKS['menu_toadd']['smartassign'] = ['plugins' => 'PluginSmartassignMenu'];
    $PLUGIN_HOOKS['config_page']['smartassign'] = 'front/config.form.php';

    PluginSmartassignMenu::init();
}

/**
 * Nome e versao do plugin
 */
function plugin_version_smartassign()
{
    return [
        'name'         => 'Smart Assign',
        'version'      => PLUGIN_SMARTASSIGN_VERSION,
        'author'       => '<a href="https://nextoolsolutions.ai">NexTool Solutions</a>',
        'license'      => 'GPLv3',
        'homepage'     => 'https://github.com/NexTools-Solutions/smartassign',
        'csp_compliant' => true, // GLPI 11.0.15+ e 12.0.4+
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_SMARTASSIGN_MIN_GLPI,
                'max' => PLUGIN_SMARTASSIGN_MAX_GLPI,
            ],
            'php' => [
                'min' => '7.4',
            ],
        ],
    ];
}

/**
 * Pre-requisitos (o GLPI ja valida 'requirements'; mantido para GLPI < 10.0.x antigos)
 */
function plugin_smartassign_check_prerequisites()
{
    if (
        version_compare(GLPI_VERSION, PLUGIN_SMARTASSIGN_MIN_GLPI, '<')
        || version_compare(GLPI_VERSION, PLUGIN_SMARTASSIGN_MAX_GLPI, '>')
    ) {
        echo sprintf(
            'This plugin requires GLPI >= %s and <= %s',
            PLUGIN_SMARTASSIGN_MIN_GLPI,
            PLUGIN_SMARTASSIGN_MAX_GLPI
        );
        return false;
    }
    return true;
}

/**
 * Verifica a configuracao do plugin
 */
function plugin_smartassign_check_config($verbose = false)
{
    return true;
}
