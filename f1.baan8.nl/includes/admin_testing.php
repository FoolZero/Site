<?php
declare(strict_types=1);
function testing_enabled(): bool {
    return ($GLOBALS['config']['testing']['enabled']??false)===true;
}
function require_testing_environment(): void {
    if (!testing_enabled()) {http_response_code(403);exit('Testfuncties zijn uitgeschakeld.');}
}
/** Only the first race whose prediction period is still open may be reset.
 * Resolve under row locks in the same transaction as the deletion: the race
 * picker is intentionally not authoritative for destructive test actions.
 */
function next_open_test_race(PDO $pdo): array {
    $races=$pdo->query('SELECT * FROM races WHERE season=2027 ORDER BY round_number FOR UPDATE')->fetchAll();
    $race=next_predictable_race($races);
    if(!$race)throw new RuntimeException('Er is geen race met een open voorspellingsperiode om te resetten.');
    return $race;
}

/** Reset predictions for every 2027 race weekend; point scores are prediction-derived. */
function reset_test_predictions(PDO $pdo): array {
    $target='race_id IN (SELECT id FROM races WHERE season=2027)';
    $predictions=(int)$pdo->query('SELECT COUNT(*) FROM predictions WHERE '.$target)->fetchColumn();
    $scores=(int)$pdo->query('SELECT COUNT(*) FROM participant_scores WHERE '.$target)->fetchColumn();
    $pdo->exec('DELETE FROM participant_scores WHERE '.$target);
    // Child choices are removed by the prediction foreign-key cascades.
    $pdo->exec('DELETE FROM predictions WHERE '.$target);
    return ['predictions'=>$predictions,'scores'=>$scores];
}

/** Reset classifications for all 2027 weekends, but preserve every prediction. */
function reset_test_results(PDO $pdo): array {
    $target='race_id IN (SELECT id FROM races WHERE season=2027)';
    $results=(int)$pdo->query('SELECT COUNT(*) FROM race_results WHERE '.$target)->fetchColumn();
    $teams=(int)$pdo->query('SELECT COUNT(*) FROM team_event_results WHERE '.$target)->fetchColumn();
    $scores=(int)$pdo->query('SELECT COUNT(*) FROM participant_scores WHERE '.$target)->fetchColumn();
    $factors=(int)$pdo->query('SELECT COUNT(*) FROM race_event_factors WHERE '.$target)->fetchColumn();
    $pdo->exec('DELETE FROM race_results WHERE '.$target);
    $pdo->exec('DELETE FROM team_event_results WHERE '.$target);
    $pdo->exec('DELETE FROM race_event_factors WHERE '.$target);
    // Participant points from both real and dummy results are no longer valid.
    $pdo->exec('DELETE FROM participant_scores WHERE '.$target);
    return ['driver_results'=>$results,'team_results'=>$teams,'scores'=>$scores,'point_factors'=>$factors];
}
function create_dummy_predictions(PDO $pdo,int $raceId): int {
    $raceStmt=$pdo->prepare('SELECT * FROM races WHERE id=? AND season=2027 FOR UPDATE');$raceStmt->execute([$raceId]);$race=$raceStmt->fetch();
    if(!$race)throw new RuntimeException('Race niet gevonden.');
    $people=$pdo->query('SELECT id FROM users WHERE is_active=1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $q=$pdo->prepare('SELECT d.id,e.team_id FROM driver_season_entries e JOIN drivers d ON d.id=e.driver_id WHERE e.season=2027 ORDER BY d.id');$q->execute();$drivers=$q->fetchAll();
    $teams=array_values(array_unique(array_column($drivers,'team_id')));
    if(count($drivers)<3 || count($teams)<3)throw new RuntimeException('Onvoldoende coureurs of teams.');
    $ins=$pdo->prepare('INSERT INTO predictions(user_id,race_id) VALUES(?,?) ON DUPLICATE KEY UPDATE updated_at=NOW()');
    $getId=$pdo->prepare('SELECT id FROM predictions WHERE user_id=? AND race_id=?');
    $delD=$pdo->prepare('DELETE FROM prediction_driver_choices WHERE prediction_id=?');$delT=$pdo->prepare('DELETE FROM prediction_team_choices WHERE prediction_id=?');
    $insertD=$pdo->prepare('INSERT INTO prediction_driver_choices(prediction_id,event_type,position,driver_id) VALUES(?,?,?,?)');
    $insertT=$pdo->prepare('INSERT INTO prediction_team_choices(prediction_id,event_type,position,team_id) VALUES(?,?,?,?)');
    foreach($people as $index=>$userId){
        $ins->execute([$userId,$raceId]);$getId->execute([$userId,$raceId]);$prediction=(int)$getId->fetchColumn();$delD->execute([$prediction]);$delT->execute([$prediction]);
        foreach(['qualifying','race','sprint_qualifying','sprint'] as $event){if(str_starts_with($event,'sprint') && !$race['is_sprint'])continue;
            for($pos=1;$pos<=3;$pos++)$insertD->execute([$prediction,$event,$pos,$drivers[($index+$pos-1)%count($drivers)]['id']]);
        }
        foreach(['race','sprint'] as $event){if($event==='sprint' && !$race['is_sprint'])continue;
            for($pos=1;$pos<=3;$pos++)$insertT->execute([$prediction,$event,$pos,$teams[($index+$pos-1)%count($teams)]]);
        }
    }
    return count($people);
}
function create_dummy_results(PDO $pdo,int $raceId): int {
    $q=$pdo->prepare('SELECT * FROM races WHERE id=? AND season=2027 FOR UPDATE');$q->execute([$raceId]);$race=$q->fetch();
    if(!$race)throw new RuntimeException('Race niet gevonden.');
    $q=$pdo->prepare('SELECT driver_id FROM driver_season_entries WHERE season=2027 ORDER BY driver_id');$q->execute();$ids=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
    if(count($ids)<3)throw new RuntimeException('Onvoldoende coureurs.');
    $events=$race['is_sprint']?['sprint_qualifying','sprint','qualifying','race']:['qualifying','race'];
    foreach($events as $index=>$event){
        $values=[];foreach($ids as $i=>$driverId)$values[$driverId]=(string)((($i+$index)%count($ids))+1);
        persist_race_results($pdo,$raceId,$event,$values,$ids,'results.dummy_test');
    }
    recalculate_scores($pdo,$raceId);
    return count($events);
}

/** Insert deterministic, test-only participant points for every active user. */
function create_dummy_scores(PDO $pdo,int $raceId): int {
    $q=$pdo->prepare('SELECT id FROM races WHERE id=? AND season=2027 FOR UPDATE');$q->execute([$raceId]);
    if(!$q->fetchColumn())throw new RuntimeException('Race niet gevonden.');
    $users=$pdo->query('SELECT id FROM users WHERE is_active=1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    $remove=$pdo->prepare('DELETE FROM participant_scores WHERE race_id=?');$remove->execute([$raceId]);
    $insert=$pdo->prepare("INSERT INTO participant_scores(user_id,race_id,event_type,points) VALUES(?,?,'race',?)");
    foreach($users as $n=>$userId)$insert->execute([$userId,$raceId,(($n*7)+3)%12]);
    return count($users);
}
