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
        // Vitrine da NexTool no topo da pagina (decisao do owner em 15/12; substituiu o banner de 3 cartoes).
        echo PluginSmartassignOffer::assets() . self::showcaseCss() . "<div class='sao mb-3'>";
        self::renderNextoolShowcase();
        echo '</div>';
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


    /** CSS da aba Sobre e da vitrine da NexTool (impresso onde a vitrine aparece). */
    public static function showcaseCss()
    {
        return '<style>
.sao-about{display:flex;flex-direction:column;gap:20px}
.sao-about .sao-plan{height:auto}
.sao-about h3{margin:0;font-weight:700}
.sao-steps{margin:0;padding-left:1.2rem;display:grid;gap:6px}
.sao-modes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.sao-mode{padding:12px 14px;border-radius:10px;border:1px solid var(--sao-line);background:var(--tblr-bg-surface-secondary,#f8f9fb)}
.sao-mode strong{display:block;margin-bottom:2px}
.sao-grid-4{display:grid;gap:12px;grid-template-columns:repeat(4,minmax(0,1fr))}
.sao-sol{--c:#47b2e4;position:relative;overflow:hidden;display:flex;flex-direction:column;gap:8px;padding:16px;border-radius:14px;border:1px solid var(--sao-line);background:var(--sao-surface);text-decoration:none !important;color:var(--sao-ink) !important;transition:transform .35s cubic-bezier(.2,.7,.2,1),box-shadow .35s ease,border-color .35s ease}
.sao-sol::before{content:"";position:absolute;inset:0;opacity:0;transition:opacity .35s ease;pointer-events:none;background:radial-gradient(320px circle at var(--mx,50%) var(--my,0%),color-mix(in srgb,var(--c),transparent 78%),transparent 62%)}
.sao-sol::after{content:"";position:absolute;left:0;right:0;top:0;height:3px;transform:scaleX(0);transform-origin:left;transition:transform .45s cubic-bezier(.2,.7,.2,1);background:linear-gradient(90deg,var(--c),color-mix(in srgb,var(--c),#fff 45%))}
.sao-sol:hover,.sao-sol:focus-visible{transform:translateY(-6px);border-color:color-mix(in srgb,var(--c),transparent 50%);box-shadow:0 22px 44px color-mix(in srgb,var(--c),transparent 78%)}
.sao-sol:hover::before{opacity:1}
.sao-sol:hover::after{transform:scaleX(1)}
.sao-sol>*{position:relative}
.sao-sol-head{display:flex;align-items:center;gap:11px}
.sao-sol-ic{flex:0 0 auto;display:grid;place-items:center;width:38px;height:38px;border-radius:11px;font-size:1.15rem;color:#fff;background:linear-gradient(135deg,var(--c),color-mix(in srgb,var(--c),#0c1730 38%));box-shadow:0 8px 18px color-mix(in srgb,var(--c),transparent 62%);transition:transform .4s cubic-bezier(.2,.7,.2,1)}
.sao-sol:hover .sao-sol-ic{transform:rotate(-8deg) scale(1.08)}
.sao-sol strong{font-size:.95rem;line-height:1.2}
.sao-sol-text{font-size:.82rem;color:var(--sao-muted)}
.sao-sol .sao-sol-bg{position:absolute;right:-10px;bottom:-18px;font-size:86px;line-height:1;color:var(--c);opacity:.08;transform:rotate(-12deg);transition:transform .6s cubic-bezier(.2,.7,.2,1),opacity .4s ease;pointer-events:none}
.sao-sol:hover .sao-sol-bg{transform:rotate(-4deg) scale(1.08);opacity:.16}
.sao-sol:nth-child(2){--c:#8b6cff}.sao-sol:nth-child(3){--c:#10b981}.sao-sol:nth-child(4){--c:#f59e0b}
.sao-sol:nth-child(5){--c:#f43f5e}.sao-sol:nth-child(6){--c:#c8a24a}.sao-sol:nth-child(7){--c:#38bdf8}.sao-sol:nth-child(8){--c:#a78bfa}
@media (prefers-reduced-motion:reduce){.sao-sol,.sao-sol-ic,.sao-sol-bg,.sao-sol::after{transition:none}.sao-sol:hover{transform:none}}
.sao-nt{padding:24px 26px;border-radius:16px;display:flex;flex-direction:column;gap:16px}
.sao-nt .sao-title{color:var(--sao-cream);font-size:1.6rem}
.sao-nt .sao-lead{color:var(--sao-mist)}
.sao-nt .sao-sol{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.12);color:var(--sao-cream) !important}
.sao-nt .sao-sol:hover{background:rgba(255,255,255,.06)}
.sao-nt .sao-sol-text{color:var(--sao-mist)}
.sao-who-tags{display:flex;flex-wrap:wrap;gap:8px}
.sao-who-tags span{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:999px;font-size:.8rem;background:var(--sao-gold-soft);color:var(--sao-ink)}
.sao-who-tags i{color:var(--sao-gold-text)}
.sao-pillars{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
@media (max-width:1199.98px){.sao-pillars{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:767.98px){.sao-pillars{grid-template-columns:minmax(0,1fr)}}
.sao-ctas{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end}
.sao-ctas .sao-btn{margin-top:0}
@media (max-width:1199.98px){.sao-grid-4{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:767.98px){.sao-grid-4,.sao-modes{grid-template-columns:minmax(0,1fr)}}
</style>';
    }

    /** Vitrine "Conheca a NexTool": usada na aba Sobre e (em teste) no topo da pagina. */
    public static function renderNextoolShowcase()
    {
        echo "<div class='sao-nt sao-night' data-sao-dots><canvas aria-hidden='true'></canvas>";
        echo "<div><span class='sao-eyebrow'>NexTool Solutions</span>";
        echo "<h3 class='sao-title'>" . self::e(__('IT governance that solves real problems', 'smartassign')) . '</h3>';
        echo "<p class='sao-lead mb-0'>" . self::e(__('NexTool maintains this plugin and builds GLPI solutions: consulting, implementation, support, integrations, chatbots, artificial intelligence and a catalog of plugins, free and licensed, that run on GLPI 10, 11 and 12.', 'smartassign')) . '</p></div>';
        echo "<div class='sao-grid-4'>";
        $solutions = [
            ['ti ti-puzzle', __('NexTool plugins', 'smartassign'), __('Free and licensed plugins for GLPI: install only the ones you need.', 'smartassign'), '/plugins-glpi'],
            ['ti ti-messages', __('Chatbot with AI', 'smartassign'), __('Tickets opened and followed through Teams, WhatsApp, Telegram, Slack and Discord.', 'smartassign'), '/servicos/chatbot-glpi'],
            ['ti ti-plug-connected', __('Integrations and API', 'smartassign'), __('GLPI connected to ERPs, SaaS and monitoring through API, webhooks and n8n.', 'smartassign'), '/servicos/integracoes-glpi'],
            ['ti ti-sparkles', __('Artificial intelligence', 'smartassign'), __('Copilots and service automations with generative AI on your data.', 'smartassign'), '/servicos/inteligencia-artificial'],
            ['ti ti-rocket', __('GLPI implementation', 'smartassign'), __('GLPI installed and configured for your processes.', 'smartassign'), '/servicos/implantacao-glpi'],
            ['ti ti-lifebuoy', __('GLPI support', 'smartassign'), __('Your environment monitored and kept up to date by specialists.', 'smartassign'), '/servicos/suporte-glpi'],
            ['ti ti-shield-check', __('Consulting and compliance', 'smartassign'), __('Processes, SLAs and audits with ITIL 4, ISO 27001 and COBIT.', 'smartassign'), '/servicos/consultoria'],
            ['ti ti-database-import', __('Data migration', 'smartassign'), __('Tickets and history brought from other tools into GLPI.', 'smartassign'), '/servicos/migracao-de-dados'],
        ];
        foreach ($solutions as $sol) {
            echo "<a class='sao-sol' href='" . self::e(PluginSmartassignOffer::siteUrl($sol[3], 'vitrine')) . "' target='_blank' rel='noopener'>"
                . "<i class='" . self::e($sol[0]) . " sao-sol-bg' aria-hidden='true'></i>"
                . "<span class='sao-sol-head'><span class='sao-sol-ic'><i class='" . self::e($sol[0]) . "' aria-hidden='true'></i></span>"
                . '<strong>' . self::e($sol[1]) . '</strong></span><span class="sao-sol-text">' . self::e($sol[2]) . '</span></a>';
        }
        echo '</div><div class="sao-ctas">';
        echo "<a class='sao-btn sao-btn-soft' href='" . self::e(PluginSmartassignOffer::whatsappUrl(__('Hello! I use the Smart Assign plugin in GLPI and I would like to talk to a NexTool specialist.', 'smartassign'))) . "' target='_blank' rel='noopener'>" . self::e(__('Talk to a specialist', 'smartassign')) . '</a>';
        echo "<a class='sao-btn sao-btn-gold' href='" . self::e(PluginSmartassignOffer::siteUrl('/plugins-glpi', 'vitrine')) . "' target='_blank' rel='noopener'>" . self::e(__('See all plugins', 'smartassign')) . '</a>';
        echo '</div></div>';
        // Brilho que segue o cursor nos cartoes (mesmo efeito do site da NexTool)
        echo Html::scriptBlock("(function(){document.querySelectorAll('.sao-sol').forEach(function(c){if(c.__sao){return;}c.__sao=1;"
            . "c.addEventListener('mousemove',function(e){var r=c.getBoundingClientRect();c.style.setProperty('--mx',(e.clientX-r.left)+'px');c.style.setProperty('--my',(e.clientY-r.top)+'px');});});})();");
    }

    // ------------------------------------------------------------------ aba Sobre

    /** Texto comum, no estilo das demais abas; a ficha da versao fica por ultimo. */
    public function showAboutTab()
    {
        $repo = 'https://github.com/NexTools-Solutions/smartassign';
        $link = static function ($href, $label) {
            return "<a href='" . self::e($href) . "' target='_blank' rel='noopener'>" . self::e($label) . '</a>';
        };

        echo "<table class='tab_cadre_fixe'>";

        // ---- o plugin
        echo "<tr><th>Smart Assign</th></tr><tr class='tab_bg_1'><td>";
        echo '<p>' . self::e(__('Automatically assigns new tickets to the technicians of the group responsible for the ITIL category, by rotation or by balancing the open tickets of each technician.', 'smartassign')) . '</p>';
        echo '<p class="mb-1"><strong>' . self::e(__('How it works', 'smartassign')) . '</strong></p><ol>';
        foreach ([
            __('In the Categories tab, activate the categories that should be distributed. Each one needs a responsible group in the ITIL category.', 'smartassign'),
            __('When a ticket is opened in an active category, the plugin picks a technician from that group.', 'smartassign'),
            __('The ticket is assigned to the technician (and to the group, if enabled in Settings) and moves to Processing (assigned).', 'smartassign'),
        ] as $step) {
            echo '<li>' . self::e($step) . '</li>';
        }
        echo '</ol><p class="mb-1"><strong>' . self::e(__('Distribution modes', 'smartassign')) . '</strong></p><ul class="mb-0">';
        foreach ([
            [__('Rotation', 'smartassign'), __('Technicians receive one ticket each, in sequence, regardless of volume.', 'smartassign')],
            [__('Balancing', 'smartassign'), __('The ticket goes to the technician with the fewest open tickets.', 'smartassign')],
            [__('By category', 'smartassign'), __('Each category keeps its own sequence and counts only its own tickets.', 'smartassign')],
            [__('By group', 'smartassign'), __('Categories with the same group share the sequence and the ticket count.', 'smartassign')],
        ] as $m) {
            echo '<li><strong>' . self::e($m[0]) . ':</strong> ' . self::e($m[1]) . '</li>';
        }
        echo '</ul></td></tr>';

        // ---- quem somos
        echo '<tr><th>' . self::e(__('Who we are', 'smartassign')) . "</th></tr><tr class='tab_bg_1'><td>";
        echo '<p>' . self::e(__('NexTool Solutions brings together governance, GLPI and automation to build IT operations that work day to day.', 'smartassign')) . ' '
            . self::e(__('Founded in 2025 and based in São Paulo, Brazil, it works 100% remotely, with specialists in GLPI, ITSM and automation.', 'smartassign')) . '</p>';
        echo '<p class="mb-1"><strong>' . self::e(__('What defines us', 'smartassign')) . '</strong></p><ul>';
        foreach ([
            [__('GLPI specialization', 'smartassign'), __('Our own plugins, implementations and technical support with real depth in the GLPI ecosystem.', 'smartassign')],
            [__('Complete corporate stack', 'smartassign'), __('Cloud, observability, identity and automations integrated under a single technical partner.', 'smartassign')],
            [__('Governance and compliance', 'smartassign'), __('Deliveries guided by ITIL 4, ISO 27001, ISO 20000 and COBIT for environments that need compliance.', 'smartassign')],
            [__('Delivery with guarantee', 'smartassign'), __('We map the scenario, build a plan with quick wins and deliver with a guarantee of results.', 'smartassign')],
        ] as $p) {
            echo '<li><strong>' . self::e($p[0]) . ':</strong> ' . self::e($p[1]) . '</li>';
        }
        echo '</ul><p class="mb-0">' . $link(PluginSmartassignOffer::siteUrl('/sobre', 'sobre'), __('Get to know NexTool', 'smartassign'))
            . ' · ' . $link(PluginSmartassignOffer::siteUrl('/plugins-glpi', 'sobre'), __('See all plugins', 'smartassign')) . '</p>';
        echo '</td></tr>';

        // ---- informacoes da versao (sempre por ultimo)
        echo '<tr><th>' . self::e(__('Version information', 'smartassign')) . "</th></tr><tr class='tab_bg_1'><td>";
        echo "<table class='table table-sm w-auto mb-2'>";
        $rows = [
            __('Version', 'smartassign')         => self::e(PLUGIN_SMARTASSIGN_VERSION),
            __('Compatibility', 'smartassign')   => 'GLPI 10, 11 ' . self::e(__('and', 'smartassign')) . ' 12',
            __('License', 'smartassign')         => 'GPLv3',
            __('Maintained by', 'smartassign')   => $link(PluginSmartassignOffer::siteUrl('/sobre', 'sobre'), 'NexTool Solutions'),
            __('Source code', 'smartassign')     => $link($repo, $repo),
            __('Report an issue', 'smartassign') => $link($repo . '/issues', $repo . '/issues'),
        ];
        foreach ($rows as $label => $value) {
            echo '<tr><th>' . self::e($label) . "</th><td>{$value}</td></tr>";
        }
        echo '</table>';
        echo "<p class='text-muted small mb-0'>" . self::e(__('Based on the RoundRobin plugin by initiativa.', 'smartassign'))
            . ' ' . $link('https://github.com/initiativa/roundrobin', 'github.com/initiativa/roundrobin') . '</p>';
        echo '</td></tr></table>';
    }
}
