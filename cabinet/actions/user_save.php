<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$fullNameRaw = (string)post('full_name');
$emailRaw = (string)post('email');
$phoneRaw = (string)post('phone');
$district = trim((string)post('district'));
$fullName = normalize_fio($fullNameRaw);
$email = normalize_email($emailRaw);
$phone = normalize_phone($phoneRaw);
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
if ($fullName === null || $fullName === '') {
    flash_set('danger', 'Укажите ФИО кириллицей: фамилия и имя');
    redirect($back);
}
if ($email === null || $email === '') {
    flash_set('danger', 'Укажите корректный email');
    redirect($back);
}
if ($phone === null) {
    flash_set('danger', 'Телефон укажите в формате +7 (XXX) XXX-XX-XX или оставьте пустым');
    redirect($back);
}
if ($district === '' || (!dict_has($pdo, 'districts', $district) && $district !== $oldDistrict)) {
    flash_set('danger', 'Выберите район из списка');
    redirect($back);
}
if ($password !== '' && normalize_password($password) === null) {
    flash_set('danger', 'Пароль должен быть не короче ' . PASSWORD_MIN_LEN . ' символов');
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
