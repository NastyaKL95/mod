<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
if (request_method() !== 'POST') redirect('/?page=login');
$token = (string)post('token');
$back = '/?page=reset&token=' . urlencode($token);
$target = password_reset_user($pdo, $token);
if (!$target) {
    flash_set('danger', 'Ссылка недействительна: она устарела или уже использована');
    redirect('/?page=forgot');
}
$password = (string)($_POST['password'] ?? '');
if (normalize_password($password) === null) {
    flash_set('danger', 'Пароль должен быть не короче ' . PASSWORD_MIN_LEN . ' символов');
    redirect($back);
}
if (!hash_equals($password, (string)($_POST['password2'] ?? ''))) {
    flash_set('danger', 'Пароли не совпадают');
    redirect($back);
}
password_reset_complete($pdo, $target, $password);
audit($pdo, $target, 'auth.password_reset', 'Пароль изменён по ссылке из письма');
mail_send($pdo, 'password_reset', ['email' => $target['email'], 'name' => $target['full_name'], 'id' => $target['id']], 'Пароль изменён',
    "Здравствуйте, {$target['full_name']}!\n\nПароль от кабинета комплектования изменён " . date('d.m.Y H:i') . ".\n\nЕсли это были не вы, срочно восстановите пароль и сообщите администратору.");
flash_set('ok', 'Пароль изменён — войдите с новым паролем');
redirect('/?page=login');
