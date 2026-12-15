<?php

/**
 * Conteudo da pagina do plugin: cabecalho (aviso + banner) e as abas Configuracoes, Categorias e Sobre.
 */
class PluginSmartassignConfigForm
{
    /** Chaves de busca do GLPI que a pagina repassa para a grade da aba Categorias. */
    public const SEARCH_KEYS = ['criteria', 'metacriteria', 'sort', 'order', 'start', 'reset', 'is_deleted', 'as_map', 'browse', 'savedsearches_id'];

    private $rrAssignmentsEntity;

    public function __construct()
    {
        $this->rrAssignmentsEntity = new PluginSmartassignAssignmentStore();
    }

    protected static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /** Aviso de pausa (modulo do NexTool ativo) e banner de servicos, acima das abas. */
    public function showPageHeader()
    {
        if (PluginSmartassignMenu::isNextoolModuleActive()) {
            echo "<div class='alert alert-info'>" . self::e(__('The NexTool Smart Assign module is active and handles ticket assignment. This plugin is paused to avoid assigning the same ticket twice.', 'smartassign')) . '</div>';
        }
        echo PluginSmartassignOffer::render();
    }

    protected static function radio($name, $value, $checked, $label)
    {
        return "<label class='me-3'><input type='radio' name='" . self::e($name) . "' value='" . (int) $value . "'"
            . ($checked ? " checked='checked'" : '') . '> ' . self::e($label) . '</label>';
    }

    // ------------------------------------------------------------------ aba Configuracoes

    public function showSettingsTab()
    {
        $group = (int) $this->rrAssignmentsEntity->getOptionAutoAssignGroup();
        $type  = (int) $this->rrAssignmentsEntity->getOptionAutoAssignType();
        $mode  = (int) $this->rrAssignmentsEntity->getOptionAutoAssignMode();
        $canEdit = PluginSmartassignAssignment::canUpdate();

        echo "<form name='settingsForm' action='" . self::e(PluginSmartassignMenu::getConfigUrl()) . "' method='post'>";
        echo "<table class='tab_cadre_fixe'>";
        echo "<tr><th colspan='2'>" . self::e(__('Smart ticket distribution based on ITIL Category group', 'smartassign')) . '</th></tr>';

        echo "<tr class='tab_bg_1'><td>" . self::e(__('Assign the ITIL Category group?', 'smartassign')) . '</td><td>';
        echo self::radio('auto_assign_group', 1, $group === 1, __('Yes', 'smartassign'));
        echo self::radio('auto_assign_group', 0, $group !== 1, __('No', 'smartassign'));
        echo '</td></tr>';

        echo "<tr class='tab_bg_1'><td>" . self::e(__('Assign technician by ITIL Category or group?', 'smartassign')) . '</td><td>';
        echo self::radio('auto_assign_type', 1, $type === 1, __('Category', 'smartassign'));
        echo self::radio('auto_assign_type', 0, $type !== 1, __('Group', 'smartassign'));
        echo "<div class='text-muted small'>" . self::e(__('For category, the distribution is done equally within each category based on the group. For group, the distribution is done equally among categories with the same group.', 'smartassign')) . '</div>';
        echo '</td></tr>';

        echo "<tr class='tab_bg_1'><td>" . self::e(__('Assign technician by rotation or balancing?', 'smartassign')) . '</td><td>';
        echo self::radio('auto_assign_mode', 1, $mode === 1, __('Rotation', 'smartassign'));
        echo self::radio('auto_assign_mode', 0, $mode !== 1, __('Balancing', 'smartassign'));
        echo "<div class='text-muted small'>" . self::e(__('For rotation, distribution is equal. For balancing, distribution is based on the technician with fewer open tickets in the queue.', 'smartassign')) . '</div>';
        echo '</td></tr>';

        if ($canEdit) {
            echo "<tr><td colspan='2' class='text-end'>";
            echo "<button type='submit' name='save' value='1' class='btn btn-primary'>" . self::e(__('Save', 'smartassign')) . '</button>';
            echo '</td></tr>';
        }
        echo '</table>';
        Html::closeForm();
    }

    public function saveSettings(array $input)
    {
        foreach (['auto_assign_group' => 'updateAutoAssignGroup', 'auto_assign_type' => 'updateAutoAssignType', 'auto_assign_mode' => 'updateAutoAssignMode'] as $key => $method) {
            if (isset($input[$key]) && in_array((string) $input[$key], ['0', '1'], true)) {
                $this->rrAssignmentsEntity->$method((int) $input[$key]);
            }
        }
    }

    // ------------------------------------------------------------------ aba Categorias

    /**
     * Grade nativa do GLPI. A aba chega por AJAX sem os parametros da busca: a pagina os guarda na
     * sessao (rememberSearch) e aqui eles voltam para o $_GET que o Search le.
     */
    public function showCategoriesTab()
    {
        echo "<div class='alert alert-info mb-3'>" . self::e(__('Only categories with a responsible group can receive automatic assignment. Select categories and use the Actions button to activate or deactivate them.', 'smartassign')) . '</div>';

        $backup = $_GET;
        $_GET = $_SESSION['plugin_smartassign_search'] ?? [];
        Search::show(PluginSmartassignAssignment::class);
        $_GET = $backup;
    }

    public static function rememberSearch(array $get)
    {
        $search = array_intersect_key($get, array_flip(self::SEARCH_KEYS));
        if ($search === []) {
            return false;
        }
        $_SESSION['plugin_smartassign_search'] = isset($search['reset']) ? [] : $search;
        return true;
    }

    // ------------------------------------------------------------------ aba Sobre

    public function showAboutTab()
    {
        $repo = 'https://github.com/NexTools-Solutions/smartassign';
        echo "<div class='card'><div class='card-body'>";
        echo "<h3 class='card-title'>Smart Assign " . self::e(PLUGIN_SMARTASSIGN_VERSION) . '</h3>';
        echo '<p>' . self::e(__('Automatically assigns new tickets to the technicians of the group responsible for the ITIL category, by rotation or by balancing the open tickets of each technician.', 'smartassign')) . '</p>';
        echo "<table class='table table-sm w-auto'>";
        $rows = [
            __('Version', 'smartassign')       => self::e(PLUGIN_SMARTASSIGN_VERSION),
            __('Compatibility', 'smartassign') => 'GLPI 10, 11 ' . self::e(__('and', 'smartassign')) . ' 12',
            __('License', 'smartassign')       => 'GPLv3',
            __('Maintained by', 'smartassign') => "<a href='https://nextoolsolutions.com' target='_blank' rel='noopener'>NexTool Solutions</a>",
            __('Source code', 'smartassign')   => "<a href='" . self::e($repo) . "' target='_blank' rel='noopener'>" . self::e($repo) . '</a>',
            __('Report an issue', 'smartassign') => "<a href='" . self::e($repo . '/issues') . "' target='_blank' rel='noopener'>" . self::e($repo . '/issues') . '</a>',
        ];
        foreach ($rows as $label => $value) {
            echo '<tr><th>' . self::e($label) . "</th><td>{$value}</td></tr>";
        }
        echo '</table>';
        echo "<p class='text-muted mb-0'>" . self::e(__('Based on the RoundRobin plugin by initiativa.', 'smartassign'))
            . " <a href='https://github.com/initiativa/roundrobin' target='_blank' rel='noopener'>github.com/initiativa/roundrobin</a></p>";
        echo '</div></div>';
    }
}
