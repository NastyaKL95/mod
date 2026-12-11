<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (request_method() !== 'POST') redirect('/?page=register');
$fullName = post('full_name') ?? '';
$email = mb_strtolower(post('email') ?? '');
$phone = post('phone');
$password = post('password') ?? '';
if ($fullName === '' || $email === '' || strlen($password) < 8) {
    flash_set('danger', 'Заполните ФИО, почту и пароль (от 8 символов)');
    redirect('/?page=register');
}
$exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email)=?');
$exists->execute([$email]);
if ($exists->fetch()) {
    flash_set('danger', 'Такой email уже зарегистрирован');
    redirect('/?page=register');
}
$id = new_id('usr_');
$pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,phone,email_verified) VALUES (?,?,?,?,\'listener\',?,1)')
    ->execute([$id, $email, hash_password($password), $fullName, $phone ?: null]);
login_user($id);
audit($pdo, ['id' => $id, 'full_name' => $fullName, 'role' => 'listener'], 'auth.register', 'Регистрация слушателя: ' . $fullName . ' (' . $email . ')');
$next = after_auth_url(['role' => 'listener']);
flash_set('ok', $next === '/' ? 'Аккаунт создан' : 'Аккаунт создан. Чтобы записаться на выбранный курс, нажмите «Подать заявку».');
redirect($next);
