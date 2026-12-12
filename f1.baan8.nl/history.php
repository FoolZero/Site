<?php
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/wikipedia.php';
$year = max(1950, min(2026, (int) ($_GET['season'] ?? 2026)));
$ds = $pdo->prepare('SELECT h.*, COALESCE(n.car_number, h.car_number) AS historic_number FROM historical_driver_standings h LEFT JOIN driver_season_numbers n ON n.season=h.season AND n.driver_ref=h.driver_ref WHERE h.season=? ORDER BY h.position,h.driver_name');
$ds->execute([$year]);
$historicalDrivers=$ds->fetchAll();
$wikiLinks=f1_wikipedia_driver_links(array_column($historicalDrivers,'driver_name'));
$cs = $pdo->prepare('SELECT * FROM historical_constructor_standings WHERE season=? ORDER BY position,constructor_name');
$cs->execute([$year]);
$pageTitle = 'F1 Historie';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy"><span class="eyebrow">Archief</span><h1>Seizoen <span class="accent"><?=$year?></span></h1><p>WDC- en WCC-eindstanden met correct weergegeven punten en de bekende startnummers van het gekozen seizoen.</p></div>
  <form class="card" method="get"><label for="season">Kies seizoen</label><select name="season" id="season" onchange="this.form.submit()">
  <?php for($y=2026;$y>=1950;$y--): ?><option value="<?=$y?>" <?=$y===$year?'selected':''?>><?=$y?></option><?php endfor; ?>
  </select><noscript><button type="submit">Tonen</button></noscript></form>
</section>
<section class="section grid">
  <article class="card"><h2>WDC · Coureurs</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos</th><th>Coureur</th><th>Nr.</th><th>Nationaliteit</th><th>Team</th><th>Punten</th></tr></thead><tbody>
  <?php foreach($historicalDrivers as $r): ?><tr class="<?=((int)$r['position']<=3)?'podium-row':''?>"><td class="rank-cell"><?=ranking_position((int)$r['position'])?></td><td><?=f1_driver_wikipedia_name($r['driver_name'],$wikiLinks)?></td><td><?=isset($r['historic_number']) ? e((string)$r['historic_number']) : '–'?></td><td><?=e($r['nationality'])?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($r['team_name']))?>"><?=e($r['team_name'])?></span></td><td><?=e(f1_points($r['points']))?></td></tr><?php endforeach; ?>
  </tbody></table></div></article>
  <article class="card"><h2>WCC · Constructeurs</h2><?php if($year<1958): ?><p class="muted">Het constructeurskampioenschap bestaat sinds 1958.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos</th><th>Constructeur</th><th>Punten</th></tr></thead><tbody>
  <?php foreach($cs as $r): ?><tr class="<?=((int)$r['position']<=3)?'podium-row':''?>"><td class="rank-cell"><?=ranking_position((int)$r['position'])?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($r['constructor_name']))?>"><?=e($r['constructor_name'])?></span></td><td><?=e(f1_points($r['points']))?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></article>
</section>
<p class="muted section">Historische startnummers: vanaf 2014 zijn vaste seizoensnummers beschikbaar, inclusief nummer 1 bij de regerend wereldkampioen. Vóór 2014 wisselden startnummers vaak per race; bij ontbrekende betrouwbare seizoensnummers staat een streepje (–). Hele punten worden zonder decimalen getoond, halve en andere fracties met de exacte waarde.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
