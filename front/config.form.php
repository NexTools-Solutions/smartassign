<?php

// GLPI 10 executa o script direto; GLPI 11/12 ja carregaram o nucleo (e marcam includes.php como obsoleto)
if (!defined('GLPI_VERSION')) {
    include('../../../inc/includes.php');
}

Session::checkRight('config', UPDATE);

$form = new PluginSmartassignConfigForm();

if (isset($_POST['save'])) {
    $form->saveSettings($_POST);
    Session::addMessageAfterRedirect(__('Configuration saved', 'smartassign'));
    Html::back();
}

Html::header(__('Smart Assign', 'smartassign'), '', 'plugins', 'PluginSmartassignMenu');
$form->renderTitle();
$form->showFormSmartAssign();
Html::footer();
