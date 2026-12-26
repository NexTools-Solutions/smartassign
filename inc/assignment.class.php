<?php

/**
 * Linha de categoria do plugin (glpi_plugin_smartassign_assignments), exibida na grade nativa do GLPI
 * (Search::show) da aba Categorias: paginacao, busca, colunas e acoes em massa Ativar/Desativar.
 *
 * Sem redeclarar $rightname (o GLPI 12 tipou a propriedade e o 10/11 nao): os direitos vem dos can*().
 */
class PluginSmartassignAssignment extends CommonDBTM
{
    public static function getTable($classname = null)
    {
        return 'glpi_plugin_smartassign_assignments';
    }

    public static function getTypeName($nb = 0)
    {
        return __('Categories', 'smartassign');
    }

    public static function canView(): bool
    {
        return Session::haveRight('config', READ);
    }

    public static function canUpdate(): bool
    {
        return Session::haveRight('config', UPDATE);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(): bool
    {
        return false;
    }

    public static function canPurge(): bool
    {
        return false;
    }

    /** A grade volta para a pagina do plugin, que reabre a aba Categorias. */
    public static function getSearchURL($full = true)
    {
        return PluginSmartassignMenu::getConfigUrl();
    }

    public static function getFormURL($full = true)
    {
        return PluginSmartassignMenu::getConfigUrl();
    }

    public function rawSearchOptions()
    {
        $tab = [];
        $tab[] = ['id' => 'common', 'name' => self::getTypeName(2)];
        $tab[] = [
            'id'            => '1',
            'table'         => 'glpi_itilcategories',
            'field'         => 'completename',
            'linkfield'     => 'itilcategories_id',
            'name'          => __('ITIL Category', 'smartassign'),
            'datatype'      => 'dropdown',
            'massiveaction' => false,
        ];
        $tab[] = [
            'id'            => '2',
            'table'         => self::getTable(),
            'field'         => 'id',
            'name'          => __('ID'),
            'datatype'      => 'number',
            'massiveaction' => false,
        ];
        $tab[] = [
            'id'            => '3',
            'table'         => 'glpi_groups',
            'field'         => 'completename',
            'linkfield'     => 'groups_id',
            'name'          => __('Group', 'smartassign'),
            'datatype'      => 'dropdown',
            'massiveaction' => false,
            'joinparams'    => [
                'beforejoin' => [
                    'table'      => 'glpi_itilcategories',
                    'linkfield'  => 'itilcategories_id',
                ],
            ],
        ];
        $tab[] = [
            'id'            => '4',
            'table'         => self::getTable(),
            'field'         => 'is_active',
            'name'          => __('Active', 'smartassign'),
            'datatype'      => 'bool',
            'massiveaction' => false,
        ];
        return $tab;
    }

    /** So as acoes do plugin (sem chamar o pai): Atualizar/Excluir genericos nao fazem sentido aqui. */
    public function getSpecificMassiveActions($checkitem = null)
    {
        $actions = [];
        if (static::canUpdate()) {
            $sep = MassiveAction::CLASS_ACTION_SEPARATOR;
            $actions[self::class . $sep . 'activate']   = __('Activate', 'smartassign');
            $actions[self::class . $sep . 'deactivate'] = __('Deactivate', 'smartassign');
        }
        return $actions;
    }

    /** Tira a acao generica "Atualizar" (nenhum campo e editavel por ela) e as de exclusao. */
    public function getForbiddenStandardMassiveAction()
    {
        $forbidden = parent::getForbiddenStandardMassiveAction();
        return array_merge($forbidden, ['update', 'delete', 'purge', 'restore', 'clone']);
    }

    public static function showMassiveActionsSubForm(MassiveAction $ma)
    {
        echo Html::submit(_x('button', 'Post'), ['name' => 'massiveaction', 'class' => 'btn btn-primary']);
        return true;
    }

    public static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids)
    {
        // O core so filtra a acao ao montar o menu; o POST do processamento chega aqui sem nova checagem.
        if (!($item instanceof self) || !in_array($ma->getAction(), ['activate', 'deactivate'], true)) {
            $ma->itemDone($item->getType(), $ids, MassiveAction::ACTION_KO);
            return;
        }
        if (!self::canUpdate()) {
            $ma->itemDone($item->getType(), $ids, MassiveAction::ACTION_NORIGHT);
            $ma->addMessage($item->getErrorMessage(ERROR_RIGHT));
            return;
        }
        $value = $ma->getAction() === 'activate' ? 1 : 0;
        $store = new PluginSmartassignAssignmentStore();
        foreach ($ids as $id) {
            if ($item->getFromDB($id)) {
                $store->updateIsActive((int) $item->fields['itilcategories_id'], $value);
                $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
            } else {
                $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
            }
        }
    }

    /**
     * Colunas padrao da grade: Categoria, Grupo e Ativo. No GLPI 11/12 a primeira coluna fixa e o ID
     * (o item nao tem campo nome); no 10 e a opcao 1. Acrescenta so o que falta (serve para upgrade).
     */
    public static function installDisplayPreferences()
    {
        global $DB;

        $existing = [];
        foreach (
            $DB->request([
                'SELECT' => ['num'],
                'FROM'   => 'glpi_displaypreferences',
                'WHERE'  => ['itemtype' => self::class, 'users_id' => 0],
            ]) as $row
        ) {
            $existing[(int) $row['num']] = true;
        }
        $rank = count($existing);
        foreach ([1, 3, 4] as $num) {
            if (!isset($existing[$num])) {
                $DB->insert('glpi_displaypreferences', [
                    'itemtype' => self::class,
                    'num'      => $num,
                    'rank'     => ++$rank,
                    'users_id' => 0,
                ]);
            }
        }
    }

    public static function uninstallDisplayPreferences()
    {
        global $DB;
        $DB->delete('glpi_displaypreferences', ['itemtype' => self::class]);
        $DB->delete('glpi_savedsearches', ['itemtype' => self::class]);
    }
}
