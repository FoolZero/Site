<?php
require __DIR__.'/includes/bootstrap.php';require_login();
// History stays visible here even after its prediction period has closed.
$races=$pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round_number')->fetchAll();
$raceId=(int)($_GET['race_id']??($races[0]['id']??0));
if(!in_array($raceId,array_map(static fn($r)=>(int)$r['id'],$races),true))$raceId=(int)($races[0]['id']??0);
$q=$pdo->prepare('SELECT p.id,p.updated_at,u.username,u.display_name,u.avatar_filename FROM predictions p JOIN users u ON u.id=p.user_id WHERE p.race_id=? AND u.is_active=1 ORDER BY COALESCE(u.display_name,u.username),u.username');
$q->execute([$raceId]);$preds=$q->fetchAll();
$getDrivers=$pdo->prepare('SELECT c.event_type,c.position,d.display_name FROM prediction_driver_choices c JOIN drivers d ON d.id=c.driver_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$getTeams=$pdo->prepare('SELECT c.event_type,c.position,t.name FROM prediction_team_choices c JOIN teams t ON t.id=c.team_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$labels=['sprint_qualifying'=>'Sprintkwalificatie','sprint'=>'Sprintrace','qualifying'=>'Kwalificatie','race'=>'Race'];
$pageTitle='Deelnemers';require __DIR__.'/includes/header.php';
?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">Transparant</span><h1>Voorspellingen <span class="accent">deelnemers</span></h1><p>Bekijk wat deelnemers per raceweekend hebben voorspeld, ook na de deadline.</p></div><form class="card"><label for="race_id">Raceweekend</label><select id="race_id" name="race_id" onchange="this.form.submit()"><?php foreach($races as $r):?><option value="<?=$r['id']?>" <?=(int)$r['id']===$raceId?'selected':''?>><?=e((string)$r['round_number'].' · '.$r['country'])?></option><?php endforeach;?></select></form></section>
<section class="section participants-list">
<?php if(!$preds):?><p class="card">Er zijn nog geen voorspellingen voor dit raceweekend.</p><?php endif;?>
<?php foreach($preds as $p):
  $getDrivers->execute([$p['id']]);$drivers=[];
  foreach($getDrivers as $row)$drivers[$row['event_type']][(int)$row['position']]=$row['display_name'];
  $getTeams->execute([$p['id']]);$teams=[];
  foreach($getTeams as $row)$teams[$row['event_type']][(int)$row['position']]=$row['name'];
?>
<article class="card participant-card"><h2><img class="avatar" src="<?=e(avatar_url($p['avatar_filename']))?>" alt=""> <?=e($p['display_name']?:$p['username'])?></h2><p class="muted">Bijgewerkt <?=e($p['updated_at'])?></p>
<div class="table-wrap"><table><thead><tr><th>Onderdeel</th><th>P1</th><th>P2</th><th>P3</th></tr></thead><tbody>
<?php foreach($labels as $event=>$label):if(!isset($drivers[$event]))continue;?><tr><td><?=e($label)?></td><?php for($i=1;$i<=3;$i++):?><td><?=e($drivers[$event][$i]??'–')?></td><?php endfor;?></tr><?php endforeach;?>
<?php foreach(['sprint'=>'Teams Sprint','race'=>'Teams Race'] as $event=>$label):if(!isset($teams[$event]))continue;?><tr><td><?=e($label)?></td><?php for($i=1;$i<=3;$i++):?><td><?=e($teams[$event][$i]??'–')?></td><?php endfor;?></tr><?php endforeach;?>
</tbody></table></div></article>
<?php endforeach;?></section>
<?php require __DIR__.'/includes/footer.php';?>
