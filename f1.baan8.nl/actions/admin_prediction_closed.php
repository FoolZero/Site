<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$raceId=(int)post('race_id');
$event=(string)post('event');
if(!in_array($event,['sprint_qualifying','sprint','qualifying','race'],true))$event='race';
try {
    $mode=post('mode');
    if(!in_array($mode,['manual','auto'],true))throw new RuntimeException('Ongeldige instelling.');
    $closed=post('closed');
    if($mode==='manual' && !in_array($closed,['0','1'],true))throw new RuntimeException('Ongeldige sluitingsstatus.');
    $value=$mode==='auto'?null:(int)$closed;
    $pdo->beginTransaction();
    $q=$pdo->prepare('SELECT * FROM races WHERE id=? AND season=2027 FOR UPDATE');$q->execute([$raceId]);$before=$q->fetch();
    if(!$before)throw new RuntimeException('Race niet gevonden.');
    $q=$pdo->prepare('UPDATE races SET prediction_closed_override=? WHERE id=?');$q->execute([$value,$raceId]);
    audit($pdo,'predictions.closure','races',$raceId,['override'=>$before['prediction_closed_override']],['override'=>$value]);
    $pdo->commit();flash('success',$value===null?'Automatische sluiting hersteld.':($value?'Voorspellingen afgesloten.':'Voorspellingen handmatig geopend.'));
} catch(Throwable $e) {
    if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());
}
redirect('../admin.php?tab=results&race_id='.$raceId.'&event='.rawurlencode($event));
