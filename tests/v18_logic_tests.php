<?php
/** Run on PHP 8.1+: php tests/v18_logic_tests.php (no database required). */
require dirname(__DIR__).'/f1.baan8.nl/includes/results.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/functions.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/wikipedia.php';
function check_v18(bool $ok, string $label): void {if(!$ok)throw new RuntimeException($label);}
$race=[
 ['team_id'=>5,'status'=>'classified','finish_position'=>2],  // Norris: 18
 ['team_id'=>5,'status'=>'classified','finish_position'=>5],  // Piastri: 10
 ['team_id'=>3,'status'=>'classified','finish_position'=>1],
 ['team_id'=>3,'status'=>'classified','finish_position'=>11],
 ['team_id'=>7,'status'=>'dnf','finish_position'=>null],
];
$teams=f1_constructor_event_points($race,'race');
check_v18($teams[5]===28.0,'McLaren: P2 + P5 = 28 GP points');
check_v18($teams[3]===25.0,'P1 + P11 = 25 GP points');
check_v18(!isset($teams[7]),'DNF gets no points');
check_v18(f1_constructor_event_points($race,'race',0.5)[5]===14.0,'50% GP scoring');
check_v18(f1_constructor_event_points($race,'race',0.0)[5]===0.0,'Zero-point GP');
$sprint=[
 ['team_id'=>5,'finish_position'=>2,'status'=>'classified'], // 7
 ['team_id'=>5,'finish_position'=>5,'status'=>'classified'], // 4
 ['team_id'=>3,'finish_position'=>8,'status'=>'classified'], // 1
 ['team_id'=>3,'finish_position'=>9,'status'=>'classified'], // 0
];
$teams=f1_constructor_event_points($sprint,'sprint');
check_v18($teams[5]===11.0,'Sprint: P2 + P5 = 11');
check_v18($teams[3]===1.0,'Sprint: only top eight scores');
check_v18(f1_constructor_event_points($sprint,'sprint',0.5)[5]===5.5,'Half-point sprint');
check_v18(array_sum(F1_RACE_POINTS)===101,'Race points scale');
check_v18(array_sum(F1_SPRINT_POINTS)===36,'Sprint points scale');
check_v18(f1_points(28)==='28' && f1_points(5.5)==='5,5','Display fractional points only');
$link=f1_driver_wikipedia_name('Max Verstappen',['Max Verstappen'=>'https://en.wikipedia.org/wiki/Max_Verstappen']);
check_v18(str_contains($link,'target="_blank"') && str_contains($link,'rel="noopener noreferrer"'),'External Wikipedia link opens new tab safely');
check_v18(f1_driver_wikipedia_name('Unknown Racer',[])==='Unknown Racer','No page means no link');
check_v18(f1_driver_wikipedia_name('<fake>',[])==='&lt;fake&gt;','HTML escapes unlinked names');
echo "PASS: 2027 WCC race/sprint sums, factors, statuses, formatting, Wikipedia links\n";
