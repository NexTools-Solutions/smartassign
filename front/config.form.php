<?php

// GLPI 10 executa o script direto; GLPI 11/12 ja carregaram o nucleo (e marcam includes.php como obsoleto)
if (!defined('GLPI_VERSION')) {
    include('../../../inc/includes.php');
}

Session::checkRight('config', READ);

if (isset($_POST['save'])) {
    Session::checkRight('config', UPDATE);
    (new PluginSmartassignConfigForm())->saveSettings($_POST);
    Session::addMessageAfterRedirect(__('Configuration saved', 'smartassign'));
    Html::back();
}

// Busca, paginacao e ordenacao da grade voltam para esta pagina: guarda e reabre a aba Categorias.
if (PluginSmartassignConfigForm::rememberSearch($_GET)) {
    Session::setActiveTab(PluginSmartassignMenu::class, PluginSmartassignMenu::tabKey(PluginSmartassignMenu::TAB_CATEGORIES));
} elseif (isset($_GET['forcetab'])) {
    $tab = (string) $_GET['forcetab'];
    foreach ([PluginSmartassignMenu::TAB_CONFIG, PluginSmartassignMenu::TAB_CATEGORIES, PluginSmartassignMenu::TAB_ABOUT] as $num) {
        if ($tab === PluginSmartassignMenu::tabKey($num)) {
            Session::setActiveTab(PluginSmartassignMenu::class, $tab);
        }
    }
}

Html::header(__('Smart Assign', 'smartassign'), '', 'plugins', 'PluginSmartassignMenu');
(new PluginSmartassignConfigForm())->showPageHeader();
(new PluginSmartassignMenu())->display();
Html::footer();
