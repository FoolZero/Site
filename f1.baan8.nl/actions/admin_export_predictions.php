<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$raceId=(int)post('race_id');
$q=$pdo->prepare('SELECT id,country,round_number FROM races WHERE id=? AND season=2027');$q->execute([$raceId]);$race=$q->fetch();
if(!$race){http_response_code(404);exit('Race niet gevonden.');}
$q=$pdo->prepare('SELECT u.id,u.username,u.display_name,p.id AS prediction_id FROM users u LEFT JOIN predictions p ON p.user_id=u.id AND p.race_id=? WHERE u.is_active=1 ORDER BY COALESCE(u.display_name,u.username),u.id');$q->execute([$raceId]);$users=$q->fetchAll();
$d=$pdo->prepare('SELECT c.event_type,c.position,d.display_name FROM prediction_driver_choices c JOIN drivers d ON d.id=c.driver_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$t=$pdo->prepare('SELECT c.event_type,c.position,t.name FROM prediction_team_choices c JOIN teams t ON t.id=c.team_id WHERE c.prediction_id=? ORDER BY c.event_type,c.position');
$lines=['Voorspellingen F1 2027 · ronde '.$race['round_number'].' · '.$race['country'],'Gegenereerd: '.date('Y-m-d H:i:s').' (Europe/Amsterdam)',''];
foreach($users as $u){
    $name=str_replace(["\r","\n"],' ',(string)($u['display_name']?:$u['username']));$lines[]='Deelnemer: '.$name;
    if(!$u['prediction_id']){$lines[]='NIET VOORSPELD';$lines[]='';continue;}
    $found=false;
    foreach([['query'=>$d,'prefix'=>'Coureurs'],['query'=>$t,'prefix'=>'Constructeurs']] as $kind){
        $kind['query']->execute([$u['prediction_id']]);foreach($kind['query'] as $c){$found=true;$lines[]=$kind['prefix'].' · '.$c['event_type'].' · P'.$c['position'].': '.str_replace(["\r","\n"],' ',$c['display_name']??$c['name']);}
    }
    if(!$found)$lines[]='GEEN KEUZES INGEVULD';$lines[]='';
}
header('Content-Type: text/plain; charset=utf-8');header('Content-Disposition: attachment; filename="f1-voorspellingen-2027-ronde-'.(int)$race['round_number'].'.txt"');header('Cache-Control: private, no-store');
echo "\xEF\xBB\xBF".implode("\r\n",$lines)."\r\n";
