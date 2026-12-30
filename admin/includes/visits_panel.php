<?php
require_once __DIR__ . '/../../includes/visits.php';

function visits_heat($v, $max)
{
    if ($v <= 0) return '#e6e3d6';
    $t = sqrt(min(1, $v / $max));
    return sprintf('#%02x%02x%02x', 255, (int) round(241 + (196 - 241) * $t), (int) round(184 * (1 - $t)));
}

/** Panneau « Visiteurs » (carte du monde, pays, villes). Utilisé par le tableau de bord et la page Visiteurs. */
function visits_panel()
{
    visits_install(db());



$days = (int) ($_GET['days'] ?? 30);
$days = in_array($days, [7, 30, 90, 365], true) ? $days : 30;
$since = "created_at >= NOW() - INTERVAL $days DAY";
$total = (int) val("SELECT COUNT(*) FROM site_visits WHERE $since");
$uniques = (int) val("SELECT COUNT(DISTINCT ip_hash) FROM site_visits WHERE $since");
$today = (int) val("SELECT COUNT(*) FROM site_visits WHERE DATE(created_at) = CURDATE()");
$countries = rows("SELECT country_code, COUNT(*) v, COUNT(DISTINCT ip_hash) u FROM site_visits WHERE $since AND country_code NOT IN ('LO','XX') GROUP BY country_code ORDER BY v DESC");
$cities = rows("SELECT country_code, city, COUNT(*) v FROM site_visits WHERE $since AND city <> '' AND country_code NOT IN ('LO','XX') GROUP BY country_code, city ORDER BY v DESC LIMIT 20");
$pages = rows("SELECT path, COUNT(*) v FROM site_visits WHERE $since GROUP BY path ORDER BY v DESC LIMIT 10");
$daily = rows("SELECT DATE(created_at) d, COUNT(*) v FROM site_visits WHERE $since GROUP BY d ORDER BY d");
$unknown = (int) val("SELECT COUNT(*) FROM site_visits WHERE $since AND country_code = 'XX'");
$localCount = (int) val("SELECT COUNT(*) FROM site_visits WHERE $since AND country_code = 'LO'");
$countryCount = count($countries);

$map = json_decode(file_get_contents(__DIR__ . '/../../includes/world_map.json'), true);
$names = $map['countries'];
$byCode = [];
foreach ($countries as $c) $byCode[$c['country_code']] = (int) $c['v'];
$max = max(1, max($byCode ?: [0]));
$countryName = function ($code) use ($names) { return $names[$code]['n'] ?? $code; };
$dmax = max(1, max(array_column($daily, 'v') ?: [0]));
$periods = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours', 365 => '1 an'];

?>
?>
<style>
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:16px}
.kpi{background:#fff;border-radius:10px;padding:14px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.kpi b{display:block;font-size:26px;color:#0d0d0f}
.kpi span{font-size:13px;color:#666}
.mapwrap{background:#f4f4f1;border-radius:10px;padding:10px}
.worldmap{width:100%;height:auto;display:block}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:800px){.grid2{grid-template-columns:1fr}}
.daily{display:flex;align-items:flex-end;gap:3px;height:120px;margin-top:8px}
.daily div{flex:1;background:#ffc400;min-width:3px;border-radius:3px 3px 0 0}
.legend span{display:inline-block;width:14px;height:14px;vertical-align:middle;margin:0 4px 0 10px;border-radius:3px}
.pill{display:inline-block;padding:6px 12px;border-radius:20px;background:#0d0d0f;color:#ffc400;margin:0 6px 6px 0;text-decoration:none}
.pill.on{background:#ffc400;color:#0d0d0f}
.bar{height:8px;background:#ffc400;border-radius:4px;min-width:2px}
</style>
<div class="card">
  <div style="margin-bottom:10px">
    <?php foreach ($periods as $d => $label): ?><a class="pill<?= $d === $days ? ' on' : '' ?>" href="?days=<?= $d ?>"><?= h($label) ?></a><?php endforeach; ?>
  </div>
  <div class="kpis">
    <div class="kpi"><b><?= number_format($total) ?></b><span>Vues</span></div>
    <div class="kpi"><b><?= number_format($uniques) ?></b><span>Visiteurs uniques</span></div>
    <div class="kpi"><b><?= number_format($today) ?></b><span>Vues aujourd'hui</span></div>
    <div class="kpi"><b><?= $countryCount ?></b><span>Pays</span></div>
    <div class="kpi"><b><?= count($cities) ?></b><span>Villes (top 20)</span></div>
  </div>

  <h3>Carte du monde : vues par pays</h3>
  <div class="mapwrap">
    <svg class="worldmap" viewBox="<?= h($map['viewBox']) ?>" role="img" aria-label="Carte des visites par pays">
      <?php foreach ($names as $code => $c): $v = $byCode[$code] ?? 0; ?>
        <path d="<?= h($c['d']) ?>" fill="<?= visits_heat($v, $max) ?>" stroke="#ffffff" stroke-width="0.4"><title><?= h($c['n']) ?> : <?= $v ?> vue(s)</title></path>
      <?php endforeach; ?>
    </svg>
  </div>
  <p class="legend"><small>Moins
    <span style="background:#fff1b8"></span><span style="background:#ffd966"></span><span style="background:#ffc400"></span><span style="background:#b38600"></span> Plus ·
    <span style="background:#e6e3d6"></span> aucune vue</small></p>
  <p><small>Hors carte : <?= number_format($localCount) ?> vue(s) en local (test), <?= number_format($unknown) ?> vue(s) de provenance inconnue.</small></p>

  <h3>Vues par jour</h3>
  <div class="daily">
    <?php foreach ($daily as $r): ?><div title="<?= h($r['d']) ?> : <?= (int) $r['v'] ?> vue(s)" style="height:<?= max(3, round($r['v'] / $dmax * 100)) ?>%"></div><?php endforeach; ?>
    <?php if (!$daily): ?><p>Aucune visite sur cette période.</p><?php endif; ?>
  </div>
</div>

<div class="grid2">
  <div class="card">
    <h3>Pays</h3>
    <div class="scroll"><table>
      <thead><tr><th>Pays</th><th>Vues</th><th>Visiteurs</th><th style="min-width:120px">Part</th></tr></thead>
      <tbody>
      <?php foreach ($countries as $c): $pct = $total ? round($c['v'] / $total * 100, 1) : 0; ?>
        <tr><td><?= h($countryName($c['country_code'])) ?></td><td><?= (int) $c['v'] ?></td><td><?= (int) $c['u'] ?></td>
          <td><div class="bar" style="width:<?= max(2, $pct) ?>%"></div><small><?= $pct ?>%</small></td></tr>
      <?php endforeach; ?>
      <?php if (!$countries): ?><tr><td colspan="4">Aucune donnée de pays.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <h3>Villes</h3>
    <div class="scroll"><table>
      <thead><tr><th>Ville</th><th>Pays</th><th>Vues</th></tr></thead>
      <tbody>
      <?php foreach ($cities as $c): ?>
        <tr><td><?= h($c['city']) ?></td><td><?= h($countryName($c['country_code'])) ?></td><td><?= (int) $c['v'] ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$cities): ?><tr><td colspan="3">Aucune ville pour l'instant.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>

<div class="card">
  <h3>Pages les plus vues</h3>
  <div class="scroll"><table>
    <thead><tr><th>Page</th><th>Vues</th></tr></thead>
    <tbody>
    <?php foreach ($pages as $p): ?><tr><td><?= h($p['path']) ?></td><td><?= (int) $p['v'] ?></td></tr><?php endforeach; ?>
    <?php if (!$pages): ?><tr><td colspan="2">Aucune page vue.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php
}
