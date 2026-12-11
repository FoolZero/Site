<?php
/** Run on PHP 8.1+: php tests/logic_tests.php (no database required). */
require dirname(__DIR__).'/f1_site/includes/results.php';
require dirname(__DIR__).'/f1_site/includes/ai_results.php';
require dirname(__DIR__).'/f1_site/includes/functions.php';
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
$u=f1_result_url('https://www.formula1.com/en/results/2027/races/101/australia/race-result',2027,'race');
check(str_contains($u,'2027'),'official URL');
rejects(fn()=>f1_result_url('https://example.com/en/results/2027/races/101/australia/race-result',2027,'race'),'external URL');
rejects(fn()=>f1_result_url('https://www.formula1.com/en/results/2026/races/101/australia/race-result',2027,'race'),'wrong year');
echo "PASS: status, contiguous positions, driver validation, deadlines, overrides, points and URL guard\n";
