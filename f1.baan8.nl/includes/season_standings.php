<?php
declare(strict_types=1);
require_once __DIR__.'/results.php';

/** Results of completed race events only; constructor and driver points share one scale. */
function season_championship(PDO $pdo,int $season=2027,?DateTimeImmutable $now=null): array {
    $now ??= new DateTimeImmutable('now');
    $drivers=$pdo->prepare('SELECT d.id,d.display_name,d.abbreviation,d.car_number,t.id AS team_id,t.name AS team_name FROM driver_season_entries e JOIN drivers d ON d.id=e.driver_id JOIN teams t ON t.id=e.team_id WHERE e.season=? ORDER BY d.last_name,d.id');
    $drivers->execute([$season]);$people=$drivers->fetchAll();
    $wdc=[];$wcc=[];$driverTeam=[];
    foreach($people as $p){$id=(int)$p['id'];$team=(int)$p['team_id'];$driverTeam[$id]=$team;
        $wdc[$id]=['id'=>$id,'name'=>$p['display_name'],'abbreviation'=>$p['abbreviation'],'car_number'=>$p['car_number'],'team'=>$p['team_name'],'points'=>0.0,'last_points'=>0.0,'wins'=>0];
        $wcc[$team]=['id'=>$team,'name'=>$p['team_name'],'points'=>0.0,'last_points'=>0.0,'wins'=>0];
    }
    $stmt=$pdo->prepare('SELECT * FROM races WHERE season=? ORDER BY round_number');$stmt->execute([$season]);$races=$stmt->fetchAll();
    $events=$pdo->prepare("SELECT event_type,driver_id,finish_position,status FROM race_results WHERE race_id=? AND event_type IN ('race','sprint')");
    $factors=$pdo->prepare('SELECT event_type,point_factor FROM race_event_factors WHERE race_id=?');
    $completed=[];
    foreach($races as $r){
        // Never count future test results in the official season standings.
        if(new DateTimeImmutable($r['weekend_end'].' 23:59:59')>$now)continue;
        $events->execute([(int)$r['id']]);$byEvent=[];foreach($events as $row)$byEvent[$row['event_type']][]=$row;
        $factors->execute([(int)$r['id']]);$factorMap=[];foreach($factors as $f)$factorMap[$f['event_type']]=(float)$f['point_factor'];
        $raceScored=false;
        foreach(['sprint','race'] as $event){
            if($event==='sprint' && !(bool)$r['is_sprint'])continue;
            $entries=$byEvent[$event]??[];
            // An incomplete entry is never treated as an official published result.
            if(count($entries)!==count($people)||!count($entries))continue;
            $positions=[];foreach($entries as $row)if($row['status']==='classified')$positions[(int)$row['finish_position']]=(int)$row['driver_id'];
            if(!isset($positions[1],$positions[2],$positions[3]))continue;
            $factor=$factorMap[$event]??1.0;
            foreach($positions as $place=>$driverId){
                if(!isset($driverTeam[$driverId]))continue;
                $points=f1_event_driver_points($event,$place,$factor);$teamId=$driverTeam[$driverId];
                $wdc[$driverId]['points']+=$points;$wcc[$teamId]['points']+=$points;
                if($event==='race' && $place===1){$wdc[$driverId]['wins']++;$wcc[$teamId]['wins']++;}
            }
            if($event==='race')$raceScored=true;
        }
        if($raceScored)$completed[]=$r;
    }
    $latest=$completed?end($completed):null;
    if($latest){
        // Only the last completed GP's results contribute to the 'laatste race' column.
        $events->execute([(int)$latest['id']]);$lastRows=[];foreach($events as $row)$lastRows[$row['event_type']][]=$row;
        $factors->execute([(int)$latest['id']]);$factorMap=[];foreach($factors as $f)$factorMap[$f['event_type']]=(float)$f['point_factor'];
        foreach(['sprint','race'] as $event){
            $rows=$lastRows[$event]??[];if(count($rows)!==count($people))continue;
            if(count(array_filter($rows,static fn($row)=>$row['status']==='classified' && in_array((int)$row['finish_position'],[1,2,3],true)))!==3)continue;
            $factor=$factorMap[$event]??1.0;
            foreach($rows as $row){if($row['status']!=='classified')continue;
                $id=(int)$row['driver_id'];if(!isset($driverTeam[$id]))continue;
                $points=f1_event_driver_points($event,(int)$row['finish_position'],$factor);
                $wdc[$id]['last_points']+=$points;$wcc[$driverTeam[$id]]['last_points']+=$points;
            }
        }
    }
    $order=static function($a,$b){return ($b['points']<=>$a['points'])?:($b['wins']<=>$a['wins'])?:strcmp($a['name'],$b['name']);};
    usort($wdc,$order);usort($wcc,$order);
    return ['drivers'=>$wdc,'teams'=>$wcc,'last_race'=>$latest];
}
