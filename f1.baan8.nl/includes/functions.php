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
function audit(PDO $pdo, string $action, string $entity, ?int $entityId, array $before=[], array $after=[]): void {
    $stmt=$pdo->prepare('INSERT INTO admin_changelog (actor_user_id, action_name, entity_type, entity_id, before_json, after_json, ip_address) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$_SESSION['user_id'] ?? null,$action,$entity,$entityId,json_encode($before,JSON_UNESCAPED_UNICODE),json_encode($after,JSON_UNESCAPED_UNICODE),$_SERVER['REMOTE_ADDR'] ?? null]);
}
function race_locked(array $race): bool { return new DateTimeImmutable('now') >= new DateTimeImmutable($race['prediction_deadline_at']); }
function avatar_url(?string $filename): string { return $filename ? 'avatar.php?f='.rawurlencode($filename) : 'assets/avatar-default.svg'; }
function slug(string $s): string { $s=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s) ?: $s; return trim(strtolower(preg_replace('/[^a-z0-9]+/i','-',$s)),'-'); }

/** Laat alleen daadwerkelijk toegekende fracties zien (bijv. 25,5 of 12,25). */
function f1_points(string|int|float|null $points): string {
    if ($points === null) return '–';
    $raw = number_format((float)$points, 2, ',', '.');
    return rtrim(rtrim($raw, '0'), ',');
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
