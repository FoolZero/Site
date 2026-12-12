<?php
declare(strict_types=1);

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path=''): string { return rtrim($GLOBALS['config']['app']['base_url'], '/') . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . $path); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = compact('type','message'); }
function flashes(): array { $v=$_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $v; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(419); exit('Ongeldige of verlopen aanvraag.'); } }
function post(string $key, string $default=''): string { return trim((string)($_POST[$key] ?? $default)); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
/** Build a display name from separately stored profile fields; keep legacy names untouched until edited. */
function profile_name_parts(array $input): array {
    $parts=[];
    foreach (['first_name'=>80, 'middle_name'=>40, 'last_name'=>80] as $field=>$limit) {
        $value=trim(preg_replace('/\s+/u',' ',(string)($input[$field]??'')) ?? '');
        if (mb_strlen($value)>$limit || preg_match('/[\p{C}<>]/u',$value)) {
            throw new InvalidArgumentException('Ongeldige naam of te veel tekens in '.str_replace('_',' ',$field).'.');
        }
        $parts[$field]=$value;
    }
    if ($parts['first_name']==='' || $parts['last_name']==='') {
        throw new InvalidArgumentException('Voornaam en achternaam zijn verplicht.');
    }
    $parts['display_name']=implode(' ',array_filter(array_values($parts),static fn($p)=>$p!==''));
    if (mb_strlen($parts['display_name'])>120) {
        throw new InvalidArgumentException('De volledige naam mag maximaal 120 tekens bevatten.');
    }
    return $parts;
}
function audit(PDO $pdo, string $action, string $entity, ?int $entityId, array $before=[], array $after=[]): void {
    $stmt=$pdo->prepare('INSERT INTO admin_changelog (actor_user_id, action_name, entity_type, entity_id, before_json, after_json, ip_address) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$_SESSION['user_id'] ?? null,$action,$entity,$entityId,json_encode($before,JSON_UNESCAPED_UNICODE),json_encode($after,JSON_UNESCAPED_UNICODE),$_SERVER['REMOTE_ADDR'] ?? null]);
}
/** All stored DATETIME values use the configured app timezone (Europe/Amsterdam). */
function prediction_cutoff(array $race): string {
    return (string)(($race['deadline_override_at'] ?? null) ?: ($race['fp1_start_at'] ?? null) ?: $race['prediction_deadline_at']);
}
/**
 * Automatic lock takes effect at the start of the race weekend (Europe/Amsterdam),
 * or at an earlier configured prediction deadline/FP1.
 * A nullable admin checkbox override always takes precedence.
 */
function race_automatic_closed(array $race, ?DateTimeImmutable $now=null): bool {
    $now ??= new DateTimeImmutable('now');
    if (!empty($race['weekend_start']) && $now >= new DateTimeImmutable($race['weekend_start'].' 00:00:00')) return true;
    return $now >= new DateTimeImmutable(prediction_cutoff($race));
}
function race_locked(array $race, ?DateTimeImmutable $now=null): bool {
    if (array_key_exists('prediction_closed_override',$race) && $race['prediction_closed_override'] !== null) {
        return (bool)$race['prediction_closed_override'];
    }
    return race_automatic_closed($race,$now);
}
/** Only the earliest open race may be edited or saved, even via direct POST. */
function next_predictable_race(array $races, ?DateTimeImmutable $now=null): ?array {
    foreach ($races as $race) if (!race_locked($race,$now)) return $race;
    return null;
}
/** Render accessible medal for a podium position, numeric positions otherwise. */
function ranking_position(int $position): string {
    $medals=[1=>'🥇',2=>'🥈',3=>'🥉'];
    if (!isset($medals[$position])) return '<span class="rank-number">'.e((string)$position).'</span>';
    return '<span class="rank-medal" role="img" aria-label="Plaats '.$position.'">'.$medals[$position].'</span>';
}
/** race_start_at is saved as a local Europe/Amsterdam DATETIME. */
function race_start_in_netherlands(array $race): ?string {
    if (empty($race['race_start_at'])) return null;
    $time=new DateTimeImmutable($race['race_start_at'],new DateTimeZone('Europe/Amsterdam'));
    return $time->format('d-m-Y H:i').' '.$time->format('T');
}
/** The upcoming calendar race is based on its actual weekend, not on the FP1 prediction lock. */
function next_calendar_race(array $races, ?DateTimeImmutable $now=null): ?array {
    $now ??= new DateTimeImmutable('now');
    foreach ($races as $race) {
        $end = new DateTimeImmutable($race['weekend_end'].' 23:59:59');
        if ($end >= $now) return $race;
    }
    return null;
}
/** Prefer the earliest race with predictions still open on both admin tabs.
 * Once all prediction periods have closed, show the next calendar race, or
 * the final race after the season, rather than jumping back to round one.
 */
function default_admin_race(array $races, ?DateTimeImmutable $now=null): ?array {
    return next_predictable_race($races,$now)
        ?? next_calendar_race($races,$now)
        ?? ($races ? $races[array_key_last($races)] : null);
}
/** An explicit, valid selection must never be replaced by the default. */
function selected_admin_race(array $races, ?int $requestedId=null, ?DateTimeImmutable $now=null): ?array {
    if ($requestedId !== null) {
        foreach ($races as $race) {
            if ((int)$race['id'] === $requestedId) return $race;
        }
    }
    return default_admin_race($races,$now);
}
/** Keep only races whose weekend has not yet ended in the configured timezone. */
function upcoming_calendar_races(array $races, ?DateTimeImmutable $now=null): array {
    $now ??= new DateTimeImmutable('now');
    return array_values(array_filter($races,static fn(array $race):bool=>
        new DateTimeImmutable($race['weekend_end'].' 23:59:59') >= $now
    ));
}
function prediction_cutoff_label(array $race): string {
    if (array_key_exists('prediction_closed_override',$race) && $race['prediction_closed_override'] !== null) {
        return (bool)$race['prediction_closed_override']?'Handmatig afgesloten (administrator)':'Handmatig geopend (administrator)';
    }
    if(!empty($race['deadline_override_at'])) return 'Afwijkende deadline (administrator)';
    if(!empty($race['fp1_start_at'])) return 'Start eerste vrije training (FP1)';
    return 'Voorlopige deadline (FP1-tijd nog niet bevestigd)';
}
function avatar_url(?string $filename): string { return $filename ? 'avatar.php?f='.rawurlencode($filename) : 'assets/avatar-default.svg'; }
function slug(string $s): string { $s=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s) ?: $s; return trim(strtolower(preg_replace('/[^a-z0-9]+/i','-',$s)),'-'); }

/** Three-letter constructor code; persisted for the 2027 teams and generated for unknown references. */
function f1_constructor_code(?string $abbreviation, string $team): string {
    $code=strtoupper(trim((string)$abbreviation));
    if(preg_match('/^[A-Z]{3}$/D',$code))return $code;
    $letters=preg_replace('/[^A-Z]/','',strtoupper(iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$team) ?: $team));
    return substr(str_pad((string)$letters,3,'X'),0,3);
}

