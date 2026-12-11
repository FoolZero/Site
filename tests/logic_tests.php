<?php
/** Run on PHP 8.1+: php tests/logic_tests.php (no database required). */
require dirname(__DIR__).'/f1.baan8.nl/includes/results.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/ai_results.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/functions.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/scoring.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/f1_auto_source.php';
require dirname(__DIR__).'/f1.baan8.nl/includes/prediction_recap.php';
function check(bool $condition,string $message): void { if(!$condition) throw new RuntimeException($message); }
function rejects(callable $fn,string $label): void {try{$fn();throw new RuntimeException($label.' did not reject');}catch(RuntimeException $e){if($e->getMessage()===$label.' did not reject')throw $e;}}
$ids=[1,2,3,4,5];
$ok=validate_driver_results([1=>'1',2=>'2',3=>'DSQ',4=>'DNF',5=>'N/A'],$ids);
check($ok[3]['status']==='dsq' && $ok[3]['position']===null,'DSQ must be unclassified');
rejects(fn()=>validate_driver_results([1=>'1',2=>'3',3=>'DSQ',4=>'N/A',5=>'N/A'],$ids),'gap');
rejects(fn()=>validate_driver_results([1=>'1',2=>'1',3=>'DSQ',4=>'N/A',5=>'N/A'],$ids),'duplicate');
rejects(fn()=>validate_driver_results([1=>'1',2=>'2',3=>'3',4=>'N/A',8=>'N/A'],$ids),'unknown driver');
check(!race_locked(['prediction_deadline_at'=>'2099-01-01 00:00:00','fp1_start_at'=>'2099-01-02 12:00:00']),'future open');
check(race_locked(['prediction_deadline_at'=>'2099-01-01 00:00:00','fp1_start_at'=>'2000-01-01 12:00:00']),'past FP1 closed');
check(!race_locked(['prediction_deadline_at'=>'2000-01-01 00:00:00','fp1_start_at'=>'2000-01-02 12:00:00','deadline_override_at'=>'2099-01-01 00:00:00']),'override reopens');
check(race_locked(['prediction_deadline_at'=>'2099-01-01 00:00:00','fp1_start_at'=>'2099-01-02 12:00:00','deadline_override_at'=>'2000-01-01 00:00:00']),'override closes early');
check(array_sum(F1_RACE_POINTS)===101,'GP scale');
check(array_sum(F1_SPRINT_POINTS)===36,'Sprint scale');
check(driver_prediction_points([1=>101,2=>102,3=>103],[1=>101,2=>102,3=>103])===9,'three exact positions must score 9');
check(driver_prediction_points([1=>101,2=>102,3=>103],[1=>103,2=>101,3=>102])===3,'top-three drivers in wrong positions must score 3');
check(driver_prediction_points([1=>101,2=>102,3=>103],[1=>101,2=>105,3=>106])===4,'correct P1 scores 4');
check(driver_prediction_points([1=>101,2=>102,3=>103],[1=>109,2=>102,3=>103])===5,'correct P2 and P3 score 5');
check(driver_prediction_points([1=>101,2=>102],[1=>101,2=>102])===0,'incomplete actual results not scored');
check(!f1_auto_import_available(['race_start_at'=>'2099-01-01 12:00:00','weekend_end'=>'2099-01-03']),'future race cannot be imported');
check(f1_auto_import_available(['race_start_at'=>'2000-01-01 12:00:00','weekend_end'=>'2000-01-03']),'past race can be imported');
$u=f1_result_url('https://www.formula1.com/en/results/2027/races/101/australia/race-result',2027,'race');
check(str_contains($u,'2027'),'official URL');
rejects(fn()=>f1_result_url('https://example.com/en/results/2027/races/101/australia/race-result',2027,'race'),'external URL');
rejects(fn()=>f1_result_url('https://www.formula1.com/en/results/2026/races/101/australia/race-result',2027,'race'),'wrong year');
$name=profile_name_parts(['first_name'=>'Marco','middle_name'=>'van der','last_name'=>'Baan']);
check($name['display_name']==='Marco van der Baan','structured full name');
check(profile_name_parts(['first_name'=>'  Max  ','last_name'=>' Verstappen '])['display_name']==='Max Verstappen','optional middle name');
rejects(fn()=>profile_name_parts(['first_name'=>'Max','last_name'=>'']),'last name required');
rejects(fn()=>profile_name_parts(['first_name'=>'','last_name'=>'Verstappen']),'first name required');
$podium=[1=>['id'=>10],2=>['id'=>20],3=>['id'=>30]];
check(scored_prediction_match(10,1,$podium,'drivers')==='exact','driver exact');
check(scored_prediction_match(30,1,$podium,'drivers')==='top-three','driver off-position is podium match');
check(scored_prediction_match(30,1,$podium,'teams')==='','team off-position is not correct');
check(scored_prediction_match(10,2,$podium,'teams')==='','team wrong position not highlighted');
check(scored_prediction_match(20,2,[],'drivers')==='','unfinished event not highlighted');
echo "PASS: status, positions, deadlines, scoring, import, URL guard, structured names and prediction highlights\n";
