<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
try{
    $ids=$pdo->query('SELECT id FROM races WHERE season=2027 ORDER BY round_number')->fetchAll(PDO::FETCH_COLUMN);
    $pdo->beginTransaction();
    foreach($ids as $id)recalculate_scores($pdo,(int)$id);
    audit($pdo,'scores.recalculate_all','races',null,[],['season'=>2027,'races'=>count($ids)]);
    $pdo->commit();
    flash('success','Deelnemerspunten voor '.count($ids).' raceweekenden opnieuw berekend.');
}catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    error_log('Herberekening mislukt: '.$e->getMessage());
    flash('error','De herberekening is niet gelukt. Controleer het serverlogboek.');
}
redirect('../admin.php?tab=results');
