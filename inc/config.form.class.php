<?php

class PluginSmartassignConfigForm
{
    private $rrAssignmentsEntity;

    public function __construct()
    {
        $this->rrAssignmentsEntity = new PluginSmartassignAssignmentStore();
    }

    protected static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function renderTitle()
    {
        echo "<div class='center'><h1>Smart Assign</h1></div>";
    }

    public function showFormSmartAssign()
    {
        if (Session::getCurrentInterface() !== 'central') {
            echo "<div class='center'><br>" . self::e(__('Access denied', 'smartassign')) . '</div>';
            return;
        }
        if (PluginSmartassignMenu::isNextoolModuleActive()) {
            echo "<div class='alert alert-info'>" . self::e(__('The NexTool Smart Assign module is active and handles ticket assignment. This plugin is paused to avoid assigning the same ticket twice.', 'smartassign')) . '</div>';
        }
        echo PluginSmartassignOffer::render();
        $this->displayContent();
    }

    protected static function radio($name, $value, $checked, $label)
    {
        return "<label class='me-3'><input type='radio' name='" . self::e($name) . "' value='" . (int) $value . "'"
            . ($checked ? " checked='checked'" : '') . '> ' . self::e($label) . '</label>';
    }

    public function displayContent()
    {
        $group = (int) $this->rrAssignmentsEntity->getOptionAutoAssignGroup();
        $type  = (int) $this->rrAssignmentsEntity->getOptionAutoAssignType();
        $mode  = (int) $this->rrAssignmentsEntity->getOptionAutoAssignMode();
        $settings = $this->rrAssignmentsEntity->getAll();

        echo "<div class='center'>";
        echo "<form name='settingsForm' action='" . self::e(PluginSmartassignMenu::getConfigUrl()) . "' method='post'>";
        echo "<table class='tab_cadre_fixe'>";

        echo "<tr><th colspan='4'>" . self::e(__('Smart ticket distribution based on ITIL Category group', 'smartassign')) . '</th></tr>';

        echo "<tr class='tab_bg_1'><td colspan='4'>";
        echo self::e(__('Assign the ITIL Category group?', 'smartassign')) . '&nbsp;&nbsp;';
        echo self::radio('auto_assign_group', 1, $group === 1, __('Yes', 'smartassign'));
        echo self::radio('auto_assign_group', 0, $group !== 1, __('No', 'smartassign'));
        echo '</td></tr>';

        echo "<tr class='tab_bg_1'><td colspan='4'>";
        echo self::e(__('Assign technician by ITIL Category or group?', 'smartassign')) . '&nbsp;&nbsp;';
        echo self::radio('auto_assign_type', 1, $type === 1, __('Category', 'smartassign'));
        echo self::radio('auto_assign_type', 0, $type !== 1, __('Group', 'smartassign'));
        echo "<br><span class='text-muted'>" . self::e(__('For category, the distribution is done equally within each category based on the group. For group, the distribution is done equally among categories with the same group.', 'smartassign')) . '</span>';
        echo '</td></tr>';

        echo "<tr class='tab_bg_1'><td colspan='4'>";
        echo self::e(__('Assign technician by rotation or balancing?', 'smartassign')) . '&nbsp;&nbsp;';
        echo self::radio('auto_assign_mode', 1, $mode === 1, __('Rotation', 'smartassign'));
        echo self::radio('auto_assign_mode', 0, $mode !== 1, __('Balancing', 'smartassign'));
        echo "<br><span class='text-muted'>" . self::e(__('For rotation, distribution is equal. For balancing, distribution is based on the technician with fewer open tickets in the queue.', 'smartassign')) . '</span>';
        echo '</td></tr>';

        echo '<tr><th>' . self::e(__('ITIL Category', 'smartassign')) . '</th><th>' . self::e(__('Group', 'smartassign')) . '</th><th>'
            . self::e(__('Number of members', 'smartassign')) . '</th><th>'
            . "<button type='button' class='btn btn-sm btn-outline-secondary' id='smartassignToggleAll'>" . self::e(__('Select/Unselect All', 'smartassign')) . '</button>'
            . '</th></tr>';

        foreach ($settings as $row) {
            $id = (int) $row['id'];
            $groupName = $row['group_name'] !== null
                ? self::e($row['group_name'])
                : '<em>' . self::e(__('No group assigned', 'smartassign')) . '</em>';
            $members = $row['num_group_members'] !== null ? (int) $row['num_group_members'] : '<em>N/A</em>';
            $active = (int) $row['is_active'] === 1;

            echo "<tr class='tab_bg_1'>";
            echo '<td>' . self::e($row['category_name']) . ' (' . (int) $row['itilcategories_id'] . ')</td>';
            echo "<td>{$groupName}</td>";
            echo "<td>{$members}</td>";
            echo '<td>';
            echo self::radio("is_active_{$id}", 1, $active, __('Active', 'smartassign'));
            echo self::radio("is_active_{$id}", 0, !$active, __('Inactive', 'smartassign'));
            echo '</td></tr>';
        }

        echo "<tr><td colspan='4' class='text-end'>";
        echo "<button type='submit' name='save' value='1' class='btn btn-primary'>" . self::e(__('Save', 'smartassign')) . '</button>';
        echo '</td></tr>';
        echo '</table>';
        Html::closeForm();
        echo '</div>';

        // Alterna todas as categorias: se todas estao ativas, desativa todas; senao, ativa todas
        echo "<script>
            document.getElementById('smartassignToggleAll').addEventListener('click', function () {
                var on = document.querySelectorAll(\"input[type='radio'][name^='is_active_'][value='1']\");
                var allActive = Array.prototype.every.call(on, function (r) { return r.checked; });
                var target = allActive ? '0' : '1';
                document.querySelectorAll(\"input[type='radio'][name^='is_active_'][value='\" + target + \"']\")
                    .forEach(function (r) { r.checked = true; });
            });
        </script>";
    }

    public function saveSettings(array $input)
    {
        if (isset($input['auto_assign_group'])) {
            $this->rrAssignmentsEntity->updateAutoAssignGroup((int) $input['auto_assign_group']);
        }
        if (isset($input['auto_assign_type'])) {
            $this->rrAssignmentsEntity->updateAutoAssignType((int) $input['auto_assign_type']);
        }
        if (isset($input['auto_assign_mode'])) {
            $this->rrAssignmentsEntity->updateAutoAssignMode((int) $input['auto_assign_mode']);
        }

        foreach ($this->rrAssignmentsEntity->getAll() as $row) {
            $key = 'is_active_' . (int) $row['id'];
            if (isset($input[$key])) {
                $this->rrAssignmentsEntity->updateIsActive((int) $row['itilcategories_id'], (int) $input[$key]);
            }
        }
    }
}
