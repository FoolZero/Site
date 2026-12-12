<?php
declare(strict_types=1);

/** Only a complete classified race podium can count as the latest available GP result. */
function latest_result_race(PDO $pdo): ?array {
    $q=$pdo->query("SELECT r.* FROM races r JOIN race_results rr ON rr.race_id=r.id AND rr.event_type='race' AND rr.status='classified' AND rr.finish_position IN (1,2,3) WHERE r.season=2027 GROUP BY r.id HAVING COUNT(DISTINCT rr.finish_position)=3 ORDER BY r.round_number DESC LIMIT 1");
    return $q->fetch() ?: null;
}

/** Latest closed prediction round, including rounds without calculated scores.
 * Test results inserted for a still-open round must not displace a closed one.
 */
function latest_closed_result_race(PDO $pdo, array $races): ?array {
    foreach(array_reverse($races) as $race){
        if(race_locked($race))return $race;
    }
    return null;
}

/** Id-keyed podiums for each available event; only complete top threes are displayed. */
function race_podiums(PDO $pdo, int $raceId): array {
    $q=$pdo->prepare("SELECT rr.event_type,rr.finish_position AS position,rr.driver_id AS contestant_id,d.abbreviation AS name FROM race_results rr JOIN drivers d ON d.id=rr.driver_id WHERE rr.race_id=? AND rr.status='classified' AND rr.finish_position BETWEEN 1 AND 3 ORDER BY rr.event_type,rr.finish_position");
    $q->execute([$raceId]);$podiums=['drivers'=>[], 'teams'=>[]];
    foreach($q as $r)$podiums['drivers'][$r['event_type']][(int)$r['position']]=['id'=>(int)$r['contestant_id'],'name'=>$r['name']];
    $q=$pdo->prepare('SELECT ter.event_type,ter.position,ter.team_id AS contestant_id,t.abbreviation AS name FROM team_event_results ter JOIN teams t ON t.id=ter.team_id WHERE ter.race_id=? AND ter.position BETWEEN 1 AND 3 ORDER BY ter.event_type,ter.position');
    $q->execute([$raceId]);
    foreach($q as $r)$podiums['teams'][$r['event_type']][(int)$r['position']]=['id'=>(int)$r['contestant_id'],'name'=>$r['name']];
    foreach($podiums as $kind=>&$events){
        foreach($events as $event=>$positions)if(count($positions)!==3)unset($events[$event]);
    }unset($events);
    return $podiums;
}

/** Every participant with a prediction for this GP; show zero-point entries too. */
function race_prediction_rankings(PDO $pdo, int $raceId): array {
    $q=$pdo->prepare('SELECT u.id,u.username,u.display_name,u.avatar_filename,p.id AS prediction_id,COALESCE(SUM(s.points),0) AS points,COUNT(s.id) AS scored_events FROM predictions p JOIN users u ON u.id=p.user_id AND u.is_active=1 LEFT JOIN participant_scores s ON s.user_id=p.user_id AND s.race_id=p.race_id WHERE p.race_id=? GROUP BY p.id,u.id ORDER BY points DESC,u.username,u.id');
    $q->execute([$raceId]);
    return $q->fetchAll();
}
/** Winners require at least one calculated event score, including genuine zero-point results. */
function race_prediction_winners(PDO $pdo, int $raceId): array {
    $rows=array_values(array_filter(race_prediction_rankings($pdo,$raceId),static fn(array $p):bool=>(int)$p['scored_events']>0));
    if(!$rows)return [];
    $max=max(array_map(static fn(array $p):int=>(int)$p['points'],$rows));
    return array_values(array_filter($rows,static fn(array $p):bool=>(int)$p['points']===$max));
}

function prediction_choices(PDO $pdo, int $predictionId): array {
    $data=['drivers'=>[],'teams'=>[]];
    $q=$pdo->prepare('SELECT c.event_type,c.position,c.driver_id AS contestant_id,d.abbreviation AS name FROM prediction_driver_choices c JOIN drivers d ON d.id=c.driver_id WHERE c.prediction_id=?');
    $q->execute([$predictionId]);
    foreach($q as $r)$data['drivers'][$r['event_type']][(int)$r['position']]=['id'=>(int)$r['contestant_id'],'name'=>$r['name']];
    $q=$pdo->prepare('SELECT c.event_type,c.position,c.team_id AS contestant_id,t.abbreviation AS name FROM prediction_team_choices c JOIN teams t ON t.id=c.team_id WHERE c.prediction_id=?');
    $q->execute([$predictionId]);
    foreach($q as $r)$data['teams'][$r['event_type']][(int)$r['position']]=['id'=>(int)$r['contestant_id'],'name'=>$r['name']];
    return $data;
}

/** 'exact' is correct in the right slot; 'top-three' earns a driver base point only. */
function prediction_match(?int $id, int $position, array $actualPositions): string {
    if($id===null || !$actualPositions)return '';
    if(($actualPositions[$position]['id']??null)===$id)return 'exact';
    foreach($actualPositions as $item)if($item['id']===$id)return 'top-three';
    return '';
}

/** Driver predictions may earn a top-three base point; team predictions only score exact positions. */
function scored_prediction_match(?int $id,int $position,array $podium,string $kind): string {
    $match=prediction_match($id,$position,$podium);
    return $kind==='teams' && $match==='top-three'?'':$match;
}
/** Individual points under the existing scoring rules; zero if this event is not final. */
function recap_choice_points(?int $id,int $position,array $podium,string $kind): int {
    if(count($podium)!==3)return 0;
    $match=scored_prediction_match($id,$position,$podium,$kind);
    if($match==='exact')return $kind==='teams'?1:5-$position; // P1=4, P2=3, P3=2.
    return $match==='top-three' && $kind==='drivers'?1:0;
}