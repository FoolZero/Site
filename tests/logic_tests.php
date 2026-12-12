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
$autoclose=['weekend_start'=>'2027-03-12','prediction_deadline_at'=>'2027-03-13 12:00:00'];
check(!race_locked($autoclose,new DateTimeImmutable('2027-03-11 23:59:59')),'open before race weekend');
check(race_locked($autoclose,new DateTimeImmutable('2027-03-12 00:00:00')),'automatically closed at weekend start');
check(!race_locked($autoclose+['prediction_closed_override'=>0],new DateTimeImmutable('2027-03-13 10:00:00')),'admin unchecks after weekend started');
check(race_locked($autoclose+['prediction_closed_override'=>1],new DateTimeImmutable('2027-03-11 10:00:00')),'admin checks before weekend starts');
check(race_locked($autoclose+['prediction_closed_override'=>null],new DateTimeImmutable('2027-03-12 01:00:00')),'auto resumed via NULL');
$predictionRaces=[
    ['id'=>1,'weekend_start'=>'2027-03-12','prediction_deadline_at'=>'2027-03-12 10:00:00'],
    ['id'=>2,'weekend_start'=>'2027-03-19','prediction_deadline_at'=>'2027-03-19 10:00:00'],
    ['id'=>3,'weekend_start'=>'2027-04-02','prediction_deadline_at'=>'2027-04-02 10:00:00']
];
check((int)next_predictable_race($predictionRaces,new DateTimeImmutable('2027-03-11'))['id']===1,'only first open race');
check((int)next_predictable_race($predictionRaces,new DateTimeImmutable('2027-03-12'))['id']===2,'next open race after weekend starts');
check((int)next_predictable_race($predictionRaces,new DateTimeImmutable('2027-03-20'))['id']===3,'skip all closed races');
check(next_predictable_race($predictionRaces,new DateTimeImmutable('2027-04-03'))===null,'no predictions after final race starts');
$adminRaces=[
    ['id'=>101,'weekend_start'=>'2027-03-12','weekend_end'=>'2027-03-14','prediction_deadline_at'=>'2027-03-12 10:00:00'],
    ['id'=>102,'weekend_start'=>'2027-03-19','weekend_end'=>'2027-03-21','prediction_deadline_at'=>'2027-03-19 10:00:00'],
    ['id'=>103,'weekend_start'=>'2027-04-02','weekend_end'=>'2027-04-04','prediction_deadline_at'=>'2027-04-02 10:00:00'],
];
check((int)default_admin_race($adminRaces,new DateTimeImmutable('2027-03-13'))['id']===102,'admin defaults to earliest non-closed race');
check((int)selected_admin_race($adminRaces,101,new DateTimeImmutable('2027-03-13'))['id']===101,'explicit admin race selection preserved');
check((int)selected_admin_race($adminRaces,999,new DateTimeImmutable('2027-03-13'))['id']===102,'invalid admin selection uses default');
check((int)default_admin_race($adminRaces,new DateTimeImmutable('2027-03-19 11:00:00'))['id']===103,'admin skips newly closed race');
check((int)default_admin_race($adminRaces,new DateTimeImmutable('2027-04-03'))['id']===103,'admin falls back to current race when all closed');
check((int)default_admin_race($adminRaces,new DateTimeImmutable('2027-05-01'))['id']===103,'admin falls back to final race after season');
check(default_admin_race([])===null,'empty race list safely handled');
check(str_contains(ranking_position(1),'🥇') && str_contains(ranking_position(2),'🥈') && str_contains(ranking_position(3),'🥉'),'podium medal icons');
check(str_contains(ranking_position(4),'rank-number') && str_contains(ranking_position(4),'>4<'),'other ranks remain numeric and aligned');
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
check(recap_choice_points(10,1,$podium,'drivers')===4,'exact P1 must show four points');
check(recap_choice_points(20,2,$podium,'drivers')===3,'exact P2 must show three points');
check(recap_choice_points(30,3,$podium,'drivers')===2,'exact P3 must show two points');
check(recap_choice_points(30,1,$podium,'drivers')===1,'driver in top three at wrong position earns one point');
check(recap_choice_points(30,1,$podium,'teams')===0,'wrongly positioned team must show no points');
check(recap_choice_points(30,3,$podium,'teams')===1,'exact team must show one point');
check(recap_choice_points(10,1,[],'drivers')===0,'unfinished result must not show points');
$sample=[['id'=>1,'weekend_end'=>'2027-03-14'],['id'=>2,'weekend_end'=>'2027-03-21']];
check((int)next_calendar_race($sample,new DateTimeImmutable('2026-12-12'))['id']===1,'first future race');
check((int)next_calendar_race($sample,new DateTimeImmutable('2027-03-13'))['id']===1,'race stays highlighted during FP1 weekend');
check((int)next_calendar_race($sample,new DateTimeImmutable('2027-03-15'))['id']===2,'highlight progresses after weekend');
check(next_calendar_race($sample,new DateTimeImmutable('2027-03-22'))===null,'no next race after last weekend');
echo "PASS: status, positions, deadlines, scoring, import, URL guard, structured names and prediction highlights\n";
