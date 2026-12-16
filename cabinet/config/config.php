<?php
declare(strict_types=1);

/**
 * Настройки для OpenServer.
 * Пароль MySQL часто пустой или "root" — поправьте при необходимости.
 */
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// Если открыт /cabinet/install.php или /cabinet/index.php — base = /cabinet
$detectedBase = rtrim($scriptName, '/');
if (substr($detectedBase, -8) === '/actions') {
    $detectedBase = dirname($detectedBase);
}
if ($detectedBase === '/' || $detectedBase === '\\' || $detectedBase === '.') {
    $detectedBase = '';
}

return [
    'app_name' => 'Кабинет комплектования',
    'base_url' => $detectedBase, // авто: '' или '/cabinet'
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'iro_cabinet',
        'user' => 'root',
        'pass' => '', // OpenServer: часто пусто; иначе root
        'charset' => 'utf8mb4',
    ],
    'yandex' => [
        'smtp_host' => 'smtp.yandex.ru',
        'smtp_port' => 465,
        'smtp_user' => getenv('YANDEX_SMTP_USER') ?: '',
        'smtp_pass' => getenv('YANDEX_SMTP_PASS') ?: '',
        'smtp_from' => getenv('YANDEX_SMTP_FROM') ?: '',
        'oauth_client_id' => getenv('YANDEX_OAUTH_CLIENT_ID') ?: '',
        'oauth_client_secret' => getenv('YANDEX_OAUTH_CLIENT_SECRET') ?: '',
    ],
    // Дистанционная система Moodle. Адрес и токен задаются в config/config.local.php (см. «Администрирование → Moodle»).
    'moodle' => [
        'url' => getenv('MOODLE_URL') ?: '',
        'token' => getenv('MOODLE_TOKEN') ?: '',
        'student_role_id' => 5,
        'sso' => 'none',
        'send_password' => true,
    ],
];
