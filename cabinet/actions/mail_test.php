<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$to = trim((string)post('to'));
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
    flash_set('danger', 'Укажите корректный адрес');
    redirect('/?page=mail');
}
$status = mail_send($pdo, 'test', ['email' => $to, 'name' => ''], 'Проверка почты кабинета',
    "Это тестовое письмо из кабинета комплектования ИРО Забайкальского края.\n\nЕсли вы его получили, отправка уведомлений работает.\n\n" . site_url('/'),
    ['button' => ['Открыть кабинет', site_url('/')]]);
audit($pdo, $user, 'mail.test', 'Тестовое письмо на ' . $to . ': ' . $status);
$last = $pdo->query("SELECT error FROM mail_log WHERE event = 'test' ORDER BY id DESC LIMIT 1")->fetchColumn();
if ($status === 'sent') {
    flash_set('ok', 'Письмо отправлено на ' . $to);
} elseif ($status === 'logged') {
    flash_set('warn', 'SMTP не настроен — письмо записано в журнал, но не отправлено');
} else {
    flash_set('danger', 'Не удалось отправить: ' . ($last ?: 'неизвестная ошибка'));
}
redirect('/?page=mail');
