<?php
/**
 * Prediction matrix reused below the leaderboard and on the prediction form.
 * Only the leaderboard shows calculated points; the prediction form shows choices alone.
 * Required: $participantRace (a race row).
 * Optional: $participantPickerRaces (leaderboard only), $participantShowPoints (default true).
 */
require_once __DIR__.'/prediction_recap.php';
$participantRaceId=(int)$participantRace['id'];
$participantOwnId=(int)user()['id'];
$participantHasResults=($participantShowPoints??true) && race_locked($participantRace);
$participantPodiums=$participantHasResults?race_podiums($pdo,$participantRaceId):[];
$participantScores=[];
if($participantHasResults){
    foreach(race_prediction_rankings($pdo,$participantRaceId) as $row)
        $participantScores[(int)$row['prediction_id']]=$row;
}
$q=$pdo->prepare('SELECT u.id AS participant_user_id,u.username,u.display_name,u.avatar_filename,p.id AS prediction_id,p.updated_at FROM users u LEFT JOIN predictions p ON p.user_id=u.id AND p.race_id=? WHERE u.is_active=1 ORDER BY CASE WHEN u.id=? THEN 0 ELSE 1 END, COALESCE(u.display_name,u.username),u.username');
$q->execute([$participantRaceId,$participantOwnId]);
$participantRows=$q->fetchAll();
$participantLabels=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
?>
<section class="section participant-predictions" id="participant-predictions" aria-labelledby="participant-predictions-title">
<h2 id="participant-predictions-title">Voorspellingen deelnemers · <?=e($participantRace['country'])?></h2>
<p class="muted">Ronde <?=e((string)$participantRace['round_number'])?> · <?=e($participantRace['grand_prix_name'])?>. Open de naam van een deelnemer om de voorspelling te bekijken.</p>
<?php if(!empty($participantPickerRaces)):?>
<form method="get" action="leaderboard.php" class="card participant-race-picker">
<label for="predictions_race_id">Voorspellingen per raceweekend</label>
<select id="predictions_race_id" name="predictions_race_id" onchange="this.form.submit()">
<?php foreach($participantPickerRaces as $candidate):?><option value="<?=(int)$candidate['id']?>" <?=(int)$candidate['id']===$participantRaceId?'selected':''?>><?=e((string)$candidate['round_number'].' · '.$candidate['country'])?></option><?php endforeach;?>
</select><noscript><button type="submit">Toon voorspellingen</button></noscript></form>
<?php endif;?>
<div class="participants-list">
<?php if(!$participantRows):?><p class="card">Er zijn geen actieve deelnemers.</p><?php endif;?>
<?php foreach($participantRows as $person):
  $predictionId=(int)($person['prediction_id']??0);
  $choices=$predictionId?prediction_choices($pdo,$predictionId):['drivers'=>[],'teams'=>[]];
  $ranking=$predictionId?($participantScores[$predictionId]??null):null;
?>
<details class="card participant-card" <?=(int)$person['participant_user_id']===$participantOwnId?'open':''?>>
<summary class="participant-summary"><span class="participant-identity"><img class="avatar" src="<?=e(avatar_url($person['avatar_filename']))?>" alt=""><span><?=e($person['display_name']?:$person['username'])?></span><?php if((int)$person['participant_user_id']===$participantOwnId):?><span class="badge green">Jij</span><?php endif;?></span><span class="participant-chevron" aria-hidden="true">▾</span></summary>
<div class="participant-content">
<?php if(!$predictionId):?><p class="muted">Nog geen voorspelling voor dit raceweekend.</p><?php else:?>
<?php if($participantHasResults && $ranking):?><p><span class="badge <?=((int)$ranking['scored_events']>0)?'green':''?>"><?=((int)$ranking['scored_events']>0)?e((string)$ranking['points']).' punten':'Punten nog niet berekend'?></span></p><?php endif;?>
<p class="muted">Bijgewerkt <?=e($person['updated_at'])?></p>
<div class="table-wrap"><table class="prediction-matrix"><colgroup><col><col><col><col></colgroup><thead><tr><th scope="col">Onderdeel</th><th scope="col">P1</th><th scope="col">P2</th><th scope="col">P3</th></tr></thead><tbody>
<?php foreach($participantLabels as $event=>$label):if(str_starts_with($event,'sprint') && !(bool)$participantRace['is_sprint'])continue;
$podium=$participantPodiums['drivers'][$event]??[];?><tr><th scope="row"><?=e($label)?></th>
<?php for($i=1;$i<=3;$i++):$picked=$choices['drivers'][$event][$i]??null;
$match=$participantHasResults?scored_prediction_match($picked['id']??null,$i,$podium,'drivers'):'';
$points=$participantHasResults?recap_choice_points($picked['id']??null,$i,$podium,'drivers'):0;?>
<td class="<?=e($match==='exact'?'prediction-exact':($match==='top-three'?'prediction-top-three':''))?>"><?=e($picked['name']??'–')?><?php if($points>0):?><strong class="recap-choice-points">+<?=$points?></strong><?php endif;?></td>
<?php endfor;?></tr><?php endforeach;?>
<?php foreach(['sprint'=>'Teams Sprint','race'=>'Teams Race'] as $event=>$label):if($event==='sprint' && !(bool)$participantRace['is_sprint'])continue;
$podium=$participantPodiums['teams'][$event]??[];?><tr><th scope="row"><?=e($label)?></th>
<?php for($i=1;$i<=3;$i++):$picked=$choices['teams'][$event][$i]??null;
$match=$participantHasResults?scored_prediction_match($picked['id']??null,$i,$podium,'teams'):'';
$points=$participantHasResults?recap_choice_points($picked['id']??null,$i,$podium,'teams'):0;?>
<td class="<?=e($match==='exact'?'prediction-exact':'')?>"><?=e($picked['name']??'–')?><?php if($points>0):?><strong class="recap-choice-points">+<?=$points?></strong><?php endif;?></td>
<?php endfor;?></tr><?php endforeach;?>
</tbody></table></div><?php endif;?></div></details>
<?php endforeach;?></div></section>
