<?php require __DIR__.'/includes/bootstrap.php';
$pageTitle='Kalender';
$allRaces=$pdo->query("SELECT * FROM races WHERE season=2027 ORDER BY round_number")->fetchAll();
// A race stays upcoming throughout its weekend (including after FP1), until 23:59:59 on its final day.
$nextRace=next_calendar_race($allRaces);
$nextPredictable=next_predictable_race($allRaces);
$races=upcoming_calendar_races($allRaces);
$now=new DateTimeImmutable('now');
require_once __DIR__.'/includes/season_standings.php';
// Results may be entered in test mode before the actual weekend ends.
// Only a closed prediction period with at least one saved result is clickable.
$enteredByRace=[];
foreach(season_entered_results($pdo,2027) as $round)$enteredByRace[(int)$round['race']['id']]=$round;
$viewableRaces=[];
foreach($allRaces as $r)if(race_locked($r) && isset($enteredByRace[(int)$r['id']]))$viewableRaces[(int)$r['id']]=$r;
$completedRaces=array_values(array_filter($allRaces,static fn(array $r):bool=>
    new DateTimeImmutable($r['weekend_end'].' 23:59:59') < $now
));
$selectedCompletedRace=null;
$enteredRound=null;
$requestedRaceId=filter_input(INPUT_GET,'race_id',FILTER_VALIDATE_INT);
if($requestedRaceId && isset($viewableRaces[$requestedRaceId])){
    $selectedCompletedRace=$viewableRaces[$requestedRaceId];
    $enteredRound=$enteredByRace[$requestedRaceId];
}
$resultPointFactors=[];
if($selectedCompletedRace){
    $factorQuery=$pdo->prepare("SELECT event_type,point_factor FROM race_event_factors WHERE race_id=? AND event_type IN ('sprint','race')");
    $factorQuery->execute([(int)$selectedCompletedRace['id']]);
    foreach($factorQuery as $factorRow)$resultPointFactors[$factorRow['event_type']]=(float)$factorRow['point_factor'];
}
require __DIR__.'/includes/header.php'; ?>
<section class="section calendar-intro" id="pagina-boven"><span class="eyebrow">Seizoen 2027</span><h1>Race<span class="accent">kalender</span></h1><p class="muted">Klik op een Grand Prix met ingevoerde uitslagen en een gesloten voorspellingsperiode om de resultaten te bekijken. De eerstvolgende Grand Prix is goud gemarkeerd.</p></section>
<section class="section" aria-labelledby="calendar-title"><h2 id="calendar-title">Aankomende Grands Prix</h2>
<?php if(!$races):?><div class="card"><p>Er zijn geen aankomende races meer in het seizoen 2027.</p></div><?php endif;?>
<div class="grid" id="raceGrid">
<?php foreach($races as $r): $isNext=$nextRace && (int)$r['id']===(int)$nextRace['id']; $hasResults=isset($viewableRaces[(int)$r['id']]); ?>
<article class="card race-card <?=$r['is_sprint']?'sprint':''?> <?=$isNext?'next-race':''?>">
<div class="circuit-hero"><img src="<?=e(circuit_image((int)$r['round_number']))?>" alt="Circuitlayout van <?=e($r['circuit_name'])?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='assets/circuit-unavailable.svg'"></div>
<div class="race-card-info"><span class="eyebrow">Ronde <?=e((string)$r['round_number'])?></span>
<?php if($isNext):?><span class="badge next-race-badge">Eerstvolgende race</span><?php endif; ?>
<h2><?=e($r['country'])?></h2><p><?=e($r['grand_prix_name'])?><br><span class="muted"><?=e($r['circuit_name'])?></span></p>
<p><strong><?=e((new DateTimeImmutable($r['weekend_start']))->format('d'))?>–<?=e((new DateTimeImmutable($r['weekend_end']))->format('d M Y'))?></strong></p>
<?php if($r['is_sprint']):?><span class="badge amber">Sprint</span><?php endif;?>
<?php if($start=race_start_in_netherlands($r)):?><p class="race-start"><strong>Start race:</strong> <time datetime="<?=e((new DateTimeImmutable($r['race_start_at'],new DateTimeZone('Europe/Amsterdam')))->format(DateTimeInterface::ATOM))?>"><?=e($start)?></time> <span class="muted">(Nederlandse tijd)</span></p><?php else:?><p class="race-start muted">Starttijd nog niet bevestigd</p><?php endif;?>
<?php if($nextPredictable && (int)$nextPredictable['id']===(int)$r['id']):?><a class="badge green" href="predictions.php">Voorspellen open →</a><?php else:?><span class="badge red"><?=race_locked($r)?'Voorspellen gesloten':'Nog niet beschikbaar voor voorspellen'?></span><?php endif; ?>
<?php if($hasResults):?><p><a class="button calendar-view-results" href="calendar.php?race_id=<?=(int)$r['id']?>#calendar-results" aria-label="Bekijk uitslagen <?=e($r['grand_prix_name'])?>">Bekijk uitslagen →</a></p><?php endif;?>
</div></article><?php endforeach; ?>
</div></section>
<section class="section card calendar-completed" aria-labelledby="completed-races-title">
<h2 id="completed-races-title">Afgeronde Grands Prix</h2>
<?php if(!$completedRaces):?><p class="muted">Er zijn nog geen afgeronde raceweekenden in 2027.</p>
<?php else:?>
<div class="grid completed-race-grid">
<?php foreach($completedRaces as $r):$hasResults=isset($viewableRaces[(int)$r['id']]);?>
<article class="card completed-race-card"><span class="eyebrow">Ronde <?=e((string)$r['round_number'])?></span><h3><?=e($r['grand_prix_name'])?></h3>
<?php if($hasResults):?><a class="button calendar-view-results" href="calendar.php?race_id=<?=(int)$r['id']?>#calendar-results">Bekijk uitslagen →</a><?php else:?><span class="muted"><?=race_locked($r)?'Nog geen uitslagen ingevoerd':'Voorspellingsperiode nog open'?></span><?php endif;?></article>
<?php endforeach;?></div>
<?php if($viewableRaces):?>
<form method="get" action="calendar.php#calendar-results" class="completed-race-select">
<label for="race_id">Selecteer een race met opgeslagen uitslagen en gesloten voorspellingen</label>
<select id="race_id" name="race_id" required><option value="">Kies een Grand Prix</option>
<?php foreach($viewableRaces as $r):?><option value="<?=e((string)$r['id'])?>" <?=$selectedCompletedRace && (int)$selectedCompletedRace['id']===(int)$r['id']?'selected':''?>>Ronde <?=e((string)$r['round_number'])?> · <?=e($r['grand_prix_name'])?></option><?php endforeach;?>
</select><button type="submit">Toon uitslagen</button></form>
<?php endif;?>
<?php endif;?>
<?php if($selectedCompletedRace):?>
<div class="calendar-race-detail" id="calendar-results" tabindex="-1"><h3>Ronde <?=e((string)$selectedCompletedRace['round_number'])?> · <?=e($selectedCompletedRace['grand_prix_name'])?></h3>
<p class="muted">Opgeslagen uitslagen voor dit raceweekend. Ingevoerde testgegevens zijn niet noodzakelijk officiële resultaten.</p>
<?php $defaultOpenEvent=isset($enteredRound['events']['race'])?'race':(isset($enteredRound['events']['qualifying'])?'qualifying':array_key_first($enteredRound['events'])); ?>
<?php foreach(['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'] as $event=>$label):
    if(!isset($enteredRound['events'][$event]))continue;
    $part=$enteredRound['events'][$event];?>
