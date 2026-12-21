<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

function app_error_page(string $title, string $details): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Ошибка</title></head>'
        . '<body style="font-family:sans-serif;padding:2rem;max-width:900px;margin:0 auto">'
        . '<h1 style="color:#b91c1c">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>'
        . '<p>Пришлите текст ниже разработчику — по нему видно, что сломалось.</p>'
        . '<pre style="background:#f1f5f9;padding:1rem;border-radius:8px;white-space:pre-wrap">'
        . htmlspecialchars($details, ENT_QUOTES, 'UTF-8') . '</pre>'
        . '<p><a href="javascript:history.back()">← Назад</a></p></body></html>';
}

register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        app_error_page('Ошибка на сайте', $err['message'] . "\n" . $err['file'] . ':' . $err['line'] . "\nPHP " . PHP_VERSION);
    }
});

set_exception_handler(static function (Throwable $e): void {
    app_error_page(
        'Ошибка на сайте',
        get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine()
            . "\nPHP " . PHP_VERSION . "\n\n" . $e->getTraceAsString()
    );
});

$missingExtensions = array_values(array_filter(['pdo_mysql', 'mbstring', 'zip', 'dom'], static function ($ext) {
    return !extension_loaded($ext);
}));
if ($missingExtensions && php_sapi_name() !== 'cli') {
    app_error_page(
        'Не хватает расширений PHP',
        'Включите в OpenServer (Настройки → Модули / php.ini) расширения: ' . implode(', ', $missingExtensions)
            . "\nТекущая версия PHP: " . PHP_VERSION
    );
    exit;
}

require_once __DIR__ . '/security.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    security_boot();
    session_start();
}

$config = require __DIR__ . '/../config/config.php';
$localConfig = __DIR__ . '/../config/config.local.php';
if (is_file($localConfig)) {
    $config = array_replace_recursive($config, require $localConfig);
}
$BASE = rtrim((string)($config['base_url'] ?? ''), '/');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/roles.php';
require_once __DIR__ . '/dicts.php';
require_once __DIR__ . '/signers.php';
require_once __DIR__ . '/course_search.php';
require_once __DIR__ . '/validate.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/migrate.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/schedule.php';
require_once __DIR__ . '/xlsx.php';
require_once __DIR__ . '/pdf.php';
require_once __DIR__ . '/listener.php';
require_once __DIR__ . '/edu_orgs.php';
require_once __DIR__ . '/org_reps.php';
require_once __DIR__ . '/schedule_plan.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/state_task.php';
require_once __DIR__ . '/numbering.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/frdo.php';
require_once __DIR__ . '/moodle.php';
require_once __DIR__ . '/sessions.php';

try {
    $pdo = db_connect($config['db']);
    ensure_schema($pdo);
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

csrf_guard();

if (php_sapi_name() !== 'cli') {
    courses_sync_lifecycle($pdo);
}
if (php_sapi_name() !== 'cli' && request_method() === 'GET') {
    mail_reminders_run($pdo);
}
