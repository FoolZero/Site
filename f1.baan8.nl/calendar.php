<?php require __DIR__.'/includes/bootstrap.php';
$pageTitle='Kalender';
$allRaces=$pdo->query("SELECT * FROM races WHERE season=2027 ORDER BY round_number")->fetchAll();
// A race stays upcoming throughout its weekend (including after FP1), until 23:59:59 on its final day.
$nextRace=next_calendar_race($allRaces);
$nextPredictable=next_predictable_race($allRaces);
$races=upcoming_calendar_races($allRaces);
require __DIR__.'/includes/header.php'; ?>
<section class="section calendar-intro"><span class="eyebrow">Seizoen 2027</span><h1>Race<span class="accent">kalender</span></h1><p class="muted">Alleen aankomende races. De eerstvolgende Grand Prix is goud gemarkeerd.</p></section>
<section class="section" aria-labelledby="calendar-title"><h2 id="calendar-title">Aankomende Grands Prix</h2>
<?php if(!$races):?><div class="card"><p>Er zijn geen aankomende races meer in het seizoen 2027.</p></div><?php endif;?>
<div class="grid" id="raceGrid">
<?php foreach($races as $r): $isNext=$nextRace && (int)$r['id']===(int)$nextRace['id']; ?>
<article class="card race-card <?=$r['is_sprint']?'sprint':''?> <?=$isNext?'next-race':''?>">
<div class="circuit-hero"><img src="<?=e(circuit_image((int)$r['round_number']))?>" alt="Circuitlayout van <?=e($r['circuit_name'])?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='assets/circuit-unavailable.svg'"></div>
<div class="race-card-info"><span class="eyebrow">Ronde <?=e((string)$r['round_number'])?></span>
<?php if($isNext):?><span class="badge next-race-badge">Eerstvolgende race</span><?php endif; ?>
<h2><?=e($r['country'])?></h2><p><?=e($r['grand_prix_name'])?><br><span class="muted"><?=e($r['circuit_name'])?></span></p>
<p><strong><?=e((new DateTimeImmutable($r['weekend_start']))->format('d'))?>–<?=e((new DateTimeImmutable($r['weekend_end']))->format('d M Y'))?></strong></p>
<?php if($r['is_sprint']):?><span class="badge amber">Sprint</span><?php endif;?>
<?php if($start=race_start_in_netherlands($r)):?><p class="race-start"><strong>Start race:</strong> <time datetime="<?=e((new DateTimeImmutable($r['race_start_at'],new DateTimeZone('Europe/Amsterdam')))->format(DateTimeInterface::ATOM))?>"><?=e($start)?></time> <span class="muted">(Nederlandse tijd)</span></p><?php else:?><p class="race-start muted">Starttijd nog niet bevestigd</p><?php endif;?>
<?php if($nextPredictable && (int)$nextPredictable['id']===(int)$r['id']):?><a class="badge green" href="predictions.php">Voorspellen open →</a><?php else:?><span class="badge red"><?=race_locked($r)?'Voorspellen gesloten':'Nog niet beschikbaar voor voorspellen'?></span><?php endif; ?>
</div></article><?php endforeach; ?>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
