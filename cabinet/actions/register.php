<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (request_method() !== 'POST') redirect('/?page=register');
$back = '/?page=register';
$fullName = normalize_fio((string)post('full_name'));
if ($fullName === null || $fullName === '') {
    fail_input('Укажите ФИО кириллицей: фамилия и имя', $back);
}
$email = normalize_email((string)post('email'));
if ($email === null || $email === '') {
    fail_input('Укажите корректный email', $back);
}
$phone = normalize_phone((string)post('phone'));
if ($phone === null) {
    fail_input('Телефон укажите в формате +7 (XXX) XXX-XX-XX или оставьте пустым', $back);
}
$password = normalize_password((string)post('password'));
if ($password === null) {
    fail_input('Пароль — не короче ' . PASSWORD_MIN_LEN . ' символов', $back);
}
$district = (string)post('district');
if (!dict_has($pdo, 'districts', $district)) {
    fail_input('Выберите район из списка', $back);
}
$exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email)=?');
$exists->execute([$email]);
if ($exists->fetch()) {
    fail_input('Такой email уже зарегистрирован', $back);
}
$id = new_id('usr_');
$pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,phone,district,email_verified) VALUES (?,?,?,?,\'listener\',?,?,1)')
    ->execute([$id, $email, hash_password($password), $fullName, $phone !== '' ? $phone : null, $district]);
login_user($id);
audit($pdo, ['id' => $id, 'full_name' => $fullName, 'role' => 'listener'], 'auth.register', 'Регистрация слушателя: ' . $fullName . ' (' . $email . ')');
$next = after_auth_url(['role' => 'listener']);
flash_set('ok', $next === '/' ? 'Аккаунт создан' : 'Аккаунт создан. Чтобы записаться на выбранный курс, нажмите «Подать заявку».');
redirect($next);
