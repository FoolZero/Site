<?php
declare(strict_types=1);

/**
 * Wikipedia links are only emitted for confirmed article pages. Look up the
 * displayed season's drivers in one MediaWiki batch; cache both hits and misses
 * outside the public document root. If Wikipedia is unreachable, keep names
 * as plain text rather than linking to a potentially nonexistent article.
 */
function f1_wikipedia_driver_links(array $names): array {
    $names=array_values(array_unique(array_filter(array_map('trim',$names),static fn($n)=>$n!=='')));
    if(!$names) return [];
    // A few F1 display names differ from English Wikipedia article titles.
    $aliases=[
        'Kimi Antonelli'=>'Kimi Antonelli',
        'Rafael Camara'=>'Rafael Câmara',
        'Nino Farina'=>'Giuseppe Farina',
        'Alexander Albon'=>'Alex Albon',
        'Prince Bira'=>'Prince Bira',
    ];
    // Known published driver articles; also keep current grid links working if
    // remote lookups are temporarily unavailable on the hosting platform.
    $verified=[
        'Kimi Antonelli'=>'Kimi Antonelli', 'George Russell'=>'George Russell',
        'Lewis Hamilton'=>'Lewis Hamilton', 'Charles Leclerc'=>'Charles Leclerc',
        'Max Verstappen'=>'Max Verstappen', 'Isack Hadjar'=>'Isack Hadjar',
        'Lando Norris'=>'Lando Norris', 'Oscar Piastri'=>'Oscar Piastri',
        'Liam Lawson'=>'Liam Lawson', 'Arvid Lindblad'=>'Arvid Lindblad',
        'Pierre Gasly'=>'Pierre Gasly', 'Franco Colapinto'=>'Franco Colapinto',
        'Oliver Bearman'=>'Oliver Bearman', 'Rafael Camara'=>'Rafael Câmara',
        'Nico Hulkenberg'=>'Nico Hülkenberg', 'Gabriel Bortoleto'=>'Gabriel Bortoleto',
        'Carlos Sainz'=>'Carlos Sainz Jr.', 'Alexander Albon'=>'Alex Albon',
        'Fernando Alonso'=>'Fernando Alonso', 'Lance Stroll'=>'Lance Stroll',
        'Sergio Perez'=>'Sergio Pérez', 'Valtteri Bottas'=>'Valtteri Bottas',
    ];
    $cacheFile=dirname(__DIR__,2).'/f1_hidden/cache/wikipedia_drivers.json';
    $cache=[];
    if(is_readable($cacheFile)){
        $stored=json_decode((string)file_get_contents($cacheFile),true);
        if(is_array($stored))$cache=$stored;
    }
    $now=time();$todo=[];
    foreach($names as $name){
        if(!array_key_exists($name,$verified) && (!isset($cache[$name]) || ($cache[$name]['expires']??0)<$now))$todo[$name]=$aliases[$name]??$name;
    }
    if($todo && function_exists('curl_init')){
        foreach(array_chunk($todo,40,true) as $batch){
            $resolved=f1_wikipedia_query_articles($batch);
            if($resolved===null)continue;
            foreach($batch as $name=>$title){
                $cache[$name]=['title'=>$resolved[$name]??null,'expires'=>$now+30*86400];
            }
        }
        $dir=dirname($cacheFile);
        if((is_dir($dir)||@mkdir($dir,0700,true)) && is_writable($dir)){
            $json=json_encode($cache,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
            if($json!==false){
                $temp=@tempnam($dir,'.wiki-');
                if($temp!==false){@file_put_contents($temp,$json,LOCK_EX);@chmod($temp,0600);@rename($temp,$cacheFile);}
            }
        }
    }
    $links=[];
    foreach($names as $name){
        $title=$verified[$name]??(($cache[$name]['expires']??0)>=$now ? ($cache[$name]['title']??null) : null);
        $links[$name]=is_string($title) && $title!=='' ? 'https://en.wikipedia.org/wiki/'.str_replace('%2F','/',rawurlencode(str_replace(' ','_',$title))) : null;
    }
    return $links;
}

/** @return array<string,string|null>|null null denotes an unavailable service. */
function f1_wikipedia_query_articles(array $titlesByName): ?array {
    $query=http_build_query([
        'action'=>'query','format'=>'json','formatversion'=>'2','redirects'=>'1',
        'prop'=>'pageprops','ppprop'=>'disambiguation',
        'titles'=>implode('|',array_values($titlesByName))
    ],'','&',PHP_QUERY_RFC3986);
    $curl=curl_init('https://en.wikipedia.org/w/api.php?'.$query);
    if($curl===false)return null;
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,
        CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'F1Predict2027/18 (info@baan8.nl)',
        CURLOPT_HTTPHEADER=>['Accept: application/json']]);
    $body=curl_exec($curl);$http=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if(!is_string($body)||$http!==200)return null;
    $data=json_decode($body,true);
    if(!is_array($data)||!isset($data['query']['pages'])||!is_array($data['query']['pages']))return null;
    $redirect=[];
    foreach(['normalized','redirects'] as $kind){
        foreach(($data['query'][$kind]??[]) as $row){
            if(isset($row['from'],$row['to']))$redirect[$row['from']]=$row['to'];
        }
    }
    $pages=[];
    foreach($data['query']['pages'] as $page){
        if(!is_array($page)||!isset($page['title']))continue;
        if(isset($page['missing']) || isset($page['pageprops']['disambiguation']))continue;
        // Namespace 0 prevents linking a similarly named Wikipedia special page.
        if((int)($page['ns']??-1)!==0)continue;
        $pages[$page['title']]=$page['title'];
    }
    $result=[];
    foreach($titlesByName as $name=>$title){
        for($i=0;$i<4 && isset($redirect[$title]);$i++)$title=$redirect[$title];
        $result[$name]=$pages[$title]??null;
    }
    return $result;
}

/** Escape name, leave identical typography for linked and unlinked drivers. */
function f1_driver_wikipedia_name(string $name,array $links): string {
    $label=e($name);$link=$links[$name]??null;
    if(!is_string($link)||!str_starts_with($link,'https://en.wikipedia.org/wiki/'))return $label;
    return '<a class="driver-wiki" href="'.e($link).'" target="_blank" rel="noopener noreferrer" aria-label="'.e($name).' op Wikipedia (nieuw tabblad)">'.$label.'</a>';
}
