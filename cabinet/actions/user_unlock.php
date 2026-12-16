<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$stmt = $pdo->prepare('SELECT id, full_name, email FROM users WHERE id = ?');
$stmt->execute([post('id') ?? '']);
$target = $stmt->fetch();
if (!$target) {
    flash_set('danger', 'Пользователь не найден');
    redirect('/?page=users');
}
login_lock_clear($pdo, (string)$target['email']);
audit($pdo, $user, 'user.unlock', $target['full_name'] . ' (' . $target['email'] . '): снята блокировка входа', null, $target['id']);
flash_set('ok', 'Блокировка входа снята: ' . $target['full_name']);
redirect('/?page=users');
