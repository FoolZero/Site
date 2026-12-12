<?php
declare(strict_types=1);
require_once __DIR__.'/results.php';

/** A complete entry covers every season driver and has unique classified P1–P3. */
function season_event_complete(array $rows,int $driverCount): bool {
    if($driverCount<3 || count($rows)!==$driverCount) return false;
    $positions=[];$drivers=[];
    foreach($rows as $row){
        $id=(int)$row['driver_id'];
        if(isset($drivers[$id]))return false;
        $drivers[$id]=true;
        if($row['status']!=='classified')continue;
        $place=(int)$row['finish_position'];
        if($place<1 || isset($positions[$place]))return false;
        $positions[$place]=true;
    }
    return isset($positions[1],$positions[2],$positions[3]);
}

/** Get every stored event for the selected season, including partial and future entries. */
function season_entered_results(PDO $pdo,int $season=2027): array {
    $driverCount=$pdo->prepare('SELECT COUNT(*) FROM driver_season_entries WHERE season=?');
    $driverCount->execute([$season]);$expected=(int)$driverCount->fetchColumn();
    $sql="SELECT r.id AS race_id,r.round_number,r.country,r.weekend_end,r.is_sprint,
                 rr.event_type,rr.driver_id,rr.finish_position,rr.status,
                 d.display_name,d.abbreviation,d.car_number,t.name AS team,t.abbreviation AS team_abbreviation
          FROM races r JOIN race_results rr ON rr.race_id=r.id
          JOIN driver_season_entries e ON e.driver_id=rr.driver_id AND e.season=r.season
          JOIN drivers d ON d.id=rr.driver_id JOIN teams t ON t.id=e.team_id
          WHERE r.season=? ORDER BY r.round_number DESC,
          FIELD(rr.event_type,'sprint_qualifying','sprint','qualifying','race'),
          (rr.finish_position IS NULL),rr.finish_position,d.display_name";
    $q=$pdo->prepare($sql);$q->execute([$season]);$races=[];
    foreach($q as $row){
        $id=(int)$row['race_id'];$event=$row['event_type'];
        if(!isset($races[$id]))$races[$id]=['race'=>[
            'id'=>$id,'round_number'=>$row['round_number'],'country'=>$row['country'],
            'weekend_end'=>$row['weekend_end'],'is_sprint'=>$row['is_sprint']], 'events'=>[]];
        $races[$id]['events'][$event][]=$row;
    }
    foreach($races as &$race){
        foreach($race['events'] as $event=>$rows){
            $race['events'][$event]=['rows'=>$rows,'complete'=>season_event_complete($rows,$expected)];
        }
    }unset($race);
    return array_values($races);
}

/** All complete stored results count immediately, even before their scheduled weekend. */
function season_championship(PDO $pdo,int $season=2027): array {
    $drivers=$pdo->prepare('SELECT d.id,d.display_name,d.abbreviation,d.car_number,t.id AS team_id,t.name AS team_name,t.abbreviation AS team_abbreviation FROM driver_season_entries e JOIN drivers d ON d.id=e.driver_id JOIN teams t ON t.id=e.team_id WHERE e.season=? ORDER BY d.last_name,d.id');
    $drivers->execute([$season]);$people=$drivers->fetchAll();
    $wdc=[];$wcc=[];$driverTeam=[];
    foreach($people as $p){$id=(int)$p['id'];$team=(int)$p['team_id'];$driverTeam[$id]=$team;
        $wdc[$id]=['id'=>$id,'name'=>$p['display_name'],'abbreviation'=>$p['abbreviation'],'car_number'=>$p['car_number'],'team'=>$p['team_name'],'team_abbreviation'=>$p['team_abbreviation'],'points'=>0.0,'last_points'=>0.0,'wins'=>0];
        $wcc[$team]=['id'=>$team,'name'=>$p['team_name'],'abbreviation'=>$p['team_abbreviation'],'points'=>0.0,'last_points'=>0.0,'wins'=>0];
    }
    $stmt=$pdo->prepare('SELECT * FROM races WHERE season=? ORDER BY round_number');$stmt->execute([$season]);$races=$stmt->fetchAll();
    $events=$pdo->prepare("SELECT event_type,driver_id,finish_position,status FROM race_results WHERE race_id=? AND event_type IN ('race','sprint')");
    $factors=$pdo->prepare('SELECT event_type,point_factor FROM race_event_factors WHERE race_id=?');
    $lastScoredRace=null;
    foreach($races as $r){
        $events->execute([(int)$r['id']]);$byEvent=[];foreach($events as $row)$byEvent[$row['event_type']][]=$row;
        $factors->execute([(int)$r['id']]);$factorMap=[];foreach($factors as $f)$factorMap[$f['event_type']]=(float)$f['point_factor'];
        $roundScored=false;
        foreach(['sprint','race'] as $event){
            if($event==='sprint' && !(bool)$r['is_sprint'])continue;
            $entries=$byEvent[$event]??[];
            // Partially entered results are displayed separately but not scored.
            if(!season_event_complete($entries,count($people)))continue;
            $positions=[];foreach($entries as $row)if($row['status']==='classified')$positions[(int)$row['finish_position']]=(int)$row['driver_id'];
            $factor=$factorMap[$event]??1.0;
            foreach($positions as $place=>$driverId){
                if(!isset($driverTeam[$driverId]))continue;
                $points=f1_event_driver_points($event,$place,$factor);$teamId=$driverTeam[$driverId];
                $wdc[$driverId]['points']+=$points;$wcc[$teamId]['points']+=$points;
                if($event==='race' && $place===1){$wdc[$driverId]['wins']++;$wcc[$teamId]['wins']++;}
            }
            $roundScored=true;
        }
        // The most recent event with points, even when only the sprint is entered.
        if($roundScored)$lastScoredRace=$r;
    }
    $latest=$lastScoredRace;
    if($latest){
        // Only fully entered events from the last scored round feed its points column.
        $events->execute([(int)$latest['id']]);$lastRows=[];foreach($events as $row)$lastRows[$row['event_type']][]=$row;
        $factors->execute([(int)$latest['id']]);$factorMap=[];foreach($factors as $f)$factorMap[$f['event_type']]=(float)$f['point_factor'];
        foreach(['sprint','race'] as $event){
            $rows=$lastRows[$event]??[];
            if(!season_event_complete($rows,count($people)))continue;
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
