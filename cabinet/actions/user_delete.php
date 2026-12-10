<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
if ($id === $user['id']) {
    flash_set('danger', 'Нельзя удалить собственную учётную запись');
    redirect('/?page=users');
}
$apps = $pdo->prepare('SELECT COUNT(*) FROM applications WHERE user_id = ?');
$apps->execute([$id]);
if ((int)$apps->fetchColumn()) {
    flash_set('danger', 'У пользователя есть заявки на курсы — удаление уничтожит их. Смените роль вместо удаления.');
    redirect('/?page=users');
}
$pdo->beginTransaction();
$pdo->prepare('UPDATE courses SET manager_id = NULL WHERE manager_id = ?')->execute([$id]);
$pdo->prepare('UPDATE schedule_items SET teacher_id = NULL WHERE teacher_id = ?')->execute([$id]);
$pdo->prepare('UPDATE applications SET statement_verified_by = NULL WHERE statement_verified_by = ?')->execute([$id]);
$pdo->prepare('UPDATE applications SET printed_by = NULL WHERE printed_by = ?')->execute([$id]);
$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
$pdo->commit();
flash_set('ok', 'Пользователь удалён');
redirect('/?page=users');