<details class="season-event-results" <?=$event===$defaultOpenEvent?'open':''?>>
<summary><?=e($label)?> <span class="badge <?=$part['complete']?'green':'amber'?>"><?=$part['complete']?'Volledig ingevoerd':'Onvolledig ingevoerd'?></span></summary>
<?php $isPointsEvent=in_array($event,['sprint','race'],true); ?>
<div class="table-wrap"><table><thead><tr><th>Pos.</th><th>Coureur</th><th>Constructeur</th><?php if($isPointsEvent):?><th>Punten</th><?php endif;?></tr></thead><tbody>
<?php foreach($part['rows'] as $row):$classified=$row['status']==='classified';
    $points=($isPointsEvent && $part['complete'] && $classified && $row['finish_position']!==null)
        ? f1_event_driver_points($event,(int)$row['finish_position'],$resultPointFactors[$event]??1.0)
        : null;
    // Incomplete events do not award championship points; completed non-finishers get zero.
    if($isPointsEvent && $part['complete'] && $points===null)$points=0.0;
?>
<tr><td><?=$classified && $row['finish_position']!==null?ranking_position((int)$row['finish_position']):'–'?></td><td><abbr title="<?=e($row['display_name'])?>"><?=e($row['abbreviation']??'–')?></abbr></td><td><span class="team-name" style="--team-color:<?=e(f1_team_color($row['team']))?>"><abbr title="<?=e($row['team'])?>"><?=e(f1_constructor_code($row['team_abbreviation']??null,$row['team']))?></abbr></span></td><?php if($isPointsEvent):?><td><?=e(f1_points($points))?></td><?php endif;?></tr>
<?php endforeach;?></tbody></table></div></details>
<?php endforeach;?></div>
<?php endif;?>
</section>
<div class="calendar-back-to-top"><a class="button" href="#pagina-boven">↑ Terug naar boven</a></div>
<?php require __DIR__.'/includes/footer.php'; ?>
