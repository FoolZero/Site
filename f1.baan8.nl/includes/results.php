<?php
declare(strict_types=1);

const F1_RACE_POINTS = [1=>25,2=>18,3=>15,4=>12,5=>10,6=>8,7=>6,8=>4,9=>2,10=>1];
const F1_SPRINT_POINTS = [1=>8,2=>7,3=>6,4=>5,5=>4,6=>3,7=>2,8=>1];
require_once __DIR__.'/championship_points.php';

/** Positions are a contiguous 1..N classification; non-finish statuses have no rank. */
function validate_driver_results(array $posted, array $allowedDriverIds): array {
    if (!is_array($posted)) throw new RuntimeException('Ongeldige resultaten.');
    $allowed=array_fill_keys(array_map('intval',$allowedDriverIds),true);
    if(count($posted)!==count($allowed)) throw new RuntimeException('Vul voor iedere coureur een resultaat in.');
    $positions=[];$result=[];
    foreach($posted as $id=>$raw){
        $id=(int)$id;
        if(!isset($allowed[$id]) || isset($result[$id]) || !is_scalar($raw)) throw new RuntimeException('Onbekende of dubbele coureur.');
        $v=strtoupper(trim((string)$raw));
        if(in_array($v,['DNS','DNF','DSQ','N/A'],true)) $result[$id]=['status'=>$v==='N/A'?'na':strtolower($v),'position'=>null];
        elseif(preg_match('/^[1-9][0-9]*$/D',$v) && (int)$v<=count($allowed)){
            $pos=(int)$v;
            if(isset($positions[$pos])) throw new RuntimeException('De positie '.$pos.' is dubbel gekozen.');
            $positions[$pos]=true;$result[$id]=['status'=>'classified','position'=>$pos];
        } else throw new RuntimeException('Ongeldige eindpositie voor coureur #'.$id.'.');
    }
    if($positions){
        for($n=1;$n<=max(array_keys($positions));$n++){
            if(!isset($positions[$n])) throw new RuntimeException('Ontbrekende eindpositie '.$n.'. Klasseringen moeten opeenvolgend beginnen bij 1.');
        }
    }
    return $result;
}

/** Rebuild *all* constructor positions and points using classified drivers and their 2027 team. */
function recalculate_constructors(PDO $pdo,int $raceId,string $event): void {
    if(!in_array($event,['race','sprint'],true)) return;
    $q=$pdo->prepare('SELECT season FROM races WHERE id=?');$q->execute([$raceId]);$season=(int)$q->fetchColumn();
    if(!$season) throw new RuntimeException('Race niet gevonden.');
    $q=$pdo->prepare('SELECT t.id AS team_id, rr.finish_position, rr.status FROM driver_season_entries e JOIN teams t ON t.id=e.team_id JOIN race_results rr ON rr.driver_id=e.driver_id AND rr.race_id=? AND rr.event_type=? AND rr.status=\'classified\' WHERE e.season=? ORDER BY rr.finish_position');
    $q->execute([$raceId,$event,$season]);$rows=$q->fetchAll();
    $pdo->prepare('DELETE FROM team_event_results WHERE race_id=? AND event_type=?')->execute([$raceId,$event]);
    // A partially entered classification must not become an official constructor ranking.
    $totalStmt=$pdo->prepare('SELECT COUNT(*) FROM driver_season_entries WHERE season=?');
    $totalStmt->execute([$season]);
    $numberOfDrivers=(int)$totalStmt->fetchColumn();
    $enteredStmt=$pdo->prepare('SELECT COUNT(*) FROM race_results WHERE race_id=? AND event_type=?');
    $enteredStmt->execute([$raceId,$event]);
    if((int)$enteredStmt->fetchColumn()!==$numberOfDrivers || count($rows)<3) return;
    $q=$pdo->prepare('SELECT t.id FROM teams t JOIN driver_season_entries e ON e.team_id=t.id WHERE e.season=? GROUP BY t.id');$q->execute([$season]);
    $stats=[];foreach($q->fetchAll(PDO::FETCH_COLUMN) as $id)$stats[(int)$id]=['points'=>0,'finishes'=>[]];
    $factorStmt=$pdo->prepare('SELECT point_factor FROM race_event_factors WHERE race_id=? AND event_type=?');$factorStmt->execute([$raceId,$event]);$storedFactor=$factorStmt->fetchColumn();$factor=$storedFactor===false?1:(float)$storedFactor;
    $teamPoints=f1_constructor_event_points($rows,$event,$factor);
    foreach($rows as $r){$id=(int)$r['team_id'];$pos=(int)$r['finish_position'];$stats[$id]['finishes'][]=$pos;}
    foreach($teamPoints as $id=>$points)$stats[$id]['points']=$points;
    // F1 countback: points then number of P1, P2, ...; exact ties use stable team id for unique UI slots.
    uasort($stats,static function($a,$b){
        if($a['points']!==$b['points'])return $b['points']<=>$a['points'];
        $countA=array_count_values($a['finishes']);
        $countB=array_count_values($b['finishes']);
        for($p=1;$p<=30;$p++){$diff=($countB[$p]??0)-($countA[$p]??0);if($diff)return $diff;}
        return 0;
    });
    // Stable insertion order of the team-id-indexed array provides the final deterministic tie-break.
    $ins=$pdo->prepare('INSERT INTO team_event_results(race_id,event_type,team_id,position,points) VALUES(?,?,?,?,?)');
    $rank=1;foreach($stats as $teamId=>$data)$ins->execute([$raceId,$event,$teamId,$rank++,$data['points']]);
}

function persist_race_results(PDO $pdo,int $raceId,string $event,array $values,array $driverIds,string $auditAction='results.update'): void {
    if(!in_array($event,['sprint_qualifying','sprint','qualifying','race'],true))throw new RuntimeException('Ongeldig onderdeel.');
    $raceStmt=$pdo->prepare('SELECT * FROM races WHERE id=?');$raceStmt->execute([$raceId]);$race=$raceStmt->fetch();
    if(!$race)throw new RuntimeException('Race niet gevonden.');
    if(str_starts_with($event,'sprint') && !(bool)$race['is_sprint'])throw new RuntimeException('Deze ronde heeft geen Sprint.');
    $clean=validate_driver_results($values,$driverIds);
    $beforeStmt=$pdo->prepare('SELECT driver_id,finish_position,status FROM race_results WHERE race_id=? AND event_type=?');$beforeStmt->execute([$raceId,$event]);$before=$beforeStmt->fetchAll();
    $pdo->prepare('DELETE FROM race_results WHERE race_id=? AND event_type=?')->execute([$raceId,$event]);
    $ins=$pdo->prepare('INSERT INTO race_results(race_id,event_type,driver_id,finish_position,status) VALUES(?,?,?,?,?)');
    foreach($clean as $id=>$r)$ins->execute([$raceId,$event,$id,$r['position'],$r['status']]);
    recalculate_constructors($pdo,$raceId,$event);
    audit($pdo,$auditAction,'race_results',$raceId,$before,['event'=>$event,'results'=>$clean]);
}
