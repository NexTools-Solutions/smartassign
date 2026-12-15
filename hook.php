<?php

/**
 * Hook Item Handlers by Item Type
 */
function plugin_smartassign_getHookHandlers()
{
    return [
        'Ticket'       => new PluginSmartassignTicketHandler(),
        'ITILCategory' => new PluginSmartassignCategoryHandler(),
    ];
}

/**
 * Install hook (tambem usado pelo GLPI na atualizacao: nunca apaga dados existentes)
 *
 * @return boolean
 */
function plugin_smartassign_install()
{
    $rrAssignmentsEntity = new PluginSmartassignAssignmentStore();
    $rrAssignmentsEntity->init();
    PluginSmartassignAssignment::installDisplayPreferences();
    return true;
}

/**
 * Uninstall hook
 *
 * @return boolean
 */
function plugin_smartassign_uninstall()
{
    $rrAssignmentsEntity = new PluginSmartassignAssignmentStore();
    $rrAssignmentsEntity->cleanUp();
    PluginSmartassignAssignment::uninstallDisplayPreferences();
    return true;
}

function plugin_smartassign_dispatch($method, CommonDBTM $item)
{
    $handlers = plugin_smartassign_getHookHandlers();
    $type = $item->getType();
    if (array_key_exists($type, $handlers)) {
        PluginSmartassignLogWriter::addDebug("{$method} - {$type} #" . ($item->fields['id'] ?? '?'));
        $handlers[$type]->$method($item);
    }
    return $item;
}

function plugin_smartassign_hook_item_add_handler(CommonDBTM $item)
{
    return plugin_smartassign_dispatch('itemAdded', $item);
}

function plugin_smartassign_hook_item_delete_handler(CommonDBTM $item)
{
    return plugin_smartassign_dispatch('itemDeleted', $item);
}

function plugin_smartassign_hook_item_purge_handler(CommonDBTM $item)
{
    return plugin_smartassign_dispatch('itemPurged', $item);
}
