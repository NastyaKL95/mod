<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$fullName = trim((string)post('full_name'));
$email = mb_strtolower(trim((string)post('email')));
$phone = trim((string)post('phone'));
$district = trim((string)post('district'));
$roles = array_values(array_intersect(array_keys(system_roles()), array_map('strval', (array)($_POST['roles'] ?? []))));
$password = (string)post('password');
$back = post('back') === 'user' && $id !== '' ? '/?page=user&id=' . urlencode($id) : '/?page=users';

if ($id === $user['id'] && !in_array('admin', $roles, true)) {
    array_unshift($roles, 'admin');
}
$rolesText = $roles ? implode(', ', array_map('role_label', $roles)) : 'без общесистемных ролей';
$oldDistrict = '';
if ($id !== '') {
    $d = $pdo->prepare('SELECT district FROM users WHERE id = ?');
    $d->execute([$id]);
    $oldDistrict = (string)$d->fetchColumn();
}
if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $district === '' || (!dict_has($pdo, 'districts', $district) && $district !== $oldDistrict)) {
    flash_set('danger', 'Проверьте ФИО, email и район');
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
    $newId = new_id('usr_');
    $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,phone,district,email_verified) VALUES (?,?,?,?,?,?,1)')
        ->execute([$newId, $email, hash_password($password), $fullName, $phone !== '' ? $phone : null, $district]);
    set_user_system_roles($pdo, $newId, $roles);
    audit($pdo, $user, 'user.create', $fullName . ' (' . $email . '), роли: ' . $rolesText, null, $newId);
    flash_set('ok', 'Пользователь создан: ' . $fullName . ' (' . $rolesText . ')');
    redirect('/?page=user&id=' . urlencode($newId));
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) {
    flash_set('danger', 'Пользователь не найден');
    redirect($back);
}
$oldRoles = user_system_roles($pdo, $id);
$pdo->prepare('UPDATE users SET full_name=?, email=?, phone=?, district=? WHERE id=?')
    ->execute([$fullName, $email, $phone !== '' ? $phone : null, $district, $id]);
set_user_system_roles($pdo, $id, $roles);
$oldRolesText = $oldRoles ? implode(', ', array_map('role_label', $oldRoles)) : 'без общесистемных ролей';
if ($password !== '') {
    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([hash_password($password), $id]);
    login_lock_clear($pdo, (string)$target['email']);
}
$diff = audit_diff(
    ['full_name' => $target['full_name'], 'email' => $target['email'], 'phone' => $target['phone'], 'district' => $target['district'] ?? '', 'role' => $oldRolesText],
    ['full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'district' => $district, 'role' => $rolesText],
    ['full_name' => 'ФИО', 'email' => 'Email', 'phone' => 'Телефон', 'district' => 'Район', 'role' => 'Роли']
);
if ($password !== '') {
    $diff .= ($diff !== '' ? '; ' : '') . 'пароль сброшен администратором';
}
if ($diff !== '') {
    audit($pdo, $user, 'user.update', $target['full_name'] . ': ' . $diff, null, $id);
}
flash_set('ok', 'Изменения сохранены' . ($password !== '' ? ', пароль обновлён' : ''));
redirect($back);
