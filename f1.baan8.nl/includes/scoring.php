<?php
declare(strict_types=1);
/** Prediction scoring for one complete classified driver top three.
 * Each actual top-three driver is worth one point, plus positional bonus 3/2/1. */
function driver_prediction_points(array $actual, array $predicted): int {
    if(count($actual)!==3)return 0;
    $score=0;
    foreach($predicted as $pos=>$did){
        $pos=(int)$pos;$did=(int)$did;
        if(in_array($did,$actual,true))$score++;
        if(($actual[$pos]??null)===$did)$score+=4-$pos;
    }
    return $score;
}
function recalculate_scores(PDO $pdo, int $raceId): void {
    $ownTransaction=!$pdo->inTransaction();
    if($ownTransaction)$pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM participant_scores WHERE race_id=?')->execute([$raceId]);
        $preds=$pdo->prepare('SELECT id,user_id FROM predictions WHERE race_id=?'); $preds->execute([$raceId]);
        $actualD=$pdo->prepare("SELECT event_type,driver_id,finish_position FROM race_results WHERE race_id=? AND finish_position BETWEEN 1 AND 3 AND status='classified'"); $actualD->execute([$raceId]);
        $ad=[]; foreach($actualD as $r) $ad[$r['event_type']][(int)$r['finish_position']]=(int)$r['driver_id'];
        $actualT=$pdo->prepare('SELECT event_type,team_id,position FROM team_event_results WHERE race_id=? AND position BETWEEN 1 AND 3'); $actualT->execute([$raceId]);
        $at=[]; foreach($actualT as $r) $at[$r['event_type']][(int)$r['position']]=(int)$r['team_id'];
        $ins=$pdo->prepare('INSERT INTO participant_scores(user_id,race_id,event_type,points) VALUES(?,?,?,?)');
        foreach($preds as $p){
            foreach(['sprint_qualifying','sprint','qualifying','race'] as $event){
                if (count($ad[$event] ?? [])!==3) continue;
                $q=$pdo->prepare('SELECT position,driver_id FROM prediction_driver_choices WHERE prediction_id=? AND event_type=?'); $q->execute([$p['id'],$event]);
                $predicted=[];
                foreach($q as $c)$predicted[(int)$c['position']]=(int)$c['driver_id'];
                $score=driver_prediction_points($ad[$event],$predicted);
                $ins->execute([$p['user_id'],$raceId,$event,$score]);
            }
            foreach(['sprint','race'] as $event){
                if(count($at[$event]??[])!==3) continue;
                $q=$pdo->prepare('SELECT position,team_id FROM prediction_team_choices WHERE prediction_id=? AND event_type=?'); $q->execute([$p['id'],$event]);
                $score=0; foreach($q as $c) if(($at[$event][(int)$c['position']]??null)===(int)$c['team_id']) $score++;
                $ins->execute([$p['user_id'],$raceId,'team_'.$event,$score]);
            }
        }
        if($ownTransaction)$pdo->commit();
    } catch(Throwable $e){ if($ownTransaction && $pdo->inTransaction())$pdo->rollBack(); throw $e; }
}
