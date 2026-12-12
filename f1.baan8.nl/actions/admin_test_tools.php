<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/admin_testing.php';
require_admin();verify_csrf();require_testing_environment();
$mode=post('mode');$raceId=(int)post('race_id');
try {
    if(!in_array($mode,['reset','dummy_predictions','dummy_scores','dummy_results'],true))throw new RuntimeException('Ongeldige testactie.');
    if($mode==='reset' && !reset_confirmation_valid(post('confirm_one'),post('confirm_two')))
        throw new RuntimeException('Reset geannuleerd: twee keer exact OK! vereist.');
    $pdo->beginTransaction();
    if($mode==='reset'){
        $count=(int)$pdo->query('SELECT COUNT(*) FROM predictions')->fetchColumn();
        $pdo->exec('DELETE FROM participant_scores');
        $pdo->exec('DELETE FROM predictions'); // Cascades to all driver/team choices.
        audit($pdo,'test.predictions_reset','predictions',null,['predictions'=>$count],['predictions'=>0]);
        $message=$count.' voorspellingen en alle deelnemersscores verwijderd.';
    } elseif($mode==='dummy_predictions'){
        $count=create_dummy_predictions($pdo,$raceId);
        audit($pdo,'test.dummy_predictions','races',$raceId,[],['participants'=>$count]);
        $message=$count.' dummy-voorspellingen ingevuld. Bestaande voorspellingen voor deze race zijn overschreven.';
    } elseif($mode==='dummy_scores'){
        $count=create_dummy_scores($pdo,$raceId);
        audit($pdo,'test.dummy_scores','races',$raceId,[],['participants'=>$count]);
        $message=$count.' dummy-scores ingevuld voor de gekozen race.';
    } else {
        // Generate only for the race explicitly chosen on the Testfuncties tab.
        // create_dummy_results validates the season and race inside the transaction.
        $count=create_dummy_results($pdo,$raceId);
        audit($pdo,'test.dummy_results','races',$raceId,[],['events'=>$count]);
        $message=$count.' onderdelen met fictieve testuitslagen gegenereerd voor de geselecteerde race; voorspelscores herberekend.';
    }
    $pdo->commit();flash('success',$message);
} catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());
}
redirect('../admin.php?tab=testing&race_id='.$raceId);
