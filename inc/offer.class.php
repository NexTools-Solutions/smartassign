<?php

/**
 * Banner de servicos da NexTool no topo da configuracao do plugin.
 * Mesmo desenho do banner de oferta do NexTool (formato "plans": 3 cartoes, o do meio em destaque),
 * copiado aqui para o plugin nao depender do NexTool. Prefixo "sao-" para nao colidir com o CSS ".nxo"
 * quando o NexTool estiver instalado no mesmo GLPI. Sem fonte externa (nao vaza IP do usuario).
 */
class PluginSmartassignOffer
{
    private const WHATSAPP_PHONE = '5532984692962';
    private const SITE = 'https://nextoolsolutions.com';

    private static function e($v)
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    private static function whatsappUrl($text)
    {
        return 'https://api.whatsapp.com/send?' . http_build_query(['phone' => self::WHATSAPP_PHONE, 'text' => $text]);
    }

    /** Pagina do site no idioma de quem le, com UTM do plugin. */
    private static function siteUrl($path)
    {
        $lang = strtolower((string) ($_SESSION['glpilanguage'] ?? ''));
        $prefix = '';
        if ($lang === 'pt_pt') {
            $prefix = '/pt-pt';
        } elseif (in_array(substr($lang, 0, 2), ['en', 'es', 'fr', 'it', 'de', 'ru'], true)) {
            $prefix = '/' . substr($lang, 0, 2);
        }
        return self::SITE . $prefix . $path . '?' . http_build_query([
            'utm_source'   => 'glpi',
            'utm_medium'   => 'plugin-marketplace',
            'utm_campaign' => 'smartassign',
            'utm_content'  => 'configuracao',
        ]);
    }

    private static function plans()
    {
        return [
            [
                'kind'  => __('Project', 'smartassign'),
                'title' => __('ITIL service catalog', 'smartassign'),
                'items' => [
                    __('Catalog designed with your team', 'smartassign'),
                    __('Categories, SLAs and forms aligned with ITIL', 'smartassign'),
                    __('Governance with roles, approvals and indicators', 'smartassign'),
                ],
                'label' => __('Request a quote', 'smartassign'),
                'href'  => self::whatsappUrl(__('Hello! I use the Smart Assign plugin in GLPI and I would like a quote to implement an ITIL service catalog with governance.', 'smartassign')),
            ],
            [
                'kind'  => __('Contract', 'smartassign'),
                'title' => __('GLPI support', 'smartassign'),
                'hot'   => true,
                'items' => [
                    __('GLPI and NexTool modules always up to date', 'smartassign'),
                    __('Environment monitored by specialists', 'smartassign'),
                    __('Someone answers when something stops', 'smartassign'),
                ],
                'label' => __('I want support', 'smartassign'),
                'href'  => self::whatsappUrl(__('Hello! I use the Smart Assign plugin in GLPI and I would like to know about NexTool GLPI support.', 'smartassign')),
            ],
            [
                'kind'  => __('Module', 'smartassign'),
                'title' => __('Smart Assign by NexTool', 'smartassign'),
                'items' => [
                    __('Vacations and sick leave without editing groups', 'smartassign'),
                    __('Subcategories inherit the parent configuration', 'smartassign'),
                    __('Queue panel in the top bar and a log of every decision', 'smartassign'),
                ],
                'label' => __('Discover the module', 'smartassign'),
                'href'  => self::siteUrl('/plugins-glpi/smart-assign'),
            ],
        ];
    }