/** Laat alleen daadwerkelijk toegekende fracties zien (bijv. 25,5 of 12,25). */
function f1_points(string|int|float|null $points): string {
    if ($points === null) return '–';
    $raw = number_format((float)$points, 2, ',', '.');
    return rtrim(rtrim($raw, '0'), ',');
}

/** Herkenbare constructeurskleuren voor de WDC- en WCC-historie.
 * De motoraanduiding achter de teamnaam verandert de kleur niet.
 * Voor vroege/kleine teams zonder betrouwbare herkenbare kleur blijft de tekst neutraal.
 * Dit is een kleur per team/merk, geen reconstructie van iedere historische livery.
 */
function f1_team_color(?string $team): string {
    $name = strtolower(trim((string)$team));
    if ($name === '') return '#c6d4e4';
    // Alias-prefixes dekken historische motor- en sponsorvarianten af.
    $colors = [
        'red bull racing'=>'#86aeff', 'red bull '=>'#86aeff', 'rbr '=>'#86aeff',
        'rb honda'=>'#80a8ff', 'racing bulls'=>'#80a8ff', 'scuderia toro rosso'=>'#7d9cf8',
        'toro rosso'=>'#7d9cf8', 'str '=>'#7d9cf8', 'alphatauri'=>'#a9beea',
        'mclaren'=>'#ffab57', 'mercedes'=>'#64e0d0',
        'ferrari'=>'#ff626d', 'williams'=>'#70bfff', 'frank williams'=>'#70bfff',
        'aston martin'=>'#73ddb1', 'alpine'=>'#ffabd3', 'renault'=>'#ffe175',
        'haas'=>'#dbe1e8', 'audi'=>'#ff6c88', 'cadillac'=>'#dce4eb',
        'sauber'=>'#a7e06f', 'kick sauber'=>'#a7ed74', 'bmw sauber'=>'#d7e5f3',
        'alfa romeo'=>'#ec6d75', 'brawn'=>'#aef37a', 'force india'=>'#f3ac62',
        'racing point'=>'#ffb4d7', 'bar '=>'#c8e1e8', 'honda'=>'#ebf3f5',
        'toyota'=>'#ff7e86', 'jaguar'=>'#67d8a0', 'lotus'=>'#ffe178',
        'team lotus'=>'#ffe178', 'caterham'=>'#69d6a7', 'marussia'=>'#fa777e',
        'manor'=>'#f1a9aa', 'mrt '=>'#f1a9aa', 'virgin'=>'#ef8790',
        'minardi'=>'#8baff3', 'benetton'=>'#a9e672', 'brabham'=>'#d9e6fa',
        'brm'=>'#8cd6a2', 'cooper'=>'#9bdc89', 'vanwall'=>'#6ad7a3',
        'tyrrell'=>'#8cc9ff', 'ligier'=>'#95b9ff', 'matra'=>'#8daaff',
        'jordan'=>'#ffdf65', 'stewart'=>'#e8e8f3', 'arrows'=>'#e3e6ea',
        'footwork'=>'#d5dce7', 'prost'=>'#9bbbff', 'march'=>'#f3a2a7',
        'leyton house'=>'#82e7d9', 'wolf'=>'#d6bde8', 'shadow'=>'#ece0a1',
        'porsche'=>'#f3b0b0', 'maserati'=>'#8eb5ec', 'lancia'=>'#b5c9e8',
        'talbot-lago'=>'#abd7f5', 'gordini'=>'#8dc3fc', 'simca-gordini'=>'#8dc3fc',
        'fittipaldi'=>'#f2e8b3', 'toleman'=>'#a5cdf1', 'super aguri'=>'#e9f0f6',
        'spyker'=>'#ffad64', 'hrt '=>'#e7e7ec', 'osella'=>'#b0c8ef',
        'ensign'=>'#f0c98c', 'surtees'=>'#a4c9f9', 'hesketh'=>'#e8d2f3',
        'zakspeed'=>'#f2b4b7', 'ags '=>'#dbe2eb', 'ats '=>'#eacb88',
        'lola'=>'#a7caff', 'larrousse'=>'#c3b8ee', 'dallara'=>'#eed5a4',
        'onyx'=>'#9ad9d3', 'rial'=>'#aecbdf', 'eagle'=>'#b9ddff',
        'iso marlboro'=>'#fb9da4', 'connaught'=>'#a3d2b0',
        'brp brm'=>'#8cd6a2', 'hill ford'=>'#eadbe8', 'mf1'=>'#b5c9e6',
        'parnelli'=>'#acc5e8', 'penske'=>'#f1e5b6', 'theodore'=>'#b9c6e4',
        'venturi'=>'#bee4cd', 'tecno'=>'#b5c9e8',
    ];
    foreach ($colors as $prefix => $color) {
        if ($name === rtrim($prefix) || str_starts_with($name, $prefix)) return $color;
    }
    return '#c6d4e4';
}

/** 2027 circuitkaartjes: afbeeldingsbestanden onder CC BY 4.0 van f1db/f1db. */
function circuit_image(int $round): string {
    $names = [
        1=>'bahrain-1',2=>'jeddah-1',3=>'melbourne-2',4=>'suzuka-2',
        5=>'shanghai-1',6=>'miami-1',7=>'montreal-6',8=>'monaco-6',
        9=>'portimao-1',10=>'silverstone-8',11=>'spielberg-3',12=>'spa-francorchamps-4',
        13=>'hungaroring-3',14=>'monza-7',15=>'madring-1',16=>'baku-1',
        17=>'istanbul-1',18=>'marina-bay-4',19=>'austin-1',20=>'mexico-city-3',
        21=>'interlagos-2',22=>'las-vegas-1',23=>'lusail-1',24=>'yas-marina-2'
    ];
    return isset($names[$round])
        ? 'https://cdn.jsdelivr.net/gh/f1db/f1db@main/src/assets/circuits/white-outline/' . $names[$round] . '.svg'
        : 'assets/circuit-unavailable.svg';
}
