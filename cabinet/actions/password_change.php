<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$password = (string)post('password');
if (!verify_password((string)post('current'), (string)$user['password_hash'])) {
    flash_set('danger', 'Текущий пароль указан неверно');
} elseif (normalize_password($password) === null) {
    flash_set('danger', 'Новый пароль должен быть не короче ' . PASSWORD_MIN_LEN . ' символов');
} elseif ($password !== (string)post('password2')) {
    flash_set('danger', 'Пароли не совпадают');
} else {
    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([hash_password($password), $user['id']]);
    audit($pdo, $user, 'auth.password', 'Пароль изменён самим пользователем', null, $user['id']);
    flash_set('ok', 'Пароль изменён');
}
redirect('/?page=profile');
