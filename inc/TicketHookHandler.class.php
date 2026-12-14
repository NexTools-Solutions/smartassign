<?php

class PluginSmartassignTicketHandler implements PluginSmartassignItemHandlerInterface
{
    // Constantes numericas (CommonITILActor::ASSIGN = 2, CommonITILObject::INCOMING = 1 / ASSIGNED = 2)
    private const ACTOR_ASSIGN = 2;
    private const STATUS_INCOMING = 1;
    private const STATUS_ASSIGNED = 2;
    private const STATUS_SOLVED = 5;
    private const STATUS_CLOSED = 6;

    protected $DB;
    protected $rrAssignmentsEntity;

    public function __construct()
    {
        global $DB;

        $this->DB = $DB;
        $this->rrAssignmentsEntity = new PluginSmartassignAssignmentStore();
    }

    public function itemAdded(CommonDBTM $item)
    {
        if ($item->getType() !== 'Ticket') {
            return;
        }
        $this->assignTicket($item);
    }

    protected function getTicketId(CommonDBTM $item)
    {
        return (int) $item->fields['id'];
    }

    protected function getTicketCategory(CommonDBTM $item)
    {
        return (int) ($item->fields['itilcategories_id'] ?? 0);
    }

    /**
     * Membros do grupo encarregado da categoria, em ordem estavel (ordem de entrada no grupo)
     */
    public function getGroupsUsersByCategory($categoryId)
    {
        $groupId = $this->rrAssignmentsEntity->getGroupByItilCategory($categoryId);
        if ($groupId === false) {
            return [];
        }
        return $this->getGroupMembers($groupId);
    }

    protected function getGroupMembers($groupId)
    {
        $members = [];
        $iterator = $this->DB->request([
            'SELECT'     => ['gu.id AS UserGroupId', 'gu.users_id AS UserId'],
            'FROM'       => 'glpi_groups_users AS gu',
            'INNER JOIN' => [
                'glpi_users AS u' => ['ON' => ['u' => 'id', 'gu' => 'users_id']],
            ],
            'WHERE'      => ['gu.groups_id' => (int) $groupId],
            'ORDER'      => 'gu.id ASC',
        ]);
        foreach ($iterator as $row) {
            $members[] = $row;
        }
        return $members;
    }

    protected function assignTicket(CommonDBTM $item)
    {
        $itilcategoriesId = $this->getTicketCategory($item);
        if (!$itilcategoriesId) {
            return;
        }
        if (PluginSmartassignMenu::isNextoolModuleActive()) {
            PluginSmartassignLogWriter::addInfo(__FUNCTION__ . ' - módulo Smart Assign do NexTool ativo: plugin não atribui');
            return;
        }

        // Categoria desativada (ou inexistente) no plugin: nada a fazer
        $lastAssignmentIndex = $this->rrAssignmentsEntity->getLastAssignmentIndex($itilcategoriesId);
        if ($lastAssignmentIndex === false) {
            PluginSmartassignLogWriter::addDebug(__FUNCTION__ . ' - categoria inativa ou não configurada: ' . $itilcategoriesId);
            return;
        }

        $groupId = $this->rrAssignmentsEntity->getGroupByItilCategory($itilcategoriesId);
        if ($groupId === false) {
            PluginSmartassignLogWriter::addWarning(__FUNCTION__ . ' - Grupo não encontrado para a categoria: ' . $itilcategoriesId);
            return;
        }

        $members = $this->getGroupMembers($groupId);
        if (count($members) === 0) {
            PluginSmartassignLogWriter::addWarning(__FUNCTION__ . ' - Grupo sem usuários: ' . $groupId);
            return;
        }

        $byCategory = $this->rrAssignmentsEntity->getOptionAutoAssignType() === 1;

        if ($this->rrAssignmentsEntity->getOptionAutoAssignMode() === 0) {
            // Modo balanceamento: membro do grupo com menos chamados em aberto atribuidos
            $userId = $this->getLeastLoadedMember($members, $groupId, $itilcategoriesId, $byCategory, $this->getTicketId($item));
        } else {
            // Modo rodizio
            $newAssignmentIndex = $lastAssignmentIndex === null ? 0 : $lastAssignmentIndex + 1;
            $newAssignmentIndex = $newAssignmentIndex % count($members);

            if ($byCategory) {
                $this->rrAssignmentsEntity->updateLastAssignmentIndexCategoria($itilcategoriesId, $newAssignmentIndex);
            } else {
                $this->rrAssignmentsEntity->updateLastAssignmentIndexGrupo($itilcategoriesId, $newAssignmentIndex);
            }
            $userId = (int) $members[$newAssignmentIndex]['UserId'];
        }

        $this->setAssignment($this->getTicketId($item), $userId, $groupId);
        PluginSmartassignLogWriter::addInfo(__FUNCTION__ . " - chamado #{$this->getTicketId($item)} atribuído ao usuário #{$userId}");
        return $userId;
    }

