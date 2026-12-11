<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$events = is_array($_POST['events'] ?? null) ? $_POST['events'] : [];
mail_settings_save($pdo, $events, (int)post('remind_days', '3'));
$s = mail_settings($pdo);
$off = [];
foreach (mail_events() as $id => [$title]) {
    if (!$s['events'][$id]) {
        $off[] = $title;
    }
}
audit($pdo, $user, 'mail.settings', 'Напоминание за ' . $s['remind_days'] . ' дн.; отключены: ' . ($off ? implode(', ', $off) : 'нет'));
flash_set('ok', 'Настройки писем сохранены');
redirect('/?page=mail');