    public static function render()
    {
        $out = self::assets() . '<div class="sao sao-plans"><div class="sao-grid sao-grid-3">';
        foreach (self::plans() as $p) {
            $hot = !empty($p['hot']);
            $out .= '<div class="sao-plan' . ($hot ? ' sao-hot sao-night' : '') . '"' . ($hot ? ' data-sao-dots' : '') . '>';
            if ($hot) {
                $out .= '<canvas aria-hidden="true"></canvas>';
            }
            $out .= '<div class="sao-plan-top"><span class="sao-kind">' . self::e($p['kind']) . '</span>';
            if ($hot) {
                $out .= '<span class="sao-flag">' . self::e(__('Most chosen', 'smartassign')) . '</span>';
            }
            $out .= '</div><h4>' . self::e($p['title']) . '</h4><ul class="sao-checks">';
            foreach ($p['items'] as $it) {
                $out .= '<li>' . self::e($it) . '</li>';
            }
            $out .= '</ul><a class="sao-btn ' . ($hot ? 'sao-btn-gold' : 'sao-btn-soft') . '" href="' . self::e($p['href'])
                . '" target="_blank" rel="noopener">' . self::e($p['label']) . '</a></div>';
        }
        return $out . '</div></div>';
    }

    private static function assets()
    {
        return <<<'HTML'
<style>
.sao{--sao-night-1:#1f2a4a;--sao-night-2:#0f1629;--sao-night-3:#0a0f1e;--sao-cream:#fbf8ef;--sao-mist:#b9bccb;--sao-dim:#8c91a6;
  --sao-gold:#c8a24a;--sao-gold-ink:#121829;--sao-gold-text:#9a7a2c;--sao-gold-soft:rgba(200,162,74,.16);
  --sao-serif:Georgia,"Times New Roman",serif;
  --sao-surface:var(--tblr-bg-surface,#ffffff);--sao-line:var(--tblr-border-color,#d9dde5);--sao-ink:var(--tblr-body-color,#1d2433);--sao-muted:var(--tblr-secondary,#5d6678);
  color:var(--sao-ink)}
.sao *{box-sizing:border-box}
.sao-night,.sao-plan.sao-night{position:relative;overflow:hidden;color:var(--sao-cream);background:radial-gradient(120% 90% at 100% 0,var(--sao-night-1) 0,var(--sao-night-2) 55%,var(--sao-night-3) 100%)}
.sao-night>canvas{position:absolute;inset:0;width:100%;height:100%;opacity:.5;pointer-events:none}
.sao-night>*:not(canvas){position:relative}
.sao-eyebrow{display:block;font-size:.75rem;letter-spacing:.18em;text-transform:uppercase;font-weight:600;color:var(--sao-gold-text)}
.sao-night .sao-eyebrow{color:var(--sao-gold)}
.sao-plans{display:flex;flex-direction:column;gap:20px;margin:0 0 20px}
.sao-head{display:flex;flex-direction:column;gap:6px;max-width:760px}
.sao-title{font-family:var(--sao-serif);font-weight:600;font-size:1.9rem;line-height:1.15;margin:0;color:var(--sao-ink);text-wrap:balance}
.sao-title em{font-style:italic;color:var(--sao-gold-text)}
.sao-lead{margin:0;color:var(--sao-muted);font-size:1rem}
.sao-grid{display:grid;gap:14px;align-items:stretch}
.sao-grid-3{grid-template-columns:minmax(0,1fr) minmax(0,1.15fr) minmax(0,1fr)}
.sao-grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}
@media (max-width:991.98px){.sao-grid-3,.sao-grid-2{grid-template-columns:minmax(0,1fr)}}
.sao-plan{display:flex;flex-direction:column;gap:10px;height:100%;padding:20px 22px;border-radius:14px;background:var(--sao-surface);border:1px solid var(--sao-line)}
.sao-plan-top{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;min-height:22px}
.sao-plan .sao-checks{margin-bottom:6px}
.sao-plan .sao-btn{margin-top:auto}
.sao-plan h4{margin:0;font-size:1.05rem;font-weight:700;color:var(--sao-ink)}
.sao-kind{font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--sao-muted)}
.sao-plan.sao-hot{padding:20px 22px;border:1px solid transparent;border-radius:16px;box-shadow:0 22px 48px rgba(15,22,41,.35);background:radial-gradient(120% 90% at 100% 0,var(--sao-night-1) 0,var(--sao-night-2) 55%,var(--sao-night-3) 100%)}
.sao-hot h4{font-family:var(--sao-serif);font-weight:400;font-size:1.35rem;line-height:1.15;color:var(--sao-cream)}
.sao-hot .sao-kind{color:var(--sao-gold)}
.sao-hot .sao-checks{color:var(--sao-mist)}
.sao-flag{align-self:flex-start;font-size:.66rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:4px 10px;border-radius:999px;background:var(--sao-gold);color:var(--sao-gold-ink)}
.sao-checks{margin:0;padding:0;list-style:none;display:grid;gap:7px;font-size:.9rem}
.sao-checks li{display:flex;gap:9px;align-items:flex-start}
.sao-checks li::before{content:"";width:16px;height:16px;flex:0 0 16px;margin-top:3px;border-radius:50%;
  background:center/10px no-repeat url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M2.5 6.3l2.2 2.2L9.5 3.7' fill='none' stroke='%23c8a24a' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"),var(--sao-gold-soft)}
.sao-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;margin-top:auto;padding:12px 18px;border-radius:9px;font-weight:600;font-size:.9rem;line-height:1;text-decoration:none !important;white-space:normal;text-align:center;border:1px solid transparent}
.sao-btn .ti{font-size:1.1rem}
.sao-btn:focus-visible{outline:3px solid rgba(200,162,74,.5);outline-offset:2px}
.sao-btn-gold{background:var(--sao-gold) !important;color:var(--sao-gold-ink) !important}
.sao-btn-gold:hover{background:#d6b25c !important}
.sao-btn-soft{background:var(--tblr-bg-surface-secondary,#f1f2f6) !important;color:var(--sao-ink) !important;border-color:var(--sao-line)}
.sao-btn-soft:hover{border-color:var(--sao-gold)}
.sao-foot{margin:0;font-size:.85rem;color:var(--sao-muted)}
.sao-foot a{font-weight:600}
.sao-strip{display:flex;flex-wrap:wrap;align-items:center;gap:16px 20px;padding:20px 24px;border-radius:14px}
.sao-strip-icon{width:48px;height:48px;flex:0 0 48px;display:flex;align-items:center;justify-content:center;border-radius:12px;font-size:1.6rem;background:var(--sao-gold-soft);color:var(--sao-gold);border:1px solid rgba(200,162,74,.45)}
.sao-tone-warning .sao-strip-icon{background:rgba(245,158,11,.16);color:#f59e0b;border-color:rgba(245,158,11,.5)}
.sao-strip-body{flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:4px}
.sao-strip-title{font-family:var(--sao-serif);font-size:1.3rem;line-height:1.25;color:var(--sao-cream)}
.sao-strip-title em{font-style:normal;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:1rem;padding:2px 9px;border-radius:999px;background:var(--sao-gold-soft);color:var(--sao-gold);white-space:nowrap}
.sao-strip-text{color:var(--sao-mist);font-size:.9rem}
.sao-strip .sao-btn{margin-top:0}
.sao-hero{display:grid;grid-template-columns:minmax(0,.85fr) minmax(0,1.6fr);gap:18px 24px;align-items:center;margin:0 0 16px;padding:20px 22px;border-radius:14px;background:var(--sao-surface);border:1px solid var(--sao-line);box-shadow:0 1px 2px rgba(20,30,50,.05)}
.sao-hero-text{display:flex;flex-direction:column;gap:6px;min-width:0}
.sao-hero .sao-title{font-size:1.45rem}
.sao-hero .sao-lead{font-size:.9rem}
.sao-hero .sao-foot{margin-top:4px}
.sao-hero-plans{display:grid;gap:10px;align-items:stretch;min-width:0}
.sao-hero-plans-3{grid-template-columns:repeat(3,minmax(0,1fr))}
.sao-hero-plans-2{grid-template-columns:repeat(2,minmax(0,1fr))}
.sao-tile{display:flex;flex-direction:column;gap:6px;min-width:0;padding:14px 14px 12px;border-radius:12px;border:1px solid var(--sao-line);background:var(--tblr-bg-surface-secondary,#f8f9fb)}
.sao-tile-top{display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap}
.sao-tile h4{margin:0;font-size:.95rem;font-weight:700;color:var(--sao-ink)}
.sao-tile p{margin:0;font-size:.8rem;color:var(--sao-muted)}
.sao-tile.sao-hot{border:0;box-shadow:0 12px 28px rgba(15,22,41,.3);background:radial-gradient(120% 90% at 100% 0,var(--sao-night-1) 0,var(--sao-night-2) 55%,var(--sao-night-3) 100%)}
.sao-tile.sao-hot h4{font-family:var(--sao-serif);font-weight:400;font-size:1.15rem;color:var(--sao-cream)}
.sao-tile.sao-hot p{color:var(--sao-mist)}
.sao-tile.sao-hot .sao-kind{color:var(--sao-gold)}
.sao-tile .sao-flag{font-size:.58rem;padding:3px 8px}
.sao-btn-sm{padding:8px 12px;font-size:.8rem;margin-top:auto}
@media (max-width:1199.98px){.sao-hero{grid-template-columns:minmax(0,1fr)}}
@media (max-width:767.98px){.sao-hero-plans-3,.sao-hero-plans-2{grid-template-columns:minmax(0,1fr)}}
@media (max-width:575.98px){.sao-title{font-size:1.5rem}.sao-hero .sao-title{font-size:1.25rem}.sao-strip{padding:18px}.sao-hero{padding:16px}}
</style>
<script>
(function () {
   // Constelação discreta nos cartões noturnos: parada com "reduzir movimento" e fora da tela.
   if (!window.HTMLCanvasElement) { return; }
   var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
   function boot(box) {
      var cv = box.querySelector(':scope > canvas'); if (!cv || cv.__sao) { return; } cv.__sao = true;
      var ctx = cv.getContext('2d'); if (!ctx) { return; }
      var dots = [], w = 0, h = 0, on = true;
      function size() {
         var r = cv.getBoundingClientRect(), d = window.devicePixelRatio || 1;
         w = r.width; h = r.height; if (!w || !h) { return; }
         cv.width = w * d; cv.height = h * d; ctx.setTransform(d, 0, 0, d, 0, 0);
         var n = Math.max(14, Math.min(70, Math.round(w * h / 9000))); dots = [];
         for (var i = 0; i < n; i++) { dots.push({ x: Math.random() * w, y: Math.random() * h, vx: (Math.random() - .5) * .22, vy: (Math.random() - .5) * .22 }); }
      }
      function frame() {
         if (!cv.isConnected) { return; }
         if (!dots.length) { size(); }
         ctx.clearRect(0, 0, w, h);
         for (var i = 0; i < dots.length; i++) {
            var a = dots[i]; if (!still) { a.x += a.vx; a.y += a.vy; }
            if (a.x < 0 || a.x > w) { a.vx *= -1; } if (a.y < 0 || a.y > h) { a.vy *= -1; }
            for (var j = i + 1; j < dots.length; j++) {
               var b = dots[j], dx = a.x - b.x, dy = a.y - b.y, dd = dx * dx + dy * dy;
               if (dd < 8000) { ctx.strokeStyle = 'rgba(200,162,74,' + (0.2 * (1 - dd / 8000)) + ')'; ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke(); }
            }
            ctx.fillStyle = 'rgba(233,230,220,.45)'; ctx.beginPath(); ctx.arc(a.x, a.y, 1.3, 0, 6.3); ctx.fill();
         }
         if (!still && on) { requestAnimationFrame(frame); }
      }
      if (window.IntersectionObserver) {
         new IntersectionObserver(function (es) { var v = es[0].isIntersecting; if (v && !on) { on = true; frame(); } else if (!v) { on = false; } }).observe(box);
      }
      window.addEventListener('resize', function () { size(); if (still) { frame(); } });
      size(); frame();
   }
   function scan() { document.querySelectorAll('[data-sao-dots]').forEach(boot); }
   // O script vem junto de cada tela renderizada (abas do GLPI chegam por AJAX), então basta varrer agora.
   if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', scan); } else { setTimeout(scan, 0); }
})();
</script>
HTML;
    }
}
