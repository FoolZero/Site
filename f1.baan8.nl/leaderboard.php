<?php
require __DIR__.'/includes/bootstrap.php';require_login();
require_once __DIR__.'/includes/prediction_recap.php';
$races=$pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round_number')->fetchAll();
$validRaceIds=array_map(static fn($r)=>(int)$r['id'],$races);
$raceId=(int)($_GET['race_id']??0);
if($raceId && !in_array($raceId,$validRaceIds,true))$raceId=0;
if($raceId){
    $q=$pdo->prepare('SELECT u.id,u.username,u.display_name,u.avatar_filename,COALESCE(SUM(s.points),0) points FROM users u LEFT JOIN participant_scores s ON s.user_id=u.id AND s.race_id=? WHERE u.is_active=1 GROUP BY u.id ORDER BY points DESC,u.username');
    $q->execute([$raceId]);
}else{
    $q=$pdo->query('SELECT u.id,u.username,u.display_name,u.avatar_filename,COALESCE(SUM(s.points),0) points FROM users u LEFT JOIN participant_scores s ON s.user_id=u.id WHERE u.is_active=1 GROUP BY u.id ORDER BY points DESC,u.username');
}
$rows=$q->fetchAll();
$nextOpenRace=next_predictable_race($races);
$participantRace=$nextOpenRace??($races?end($races):null);
$requestedParticipantId=(int)($_GET['predictions_race_id']??0);
if(in_array($requestedParticipantId,$validRaceIds,true)){
    foreach($races as $r)if((int)$r['id']===$requestedParticipantId){$participantRace=$r;break;}
}
$participantPickerRaces=$races;
$recapRace=latest_closed_result_race($pdo,$races);
if($recapRace){$recapPodiums=race_podiums($pdo,(int)$recapRace['id']);$recapRankings=race_prediction_rankings($pdo,(int)$recapRace['id']);}
$pageTitle='Ranglijst';require __DIR__.'/includes/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">Klassement</span><h1>Wie staat <span class="accent">bovenaan?</span></h1></div><form class="card" method="get" action="leaderboard.php"><label for="standings_race_id">Overzicht</label><select id="standings_race_id" name="race_id" onchange="this.form.submit()"><option value="0">Gehele seizoen</option><?php foreach($races as $r):?><option value="<?=$r['id']?>" <?=$r['id']===$raceId?'selected':''?>><?=$r['round_number']?> · <?=e($r['country'])?></option><?php endforeach;?></select></form></section>
<section class="section card"><h2>Ranglijst</h2><div class="table-wrap"><table><thead><tr><th class="rank-cell">#</th><th>Deelnemer</th><th>Punten</th></tr></thead><tbody><?php $rank=0;foreach($rows as $r):$rank++;?><tr class="<?=$rank<=3?'podium-row':''?>"><td class="rank-cell"><?=ranking_position($rank)?></td><td><img class="avatar" src="<?=e(avatar_url($r['avatar_filename']))?>" alt=""> <?=e($r['display_name']?:$r['username'])?></td><td><strong><?=$r['points']?></strong></td></tr><?php endforeach;?></tbody></table></div></section>
<?php if($recapRace):require __DIR__.'/includes/prediction_recap_view.php';else:?>
<section class="section card"><h2>Voorspellingen laatst afgesloten race</h2><p class="muted">Er is nog geen afgesloten raceweekend.</p></section>
<?php endif;?>
<?php if($participantRace)require __DIR__.'/includes/participant_predictions_view.php';?>
<?php require __DIR__.'/includes/footer.php';?>
