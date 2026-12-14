<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$back = '/?page=profile';
$fullName = normalize_fio((string)post('full_name'));
if ($fullName === null || $fullName === '') {
    fail_input('Укажите ФИО кириллицей: фамилия и имя', $back);
}
$phone = normalize_phone((string)post('phone'));
if ($phone === null) {
    fail_input('Телефон укажите в формате +7 (XXX) XXX-XX-XX или оставьте пустым', $back);
}
$district = (string)post('district');
if (!dict_has($pdo, 'districts', $district) && $district !== (string)($user['district'] ?? '')) {
    fail_input('Выберите район из списка', $back);
}
if ($district === '') {
    fail_input('Укажите район', $back);
}
$notify = post_bool('notify_email') ? 1 : 0;
$pdo->prepare('UPDATE users SET full_name=?, phone=?, district=?, notify_email=? WHERE id=?')->execute([$fullName, $phone !== '' ? $phone : null, $district, $notify, $user['id']]);
$diff = audit_diff(array_merge($user, ['notify_email' => (int)($user['notify_email'] ?? 1) ? 'да' : 'нет']), ['full_name' => $fullName, 'phone' => $phone, 'district' => $district, 'notify_email' => $notify ? 'да' : 'нет'], ['full_name' => 'ФИО', 'phone' => 'Телефон', 'district' => 'Район', 'notify_email' => 'Уведомления на почту']);
if ($diff !== '') {
    audit($pdo, $user, 'auth.profile', $diff, null, $user['id']);
}
flash_set('ok', 'Данные профиля сохранены');
redirect($back);
