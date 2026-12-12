<?php
declare(strict_types=1);

$hiddenDir = realpath(__DIR__ . '/../../f1_hidden');
if ($hiddenDir === false || !is_file($hiddenDir . '/config.php')) {
    http_response_code(500);
    exit('Configuratiefout: ../f1_hidden/config.php ontbreekt. Zie README.md.');
}
$config = require $hiddenDir . '/config.php';
date_default_timezone_set($config['app']['timezone'] ?? 'Europe/Amsterdam');

$sessionPath = $config['paths']['sessions'] ?? ($hiddenDir . '/sessions');
if (is_dir($sessionPath) && is_writable($sessionPath)) {
    session_save_path($sessionPath);
}
session_name($config['app']['session_name'] ?? 'f1_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool)($config['app']['session_secure'] ?? true),
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

try {
    $db = $config['db'];
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    error_log('F1 databasefout: ' . $e->getMessage());
    http_response_code(500);
    exit('De databaseverbinding kon niet worden opgebouwd. Controleer ../f1_hidden/config.php.');
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/scoring.php';
require_once __DIR__ . '/results.php';
require_once __DIR__ . '/ai_results.php';
require_once __DIR__ . '/f1_auto_source.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/admin_testing.php';
