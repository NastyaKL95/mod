<?php
declare(strict_types=1);

session_start();

$config = require __DIR__ . '/../config/config.php';
$BASE = rtrim((string)($config['base_url'] ?? ''), '/');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/reports.php';

try {
    $pdo = db_connect($config['db']);
} catch (Throwable $e) {
    if (php_sapi_name() !== 'cli' && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'install.php')) {
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Установка</title></head><body style="font-family:sans-serif;padding:2rem">';
        echo '<h1>База данных ещё не готова</h1>';
        echo '<p>Откройте <a href="' . h(url_for('/install.php')) . '">install.php</a> для создания таблиц и демо-данных.</p>';
        echo '<pre style="background:#f1f5f9;padding:1rem;border-radius:8px">' . h($e->getMessage()) . '</pre>';
        echo '</body></html>';
        exit;
    }
    throw $e;
}
