<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_once dirname(__DIR__).'/includes/admin_testing.php';
require_admin();verify_csrf();require_testing_environment();
$mode=post('mode');$raceId=(int)post('race_id');
try {
    if(!in_array($mode,['reset_predictions','reset_results','dummy_predictions','dummy_scores','dummy_results'],true))throw new RuntimeException('Ongeldige testactie.');
    $pdo->beginTransaction();
    if($mode==='reset_predictions' || $mode==='reset_results'){
        // Ignore any selected/posted race for a reset. The target is always the
        // earliest open prediction period, checked again on the server.
        $race=next_open_test_race($pdo);$raceId=(int)$race['id'];
        if($mode==='reset_predictions'){
            $before=reset_test_predictions($pdo,$raceId);
            audit($pdo,'test.predictions_reset','races',$raceId,$before,['predictions'=>0,'scores'=>0]);
            $message=$before['predictions'].' voorspellingen en '.$before['scores'].' scores verwijderd voor '.$race['grand_prix_name'].'. Andere races zijn niet gewijzigd.';
        } else {
            $before=reset_test_results($pdo,$raceId);
            audit($pdo,'test.results_reset','races',$raceId,$before,['driver_results'=>0,'team_results'=>0,'scores'=>0]);
            $message='Uitslagen voor '.$race['grand_prix_name'].' verwijderd ('.$before['driver_results'].' coureurregels, '.$before['team_results'].' teamregels en '.$before['scores'].' scores). Voorspellingen blijven staan.';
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
redirect('../admin.php?tab=testing&race_id='.$raceId);
