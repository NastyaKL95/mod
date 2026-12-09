<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (request_method() !== 'POST') redirect('/?page=login');
$email = mb_strtolower(post('email') ?? '');
$password = post('password') ?? '';
$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email)=? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !$user['password_hash'] || !verify_password($password, $user['password_hash'])) {
    flash_set('danger', 'Неверный email или пароль');
    redirect('/?page=login');
}
login_user($user['id']);
redirect('/');
