<?php

/**
 * Acesso as tabelas do plugin. Usa o query builder do GLPI ($DB->request/insert/update/delete),
 * compativel com GLPI 10, 11 e 12.
 */
class PluginSmartassignAssignmentStore
{
    protected $DB;
    protected $rrAssignmentTable;
    protected $rrOptionsTable;

    public function __construct()
    {
        global $DB;

        $this->DB = $DB;
        $this->rrAssignmentTable = PluginSmartassignMenu::getRrAssignmentTable();
        $this->rrOptionsTable = PluginSmartassignMenu::getRrOptionsTable();
    }

    /**
     * Instalacao e atualizacao: cria o que falta e preserva a configuracao existente.
     */
    public function init()
    {
        $this->createTables();
        $this->insertAllItilCategory();
        $this->ensureOptions();
    }

    public function cleanUp()
    {
        foreach ([$this->rrAssignmentTable, $this->rrOptionsTable] as $table) {
            if ($this->DB->tableExists($table)) {
                $this->DB->doQuery("DROP TABLE `{$table}`");
            }
        }
    }

    protected function createTables()
    {
        $charset = 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC';

        if (!$this->DB->tableExists($this->rrAssignmentTable)) {
            $this->DB->doQuery(
                "CREATE TABLE `{$this->rrAssignmentTable}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `itilcategories_id` INT UNSIGNED NOT NULL DEFAULT 0,
                    `is_active` TINYINT NOT NULL DEFAULT 0,
                    `last_assignment_index` INT DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `ix_itilcategories_uq` (`itilcategories_id`)
                ) ENGINE=InnoDB {$charset}"
            );
        }

