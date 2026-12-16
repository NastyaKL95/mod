<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
try {
    $check = moodle_check();
    $_SESSION['_moodle_check'] = ['ok' => true] + $check;
    $problems = count($check['missing']) + ($check['sso_missing'] ? 1 : 0);
    flash_set($problems ? 'warn' : 'ok', 'Подключение к Moodle работает: ' . $check['sitename'] . ($problems ? '. Во внешнем сервисе не хватает функций: ' . $problems : ''));
} catch (MoodleError $e) {
    $_SESSION['_moodle_check'] = ['ok' => false, 'error' => $e->getMessage()];
    flash_set('danger', 'Moodle: ' . $e->getMessage());
}
redirect('/?page=moodle');
