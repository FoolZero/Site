<?php
require dirname(__DIR__).'/includes/bootstrap.php';
require_admin();verify_csrf();
$raceId=(int)post('race_id');$event=post('event');
$back='../admin.php?tab=results&race_id='.$raceId.'&event='.rawurlencode($event);
try {
    if(!in_array($event,['race','sprint','qualifying','sprint_qualifying'],true))throw new RuntimeException('Ongeldig onderdeel.');
    $q=$pdo->prepare('SELECT * FROM races WHERE id=?');$q->execute([$raceId]);$race=$q->fetch();
    if(!$race || (str_starts_with($event,'sprint') && !$race['is_sprint']))throw new RuntimeException('Race/onderdeel niet beschikbaar.');
    $q=$pdo->prepare('SELECT d.id,d.abbreviation,d.display_name FROM drivers d JOIN driver_season_entries e ON e.driver_id=d.id WHERE e.season=?');
    $q->execute([$race['season']]);$drivers=$q->fetchAll();
    if (post('automatic')==='1') {
        $source=f1_auto_source_url($race,$event);
    } else {
        $source=f1_result_url(post('source_url'),(int)$race['season'],$event);
    }
    $text=f1_results_page_text(f1_http_fetch($source));
    // The official page is interpreted as a proposal, never trusted enough for automatic saving.
    $items=f1_ai_extract($config,$text,$drivers,$event);
    $values=f1_ai_map_results($items,$drivers);
    $_SESSION['f1_ai_preview']=['race_id'=>$raceId,'event'=>$event,'source'=>$source,'results'=>$values,'generated'=>time()];
    flash('success','AI-voorstel opgehaald. Controleer iedere positie hieronder; er is nog niets opgeslagen.');
} catch(Throwable $e){
    unset($_SESSION['f1_ai_preview']);
    flash('error','F1/AI-import mislukt: '.$e->getMessage());
}
redirect($back);