    /**
     * Conta os chamados em aberto (nao solucionados/fechados) atribuidos a cada membro, na categoria
     * (tipo Categoria) ou nas categorias do mesmo grupo (tipo Grupo). Empate: ordem de entrada no grupo.
     */
    protected function getLeastLoadedMember(array $members, $groupId, $itilcategoriesId, $byCategory, $currentTicketId)
    {
        if ($byCategory) {
            $categories = [(int) $itilcategoriesId];
        } else {
            $categories = [];
            foreach (
                $this->DB->request([
                    'SELECT' => ['id'],
                    'FROM'   => 'glpi_itilcategories',
                    'WHERE'  => ['groups_id' => (int) $groupId],
                ]) as $row
            ) {
                $categories[] = (int) $row['id'];
            }
        }

        $userIds = array_map(static fn($m) => (int) $m['UserId'], $members);
        $load = array_fill_keys($userIds, 0);

        $iterator = $this->DB->request([
            'SELECT'     => ['tu.users_id', 't.id AS tickets_id'],
            'FROM'       => 'glpi_tickets_users AS tu',
            'INNER JOIN' => [
                'glpi_tickets AS t' => ['ON' => ['t' => 'id', 'tu' => 'tickets_id']],
            ],
            'WHERE'      => [
                'tu.type'             => self::ACTOR_ASSIGN,
                'tu.users_id'         => $userIds,
                't.is_deleted'        => 0,
                't.itilcategories_id' => $categories,
                't.id'                => ['<>', (int) $currentTicketId],
                'NOT'                 => ['t.status' => [self::STATUS_SOLVED, self::STATUS_CLOSED]],
            ],
        ]);
        $seen = [];
        foreach ($iterator as $row) {
            $key = $row['users_id'] . '-' . $row['tickets_id'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $load[(int) $row['users_id']]++;
            }
        }

        // Menor carga; em empate vale a ordem de entrada no grupo
        $chosen = $userIds[0];
        foreach ($userIds as $uid) {
            if ($load[$uid] < $load[$chosen]) {
                $chosen = $uid;
            }
        }
        return $chosen;
    }

    protected function setAssignment($ticketId, $userId, $groupId)
    {
        // Remove o tecnico e o grupo atribuidos anteriormente (requerente e observador sao preservados)
        $this->DB->delete('glpi_tickets_users', ['tickets_id' => $ticketId, 'type' => self::ACTOR_ASSIGN]);
        $this->DB->delete('glpi_groups_tickets', ['tickets_id' => $ticketId, 'type' => self::ACTOR_ASSIGN]);

        $this->DB->insert('glpi_tickets_users', [
            'tickets_id'        => $ticketId,
            'users_id'          => (int) $userId,
            'type'              => self::ACTOR_ASSIGN,
            'use_notification'  => 1,
            'alternative_email' => '',
        ]);

        $this->DB->update(
            'glpi_tickets',
            ['status' => self::STATUS_ASSIGNED],
            ['id' => $ticketId, 'status' => self::STATUS_INCOMING]
        );

        if ($this->rrAssignmentsEntity->getOptionAutoAssignGroup() === 1) {
            $this->DB->insert('glpi_groups_tickets', [
                'tickets_id' => $ticketId,
                'groups_id'  => (int) $groupId,
                'type'       => self::ACTOR_ASSIGN,
            ]);
        }
    }

    public function itemPurged(CommonDBTM $item)
    {
    }

    public function itemDeleted(CommonDBTM $item)
    {
    }
}
