<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/admin_testing.php';
require_admin();verify_csrf();require_testing_environment();
$mode=post('mode');$raceId=(int)post('race_id');
try {
    if(!in_array($mode,['reset_predictions','reset_results','dummy_predictions','dummy_scores','dummy_results'],true))throw new RuntimeException('Ongeldige testactie.');
    $pdo->beginTransaction();
    if($mode==='reset_predictions' || $mode==='reset_results'){
        // Global test reset: the selected race is intentionally irrelevant.
        // Require a second explicit mode value as a guard against stale clients.
        if(post('reset_scope')!=='all_weekends')throw new RuntimeException('Bevestig dat alle raceweekenden worden gereset.');
        $pdo->query('SELECT id FROM races WHERE season=2027 ORDER BY round_number FOR UPDATE')->fetchAll();
        $raceId=0;
        if($mode==='reset_predictions'){
            $before=reset_test_predictions($pdo);
            audit($pdo,'test.predictions_reset_all','season',2027,$before,['predictions'=>0,'scores'=>0]);
            $message=$before['predictions'].' voorspellingen en '.$before['scores'].' scores verwijderd uit alle raceweekenden.';
        } else {
            $before=reset_test_results($pdo);
            audit($pdo,'test.results_reset_all','season',2027,$before,['driver_results'=>0,'team_results'=>0,'scores'=>0,'point_factors'=>0]);
            $message='Weekenduitslagen uit alle raceweekenden verwijderd ('.$before['driver_results'].' coureurregels, '.$before['team_results'].' teamregels, '.$before['point_factors'].' puntenfactoren en '.$before['scores'].' scores). Voorspellingen blijven staan.';
        }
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
redirect('../admin.php?tab=testing'.($raceId?'&race_id='.$raceId:''));
