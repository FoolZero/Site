<?php
declare(strict_types=1);

/** Allow import once scheduled race time has elapsed (with a three-hour
 * buffer), or after the last weekend date if no trustworthy start time exists. */
function f1_auto_import_available(array $race): bool {
    $now=new DateTimeImmutable('now');
    if(!empty($race['race_start_at']))
        return $now >= (new DateTimeImmutable($race['race_start_at']))->modify('+3 hours');
    return $now >= (new DateTimeImmutable($race['weekend_end']))->modify('+1 day');
}

/**
 * Locate an official race result URL. Do not guess numeric Formula1.com race IDs:
 * discover links from the official season results index and match their race slug.
 */
function f1_auto_source_url(array $race, string $event): string {
    if (!in_array($event,['race','sprint','qualifying','sprint_qualifying'],true))
        throw new RuntimeException('Ongeldig raceonderdeel.');
    if (!f1_auto_import_available($race))
        throw new RuntimeException('Automatisch inlezen kan pas na de geplande race.');
    if (str_starts_with($event,'sprint') && !(bool)$race['is_sprint'])
        throw new RuntimeException('Dit raceweekend heeft geen Sprint.');
    $season=(int)$race['season'];
    $index='https://www.formula1.com/en/results/'.$season.'/races';
    $html=f1_http_fetch($index);
    if (!class_exists('DOMDocument')) throw new RuntimeException('De DOM-extensie ontbreekt.');
    $dom=new DOMDocument();$prior=libxml_use_internal_errors(true);
    try {$dom->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);} finally {libxml_clear_errors();libxml_use_internal_errors($prior);}
    // Formula1.com uses these race labels in its results URLs. More than one alias
    // is supported for race weekends whose host country differs from their GP name.
    $aliases=[
        'Bahrain'=>['bahrain'], 'Saudi Arabia'=>['saudi-arabia','saudi-arabian'],
        'Australia'=>['australia'], 'Japan'=>['japan'], 'China'=>['china'],
        'Miami'=>['miami'], 'Canada'=>['canada'], 'Monaco'=>['monaco'],
        'Portugal'=>['portugal'], 'Great Britain'=>['great-britain','united-kingdom'],
        'Austria'=>['austria'], 'Belgium'=>['belgium'], 'Hungary'=>['hungary'],
        'Italy'=>['italy'], 'Spain'=>['spain','madrid'],
        'Azerbaijan'=>['azerbaijan'], 'Türkiye'=>['turkey','turkiye'],
        'Singapore'=>['singapore'], 'United States'=>['united-states','usa','austin'],
        'Mexico'=>['mexico'], 'Brazil'=>['brazil','sao-paulo'],
        'Las Vegas'=>['las-vegas'], 'Qatar'=>['qatar'], 'Abu Dhabi'=>['abu-dhabi']
    ];
    $names=$aliases[$race['country']]??[slug((string)$race['country'])];
    $suffix=['race'=>'race-result','sprint'=>'sprint-results','qualifying'=>'qualifying','sprint_qualifying'=>'sprint-qualifying'][$event];
    $matches=[];
    foreach($dom->getElementsByTagName('a') as $a){
        $href=trim($a->getAttribute('href'));$path=parse_url($href,PHP_URL_PATH);
        if(!is_string($path) || !preg_match('~^/en/results/'.preg_quote((string)$season,'~').'/races/([0-9]+)/([a-z0-9-]+)/([a-z-]+)/?$~D',$path,$m))continue;
        if(!in_array($m[3],['race-result'],true) || !in_array($m[2],$names,true))continue;
        // An absolute link from a foreign host must never be fetched.
        if(preg_match('~^https?://~i',$href)){
            $host=strtolower((string)parse_url($href,PHP_URL_HOST));
            if(!in_array($host,['www.formula1.com','formula1.com'],true))continue;
        } elseif(str_starts_with($href,'//'))continue;
        // The season index normally links only to the race classification.
        // Convert its discovered, official race ID and slug to the requested event.
        $candidate=f1_result_url('https://www.formula1.com/en/results/'.$season.'/races/'.$m[1].'/'.$m[2].'/'.$suffix,$season,$event);
        $matches[$candidate]=true;
    }
    if(count($matches)!==1)throw new RuntimeException(
        count($matches)===0 ? 'Geen passende uitslaglink gevonden op Formula1.com. Gebruik de handmatige officiële resultatenlink.'
        : 'Meerdere uitslaglinks gevonden; kies de juiste link handmatig.');
    return array_key_first($matches);
}
