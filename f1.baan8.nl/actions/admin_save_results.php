<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$raceId=(int)post('race_id');$event=post('event');
$back='../admin.php?tab=results&race_id='.$raceId.'&event='.rawurlencode($event);
try {
    $q=$pdo->prepare('SELECT d.id FROM drivers d JOIN driver_season_entries e ON e.driver_id=d.id JOIN races r ON r.season=e.season WHERE r.id=?');
    $q->execute([$raceId]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
    if(!$ids) throw new RuntimeException('Race of coureurs niet gevonden.');
    $aiSource=null;
    if(post('ai_confirm')==='1'){
        $preview=$_SESSION['f1_ai_preview']??null;
        if(!$preview || $preview['race_id']!==$raceId || $preview['event']!==$event || time()-$preview['generated']>1800)
            throw new RuntimeException('Het AI-voorstel is verlopen of gewijzigd. Haal resultaten opnieuw op.');
        $aiSource=$preview['source'];
    }
    $pdo->beginTransaction();
    if(in_array($event,['race','sprint'],true)){
        $factor=post('point_factor','1');
        if(!in_array($factor,['1','0.5','0'],true)) throw new RuntimeException('Ongeldige puntenfactor.');
        $pdo->prepare('INSERT INTO race_event_factors(race_id,event_type,point_factor) VALUES(?,?,?) ON DUPLICATE KEY UPDATE point_factor=VALUES(point_factor)')->execute([$raceId,$event,$factor]);
    }
    persist_race_results($pdo,$raceId,$event,$_POST['result']??[],$ids,$aiSource?'results.ai_confirmed':'results.update');
    if($aiSource) audit($pdo,'results.ai_source','races',$raceId,[],['event'=>$event,'source'=>$aiSource]);
    recalculate_scores($pdo,$raceId);
    $pdo->commit();
    unset($_SESSION['f1_ai_preview']);
    flash('success','Uitslag gecontroleerd. Constructeursklassement en deelnemerspunten zijn herberekend.');
} catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    error_log('Resultaten opslaan: '.$e->getMessage());
    flash('error',$e->getMessage());
}
redirect($back);
