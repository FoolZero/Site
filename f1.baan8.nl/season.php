<?php
require __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/season_standings.php';
require_once __DIR__.'/includes/wikipedia.php';
$standings=season_championship($pdo);
$wikiLinks=f1_wikipedia_driver_links(array_column($standings['drivers'],'name'));
$lastClassification=[];
if($standings['last_race']){
    $q=$pdo->prepare("SELECT rr.finish_position,rr.status,d.display_name,d.abbreviation,d.car_number,t.name AS team FROM race_results rr JOIN drivers d ON d.id=rr.driver_id JOIN driver_season_entries e ON e.driver_id=d.id AND e.season=2027 JOIN teams t ON t.id=e.team_id WHERE rr.race_id=? AND rr.event_type='race' ORDER BY (rr.finish_position IS NULL),rr.finish_position,d.display_name");
    $q->execute([(int)$standings['last_race']['id']]);$lastClassification=$q->fetchAll();
}
$pageTitle='Seizoen 2027';require __DIR__.'/includes/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">Formule 1 · 2027</span><h1>Seizoen <span class="accent">2027</span></h1><p>WDC- en WCC-klassement op basis van ingevoerde, volledige en afgeronde race- en sprintuitslagen.</p>
<?php if($standings['last_race']):?><p class="badge green">Laatst afgerond: <?=e($standings['last_race']['country'])?> · <?=e($standings['last_race']['weekend_end'])?></p><?php else:?><p class="badge amber">Er zijn nog geen afgeronde races met een volledige uitslag.</p><?php endif;?></div></section>
<section class="section grid season-standings">
<article class="card"><h2>🏎 WDC · Coureurs</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Coureur</th><th>Afk.</th><th>Team</th><th>Totaal</th><th>Laatste GP</th></tr></thead><tbody>
<?php $rank=0;foreach($standings['drivers'] as $d):$rank++;?><tr class="<?=$rank<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($rank)?></td><td><?=f1_driver_wikipedia_name($d['name'],$wikiLinks)?></td><td><?=e($d['abbreviation']??'–')?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($d['team']))?>"><?=e($d['team'])?></span></td><td><?=e(f1_points($d['points']))?></td><td><?=e($standings['last_race']?f1_points($d['last_points']):'–')?></td></tr><?php endforeach;?>
</tbody></table></div></article>
<article class="card"><h2>🏁 WCC · Constructeurs</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Team</th><th>Totaal</th><th>Laatste GP</th></tr></thead><tbody>
<?php $rank=0;foreach($standings['teams'] as $t):$rank++;?><tr class="<?=$rank<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($rank)?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($t['name']))?>"><?=e($t['name'])?></span></td><td><?=e(f1_points($t['points']))?></td><td><?=e($standings['last_race']?f1_points($t['last_points']):'–')?></td></tr><?php endforeach;?>
</tbody></table></div></article></section>
<?php if($lastClassification):?><section class="section card"><h2>Uitslag laatste GP · <?=e($standings['last_race']['country'])?></h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Nr.</th><th>Coureur</th><th>Afkorting</th><th>Team</th></tr></thead><tbody><?php foreach($lastClassification as $r):$position=$r['finish_position'];?><tr class="<?=$position!==null && (int)$position<=3?'podium-row':''?>"><td class="rank-cell"><?=$position!==null?ranking_position((int)$position):e(strtoupper($r['status']))?></td><td><?=e((string)$r['car_number'])?></td><td><?=f1_driver_wikipedia_name($r['display_name'],$wikiLinks)?></td><td><strong><?=e($r['abbreviation']??'–')?></strong></td><td><?=e($r['team'])?></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
<p class="section muted">Laatste GP omvat de laatst volledig ingevoerde hoofdrace en eventuele sprint van datzelfde weekend. Punten voor onvolledige of toekomstige uitslagen worden niet meegenomen. Bij gelijke punten is het aantal GP-overwinningen de eerste sorteerstap; de verdere officiële countback is nog niet geïmplementeerd.</p>
<?php require __DIR__.'/includes/footer.php'; ?>