        if (!$this->DB->tableExists($this->rrOptionsTable)) {
            $this->DB->doQuery(
                "CREATE TABLE `{$this->rrOptionsTable}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `auto_assign_group` TINYINT NOT NULL DEFAULT 1,
                    `auto_assign_type` TINYINT NOT NULL DEFAULT 1,
                    `auto_assign_mode` TINYINT NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB {$charset}"
            );
        }
    }

    protected function insertAllItilCategory()
    {
        foreach ($this->DB->request(['SELECT' => ['id'], 'FROM' => 'glpi_itilcategories']) as $row) {
            $this->insertItilCategory((int) $row['id']);
        }
    }

    public function insertItilCategory($itilCategory)
    {
        $itilCategory = (int) $itilCategory;
        $exists = $this->DB->request([
            'COUNT' => 'cpt',
            'FROM'  => $this->rrAssignmentTable,
            'WHERE' => ['itilcategories_id' => $itilCategory],
        ])->current();
        if ((int) $exists['cpt'] === 0) {
            $this->DB->insert($this->rrAssignmentTable, ['itilcategories_id' => $itilCategory]);
        }
    }

    protected function ensureOptions()
    {
        $exists = $this->DB->request(['COUNT' => 'cpt', 'FROM' => $this->rrOptionsTable])->current();
        if ((int) $exists['cpt'] === 0) {
            $this->DB->insert($this->rrOptionsTable, [
                'id'                => 1,
                'auto_assign_group' => 1,
                'auto_assign_type'  => 1,
                'auto_assign_mode'  => 1,
            ]);
        }
    }

    protected function getOption($field)
    {
        $row = $this->DB->request([
            'SELECT' => [$field],
            'FROM'   => $this->rrOptionsTable,
            'ORDER'  => 'id ASC',
            'LIMIT'  => 1,
        ])->current();
        return $row === null ? null : (int) $row[$field];
    }

    protected function updateOption($field, $value)
    {
        $first = $this->DB->request([
            'SELECT' => ['id'],
            'FROM'   => $this->rrOptionsTable,
            'ORDER'  => 'id ASC',
            'LIMIT'  => 1,
        ])->current();
        if ($first !== null) {
            $this->DB->update($this->rrOptionsTable, [$field => (int) $value], ['id' => $first['id']]);
        }
    }

    public function getOptionAutoAssignGroup()
    {
        return $this->getOption('auto_assign_group');
    }

    public function getOptionAutoAssignType()
    {
        return $this->getOption('auto_assign_type');
    }

    public function getOptionAutoAssignMode()
    {
        return $this->getOption('auto_assign_mode');
    }

    public function updateAutoAssignGroup($value)
    {
        $this->updateOption('auto_assign_group', $value);
    }

    public function updateAutoAssignType($value)
    {
        $this->updateOption('auto_assign_type', $value);
    }

    public function updateAutoAssignMode($value)
    {
        $this->updateOption('auto_assign_mode', $value);
    }

    /**
     * @return int|false grupo encarregado da categoria, false se nao houver
     */
    public function getGroupByItilCategory($itilCategory)
    {
        $row = $this->DB->request([
            'SELECT' => ['groups_id'],
            'FROM'   => 'glpi_itilcategories',
            'WHERE'  => ['id' => (int) $itilCategory],
        ])->current();
        $groupsId = $row === null ? 0 : (int) $row['groups_id'];
        return $groupsId !== 0 ? $groupsId : false;
    }

    public function deleteItilCategory($itilCategory)
    {
        $this->DB->delete($this->rrAssignmentTable, ['itilcategories_id' => (int) $itilCategory]);
    }

    // Acionado quando o Tipo for Categoria
    public function updateLastAssignmentIndexCategoria($itilcategoriesId, $index)
    {
        $this->DB->update(
            $this->rrAssignmentTable,
            ['last_assignment_index' => (int) $index],
            ['itilcategories_id' => (int) $itilcategoriesId]
        );
    }

    // Acionado quando o Tipo for Grupo: o indice e compartilhado pelas categorias ativas do mesmo grupo
    public function updateLastAssignmentIndexGrupo($itilcategoriesId, $index)
    {
        $groupId = $this->getGroupByItilCategory($itilcategoriesId);
        if ($groupId === false) {
            PluginSmartassignLogWriter::addError(__FUNCTION__ . " - Grupo não encontrado para a categoria: {$itilcategoriesId}");
            return;
        }

        $categories = [];
        foreach (
            $this->DB->request([
                'SELECT' => ['id'],
                'FROM'   => 'glpi_itilcategories',
                'WHERE'  => ['groups_id' => $groupId],
            ]) as $row
        ) {
            $categories[] = (int) $row['id'];
        }
        if (count($categories) === 0) {
            return;
        }
        $this->DB->update(
            $this->rrAssignmentTable,
            ['last_assignment_index' => (int) $index],
            ['is_active' => 1, 'itilcategories_id' => $categories]
        );
    }

    public function updateIsActive($itilcategoriesId, $isActive)
    {
        $this->DB->update(
            $this->rrAssignmentTable,
            ['is_active' => (int) $isActive],
            ['itilcategories_id' => (int) $itilcategoriesId]
        );
    }

    /**
     * @return int|null|false indice da ultima atribuicao (null = nunca atribuido), false = categoria inativa
     */
    public function getLastAssignmentIndex($itilcategoriesId)
    {
        $rows = iterator_to_array($this->DB->request([
            'SELECT' => ['last_assignment_index'],
            'FROM'   => $this->rrAssignmentTable,
            'WHERE'  => ['itilcategories_id' => (int) $itilcategoriesId, 'is_active' => 1],
        ]), false);
        if (count($rows) !== 1) {
            return false;
        }
        return $rows[0]['last_assignment_index'] === null ? null : (int) $rows[0]['last_assignment_index'];
    }

    /**
     * @return bool categoria marcada como ativa no plugin
     */
    public function isCategoryActive($itilcategoriesId)
    {
        return $this->getLastAssignmentIndex($itilcategoriesId) !== false;
    }

    // @return array de array (id, itilcategories_id, category_name, groups_id, group_name, num_group_members, is_active)
    public function getAll()
    {
        $result = [];
        $iterator = $this->DB->request([
            'SELECT'    => [
                'a.id',
                'a.itilcategories_id',
                'c.completename AS category_name',
                'c.groups_id',
                'g.completename AS group_name',
                'a.is_active',
            ],
            'FROM'      => $this->rrAssignmentTable . ' AS a',
            'INNER JOIN' => [
                'glpi_itilcategories AS c' => ['ON' => ['c' => 'id', 'a' => 'itilcategories_id']],
            ],
            'LEFT JOIN' => [
                'glpi_groups AS g' => ['ON' => ['g' => 'id', 'c' => 'groups_id']],
            ],
            'ORDER'     => 'c.completename ASC',
        ]);
        foreach ($iterator as $row) {
            $row['num_group_members'] = null;
            if (!empty($row['groups_id']) && $row['group_name'] !== null) {
                $count = $this->DB->request([
                    'COUNT' => 'cpt',
                    'FROM'  => 'glpi_groups_users',
                    'WHERE' => ['groups_id' => (int) $row['groups_id']],
                ])->current();
                $row['num_group_members'] = (int) $count['cpt'];
            }
            $result[] = $row;
        }
        return $result;
    }
}
