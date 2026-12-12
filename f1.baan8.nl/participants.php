<?php
require __DIR__.'/includes/bootstrap.php';require_login();
// History stays visible here even after its prediction period has closed.
require_once __DIR__.'/includes/prediction_recap.php';
$latestRace=latest_result_race($pdo);
$races=$pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round_number')->fetchAll();
$nextOpenRace=next_predictable_race($races);
$raceId=(int)($_GET['race_id']??($latestRace['id']??($races[0]['id']??0)));
if(!in_array($raceId,array_map(static fn($r)=>(int)$r['id'],$races),true))$raceId=(int)($races[0]['id']??0);
$q=$pdo->prepare('SELECT p.id,p.updated_at,u.username,u.display_name,u.avatar_filename FROM predictions p JOIN users u ON u.id=p.user_id WHERE p.race_id=? AND u.is_active=1 ORDER BY COALESCE(u.display_name,u.username),u.username');
$q->execute([$raceId]);$preds=$q->fetchAll();
$getDrivers=$pdo->prepare('SELECT c.event_type,c.position,c.driver_id AS contestant_id,d.abbreviation AS code FROM prediction_driver_choices c JOIN drivers d ON d.id=c.driver_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$getTeams=$pdo->prepare('SELECT c.event_type,c.position,c.team_id AS contestant_id,t.abbreviation AS code FROM prediction_team_choices c JOIN teams t ON t.id=c.team_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$showLatestPoints=$latestRace && (int)$latestRace['id']===$raceId;
$latestPodiums=$showLatestPoints?race_podiums($pdo,$raceId):[];
$latestRankings=$showLatestPoints?race_prediction_rankings($pdo,$raceId):[];
$latestByPrediction=[];
foreach($latestRankings as $ranking)$latestByPrediction[(int)$ranking['prediction_id']]=$ranking;
$labels=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
$pageTitle='Deelnemers';require __DIR__.'/includes/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">Transparant</span><h1>Voorspellingen <span class="accent">deelnemers</span><?php if($nextOpenRace):?><span class="participants-next-location"><?=e($nextOpenRace['country'])?> · <?=e($nextOpenRace['circuit_name'])?></span><?php endif;?></h1><p>Bekijk wat deelnemers per raceweekend hebben voorspeld, ook na de deadline.</p></div><form class="card"><label for="race_id">Raceweekend</label><select id="race_id" name="race_id" onchange="this.form.submit()"><?php foreach($races as $r):?><option value="<?=$r['id']?>" <?=(int)$r['id']===$raceId?'selected':''?>><?=e((string)$r['round_number'].' · '.$r['country'])?></option><?php endforeach;?></select></form></section>
<section class="section participants-list">
<?php if(!$preds):?><p class="card">Er zijn nog geen voorspellingen voor dit raceweekend.</p><?php endif;?>
<?php foreach($preds as $p):
  $getDrivers->execute([$p['id']]);$drivers=[];
  foreach($getDrivers as $row)$drivers[$row['event_type']][(int)$row['position']]=['name'=>$row['code'],'id'=>(int)$row['contestant_id']];
  $getTeams->execute([$p['id']]);$teams=[];
  foreach($getTeams as $row)$teams[$row['event_type']][(int)$row['position']]=['name'=>$row['code'],'id'=>(int)$row['contestant_id']];
?>
<article class="card participant-card"><h2><img class="avatar" src="<?=e(avatar_url($p['avatar_filename']))?>" alt=""> <?=e($p['display_name']?:$p['username'])?></h2><?php if($showLatestPoints):$ranking=$latestByPrediction[(int)$p['id']]??null;?>
<p><?php if($ranking && (int)$ranking['scored_events']>0):?><span class="badge green">Laatst beschikbare race: <?=e((string)$ranking['points'])?> punten</span><?php else:?><span class="badge">Punten nog niet berekend</span><?php endif;?></p><?php endif;?>
<p class="muted">Bijgewerkt <?=e($p['updated_at'])?></p>
<div class="table-wrap"><table><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
<?php foreach($labels as $event=>$label):if(!isset($drivers[$event]))continue;?><tr><td><?=e($label)?></td><?php for($i=1;$i<=3;$i++):?><?php $pick=$drivers[$event][$i]??null;$podium=$latestPodiums['drivers'][$event]??[];$pts=$showLatestPoints?recap_choice_points($pick['id']??null,$i,$podium,'drivers'):0;$match=$showLatestPoints?scored_prediction_match($pick['id']??null,$i,$podium,'drivers'):'';?>
<td class="<?=e($match==='exact'?'prediction-exact':($match==='top-three'?'prediction-top-three':''))?>"><?=e($pick['name']??'–')?><?php if($pts>0):?> <strong class="recap-choice-points">+<?=$pts?> <?=$pts===1?'punt':'punten'?></strong><?php endif;?></td><?php endfor;?></tr><?php endforeach;?>
<?php foreach(['sprint'=>'Teams Sprint','race'=>'Teams Race'] as $event=>$label):if(!isset($teams[$event]))continue;?><tr><td><?=e($label)?></td><?php for($i=1;$i<=3;$i++):?><?php $pick=$teams[$event][$i]??null;$podium=$latestPodiums['teams'][$event]??[];$pts=$showLatestPoints?recap_choice_points($pick['id']??null,$i,$podium,'teams'):0;$match=$showLatestPoints?scored_prediction_match($pick['id']??null,$i,$podium,'teams'):'';?>
<td class="<?=e($match==='exact'?'prediction-exact':($match==='top-three'?'prediction-top-three':''))?>"><?=e($pick['name']??'–')?><?php if($pts>0):?> <strong class="recap-choice-points">+<?=$pts?> <?=$pts===1?'punt':'punten'?></strong><?php endif;?></td><?php endfor;?></tr><?php endforeach;?>
</tbody></table></div></article>
<?php endforeach;?></section>
<?php require __DIR__.'/includes/footer.php';?>
