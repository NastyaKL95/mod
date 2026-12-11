<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$n = mail_reminders_run($pdo, true);
flash_set('ok', $n ? 'Напоминания разосланы: ' . $n : 'Новых напоминаний нет — всем слушателям ближайших курсов они уже отправлены');
redirect('/?page=mail');
