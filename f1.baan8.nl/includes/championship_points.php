<?php
declare(strict_types=1);

/** Official 2027 points per finishing position; only ranked drivers score. */
function f1_event_driver_points(string $event, int $position, float $factor=1.0): float {
    $scale=match($event){
        'race'=>F1_RACE_POINTS,
        'sprint'=>F1_SPRINT_POINTS,
        default=>throw new InvalidArgumentException('Onbekend kampioenschapsonderdeel.'),
    };
    return ($scale[$position]??0)*$factor;
}

/**
 * Sum every classified driver's points for the constructor of that driver.
 * $rows: ['team_id'=>..., 'finish_position'=>..., 'status'=>'classified'].
 * Teams without top-ten/top-eight finishers retain zero points.
 */
function f1_constructor_event_points(array $rows,string $event,float $factor=1.0): array {
    $points=[];
    foreach($rows as $row){
        if(($row['status']??'classified')!=='classified' || ($row['finish_position']??null)===null)continue;
        $teamId=(int)$row['team_id'];
        $points[$teamId]=($points[$teamId]??0)+f1_event_driver_points($event,(int)$row['finish_position'],$factor);
    }
    return $points;
}
