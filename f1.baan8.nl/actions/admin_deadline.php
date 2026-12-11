<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$raceId=(int)post('race_id');
try{
    $fp1=trim(post('fp1_start_at'));$override=trim(post('deadline_override_at'));
    foreach(['FP1'=>$fp1,'override'=>$override] as $name=>$value){
        if($value==='')continue;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone(date_default_timezone_get()));
        if(!$d || $d->format('Y-m-d\TH:i')!==$value)throw new RuntimeException('Ongeldige tijd voor '.$name.'.');
    }
    $normalize=static fn($value)=>$value===''?null:str_replace('T',' ',$value).':00';
    $pdo->beginTransaction();
    $q=$pdo->prepare('SELECT * FROM races WHERE id=? FOR UPDATE');$q->execute([$raceId]);$before=$q->fetch();
    if(!$before)throw new RuntimeException('Race niet gevonden.');
    $q=$pdo->prepare('UPDATE races SET fp1_start_at=?,deadline_override_at=? WHERE id=?');
    $q->execute([$normalize($fp1),$normalize($override),$raceId]);
    audit($pdo,'predictions.deadline','races',$raceId,['fp1'=>$before['fp1_start_at'],'override'=>$before['deadline_override_at']],['fp1'=>$fp1,'override'=>$override]);
    $pdo->commit();flash('success','FP1 en/of voorspeldeadline bijgewerkt.');
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}
redirect('../admin.php?tab=results&race_id='.$raceId);
