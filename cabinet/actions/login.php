<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (request_method() !== 'POST') redirect('/?page=login');
$email = mb_strtolower(post('email') ?? '');
$password = post('password') ?? '';
$ip = client_ip();

$wait = login_lock_seconds($pdo, $email, $ip);
if ($wait > 0) {
    audit($pdo, null, 'auth.login_blocked', 'Попытка входа во время блокировки: ' . $email);
    flash_set('danger', 'Слишком много неудачных попыток входа. Повторите через ' . max(1, (int)ceil($wait / 60)) . ' ' . plural_ru(max(1, (int)ceil($wait / 60)), 'минуту', 'минуты', 'минут') . ' или обратитесь к администратору.');
    redirect('/?page=login');
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email)=? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
if (!$user || !$user['password_hash'] || !verify_password($password, $user['password_hash'])) {
    login_attempt_record($pdo, $email, $ip, false);
    audit($pdo, null, 'auth.login_failed', 'Неверный пароль или email: ' . $email);
    $left = LOGIN_MAX_FAILS_PER_EMAIL - login_fail_count($pdo, $email);
    if ($left <= 0) {
        flash_set('danger', 'Неверный email или пароль. Вход заблокирован на ' . LOGIN_LOCK_MINUTES . ' минут — повторите позже или обратитесь к администратору.');
    } else {
        flash_set('danger', 'Неверный email или пароль' . ($left <= 2 ? '. Осталось попыток: ' . $left . ', затем вход будет заблокирован на ' . LOGIN_LOCK_MINUTES . ' минут' : ''));
    }
    redirect('/?page=login');
}
login_attempt_record($pdo, $email, $ip, true);
login_user($user['id']);
audit($pdo, $user, 'auth.login', 'Вход в кабинет');
redirect(after_auth_url($user));
