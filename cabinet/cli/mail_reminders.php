<?php
declare(strict_types=1);
// Планировщик OpenServer / cron: php cli/mail_reminders.php
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../lib/bootstrap.php';
$n = mail_reminders_run($pdo, true);
echo 'Напоминаний отправлено: ' . $n . PHP_EOL;
