<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$fullName = trim((string)post('full_name'));
$email = mb_strtolower(trim((string)post('email')));
$phone = trim((string)post('phone'));
$role = post('role') ?? '';
$password = (string)post('password');
$back = '/?page=users';

if ($id === $user['id']) {
    $role = $user['role'];
}
if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, all_roles(), true)) {
    flash_set('danger', 'Проверьте ФИО, email и роль');
    redirect($back);
}
if ($password !== '' && mb_strlen($password) < 6) {
    flash_set('danger', 'Пароль должен быть не короче 6 символов');
    redirect($back);
}
$dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
$dup->execute([$email, $id]);
if ($dup->fetch()) {
    flash_set('danger', 'Пользователь с таким email уже есть');
    redirect($back);
}

if ($id === '') {
    if ($password === '') {
        flash_set('danger', 'Задайте пароль');
        redirect($back);
    }
    $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,phone,email_verified) VALUES (?,?,?,?,?,?,1)')
        ->execute([new_id('usr_'), $email, hash_password($password), $fullName, $role, $phone !== '' ? $phone : null]);
    flash_set('ok', 'Пользователь создан: ' . $fullName . ' (' . role_label($role) . ')');
    redirect('/?page=users&role=' . urlencode($role));
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) {
    flash_set('danger', 'Пользователь не найден');
    redirect($back);
}
$pdo->prepare('UPDATE users SET full_name=?, email=?, phone=?, role=? WHERE id=?')
    ->execute([$fullName, $email, $phone !== '' ? $phone : null, $role, $id]);
if ($password !== '') {
    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([hash_password($password), $id]);
}
flash_set('ok', 'Изменения сохранены' . ($password !== '' ? ', пароль обновлён' : ''));
redirect($back);
