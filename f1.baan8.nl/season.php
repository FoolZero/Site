<?php
require __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/season_standings.php';
require_once __DIR__.'/includes/wikipedia.php';
$season=2027;
$standings=season_championship($pdo,$season);
$enteredResults=season_entered_results($pdo,$season);
$names=array_column($standings['drivers'],'name');
foreach($enteredResults as $round)foreach($round['events'] as $part)
    foreach($part['rows'] as $row)$names[]=$row['display_name'];
$wikiLinks=f1_wikipedia_driver_links(array_unique($names));
$eventNames=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
$pageTitle='Seizoen '.$season;
require __DIR__.'/includes/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">Formule 1 · <?=$season?></span><h1>Seizoen <span class="accent"><?=$season?></span></h1>
<p>WDC- en WCC-klassement op basis van de opgeslagen race- en sprintuitslagen. Volledig ingevoerde uitslagen tellen direct mee, ook als het raceweekend nog niet is afgelopen.</p>
<?php if($standings['last_race']):?><p class="badge green">Laatst verwerkt: <?=e($standings['last_race']['country'])?> · ronde <?=e((string)$standings['last_race']['round_number'])?></p>
<?php else:?><p class="badge amber">Er zijn nog geen volledig ingevoerde race- of sprintuitslagen die punten opleveren.</p><?php endif;?></div></section>
<section class="section grid season-standings">
<article class="card"><h2>🏎 WDC · Coureurs</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Coureur</th><th>Afk.</th><th>Team</th><th>Totaal</th><th>Laatste ronde</th></tr></thead><tbody>
<?php $rank=0;foreach($standings['drivers'] as $d):$rank++;?><tr class="<?=$rank<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($rank)?></td><td><?=f1_driver_wikipedia_name($d['name'],$wikiLinks)?></td><td><?=e($d['abbreviation']??'–')?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($d['team']))?>"><?=e($d['team'])?></span></td><td><?=e(f1_points($d['points']))?></td><td><?=e($standings['last_race']?f1_points($d['last_points']):'–')?></td></tr><?php endforeach;?>
</tbody></table></div></article>
<article class="card"><h2>🏁 WCC · Constructeurs</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Team</th><th>Afk.</th><th>Totaal</th><th>Laatste ronde</th></tr></thead><tbody>
<?php $rank=0;foreach($standings['teams'] as $t):$rank++;?><tr class="<?=$rank<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($rank)?></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($t['name']))?>"><?=e($t['name'])?></span></td><td><abbr title="<?=e($t['name'])?>"><?=e(f1_constructor_code($t['abbreviation']??null,$t['name']))?></abbr></td><td><?=e(f1_points($t['points']))?></td><td><?=e($standings['last_race']?f1_points($t['last_points']):'–')?></td></tr><?php endforeach;?>
</tbody></table></div></article></section>
<section class="section card"><h2>Ingevoerde uitslagen · <?=$season?></h2>
<p class="muted">Alle opgeslagen resultaten van dit seizoen, ook van sprintkwalificaties en kwalificaties. Een onvolledige uitslag is zichtbaar, maar levert nog geen kampioenschapspunten op. Ook vooruit ingevoerde uitslagen tellen mee zodra een race- of sprintuitslag volledig is; dit betekent niet dat de wedstrijd officieel is verreden.</p>
<?php if(!$enteredResults):?><p class="badge amber">Voor dit seizoen zijn nog geen uitslagen ingevoerd.</p><?php endif;?>
<?php $firstEnteredRound=true;foreach($enteredResults as $round):$r=$round['race'];?>
<div class="season-race-results"><h3>Ronde <?=e((string)$r['round_number'])?> · <?=e($r['country'])?></h3>
<?php foreach($eventNames as $event=>$label):if(!isset($round['events'][$event]))continue;
$part=$round['events'][$event];$rows=$part['rows'];$isComplete=$part['complete'];?>
<details class="season-event-results" <?=$firstEnteredRound?'open':''?>>
<summary><?=e($label)?> <span class="badge <?=$isComplete?'green':'amber'?>"><?=$isComplete?'Volledig ingevoerd':'Onvolledig ingevoerd'?></span> <span class="muted">· <?=count($rows)?> coureurs</span></summary>
<div class="table-wrap"><table><thead><tr><th class="rank-cell">Pos.</th><th>Nr.</th><th>Coureur</th><th>Constructeur</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $row):$position=$row['finish_position'];$classified=$row['status']==='classified';?>
<tr class="<?=$classified && $position!==null && (int)$position<=3?'podium-row':''?>"><td class="rank-cell"><?=$classified && $position!==null?ranking_position((int)$position):'–'?></td><td><?=e((string)$row['car_number'])?></td><td><abbr title="<?=e($row['display_name'])?>"><?=e($row['abbreviation']??'–')?></abbr></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($row['team']))?>"><abbr title="<?=e($row['team'])?>"><?=e(f1_constructor_code($row['team_abbreviation']??null,$row['team']))?></abbr></span></td><td><?=e($classified?'Geklasseerd':strtoupper($row['status']))?></td></tr>
<?php endforeach;?></tbody></table></div></details>
<?php endforeach;?></div>
<?php $firstEnteredRound=false;endforeach;?></section>
<p class="section muted">Kampioenschapspunten zijn gebaseerd op volledig ingevoerde hoofdraces en sprintraces, inclusief ingestelde puntenfactor. Kwalificaties worden getoond maar leveren geen WDC-/WCC-punten op. Bij gelijke punten is het aantal GP-overwinningen de eerste sorteerstap; de verdere officiële countback is nog niet geïmplementeerd.</p>
<?php require __DIR__.'/includes/footer.php'; ?>
