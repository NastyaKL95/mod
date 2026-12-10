<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$fullName = trim((string)post('full_name'));
if ($fullName === '') {
    flash_set('danger', 'Укажите ФИО');
    redirect('/?page=profile');
}
$phone = trim((string)post('phone'));
$pdo->prepare('UPDATE users SET full_name=?, phone=? WHERE id=?')->execute([$fullName, $phone !== '' ? $phone : null, $user['id']]);
$diff = audit_diff($user, ['full_name' => $fullName, 'phone' => $phone], ['full_name' => 'ФИО', 'phone' => 'Телефон']);
if ($diff !== '') {
    audit($pdo, $user, 'auth.profile', $diff, null, $user['id']);
}
flash_set('ok', 'Данные профиля сохранены');
redirect('/?page=profile');
