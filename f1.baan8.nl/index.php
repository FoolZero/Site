<?php require __DIR__.'/includes/bootstrap.php';
$pageTitle='Home';
$races=$pdo->query("SELECT * FROM races WHERE season=2027 ORDER BY round_number")->fetchAll();
$next=null;foreach($races as $r)if(!race_locked($r)){$next=$r;break;}
require_once __DIR__.'/includes/prediction_recap.php';
$recapRace=latest_result_race($pdo);
if($recapRace){$recapPodiums=race_podiums($pdo,(int)$recapRace['id']);$recapRankings=race_prediction_rankings($pdo,(int)$recapRace['id']);}
require __DIR__.'/includes/header.php'; ?>
<section class="hero home-hero"><div class="hero-copy"><span class="eyebrow">FIA Formula One World Championship</span><h1>Race naar de <span class="accent">top</span></h1><p>Voorspel per weekend de top drie van Sprintkwalificatie, Sprint, Kwalificatie en Race. Verdien punten en pak de leiding in het klassement en treedt in de voetsporen van de winnaar van vorig jaar.</p><p>Lukt het JIA-President Jack om zijn titel te prolongeren?</p><?php if($next): ?><p class="muted">Eerstvolgende open race · <?=e($next['country'])?></p><?php if((new DateTimeImmutable(prediction_cutoff($next)))>new DateTimeImmutable('now')):?><div class="countdown" data-countdown="<?=e((new DateTimeImmutable(prediction_cutoff($next)))->format(DateTimeInterface::ATOM))?>"></div><?php else:?><p>Voorspellingen handmatig geopend door de administrator.</p><?php endif;endif; ?></div><div class="stat-card card"><div class="stat"><strong><?=count($races)?></strong><span class="muted">Grands Prix</span></div><div class="stat"><strong><?=count(array_filter($races,fn($r)=>(bool)$r['is_sprint']))?></strong><span class="muted">Sprintweekenden</span></div><div class="stat"><strong>1950–2026</strong><span class="muted">Historische F1-standen</span></div></div></section>
<section class="section card home-calendar-link"><h2>Racekalender 2027</h2><p>Bekijk alle aankomende Grands Prix, circuitlayouts en raceweekenden.</p><a class="button" href="calendar.php">Bekijk de kalender →</a></section>
<section class="section card previous-standings" aria-labelledby="previous-standings-title"><span class="eyebrow">Voorspellingen · seizoen 2026</span><h2 id="previous-standings-title">Eindstand van vorig jaar</h2><div class="table-wrap"><table><thead><tr><th scope="col" class="rank-cell">Positie</th><th scope="col">Deelnemer</th><th scope="col">Punten</th></tr></thead><tbody>
<?php $place=0; foreach(['Jack'=>149,'Jeroen'=>143,'Ron'=>124,'Tijmen'=>105,'Martijn'=>104,'Sebastiaan'=>101,'Marco'=>100,'Wouter'=>95,'Jacco'=>93,'Larissa'=>85,'Emile'=>78,'Hans'=>36] as $name=>$points): $place++; ?><tr class="<?=$place<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($place)?></td><td><?=e($name)?></td><td><strong><?=$points?></strong></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php if($recapRace && user()):require __DIR__.'/includes/prediction_recap_view.php';endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
