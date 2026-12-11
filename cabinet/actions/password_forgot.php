<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
if (request_method() !== 'POST') redirect('/?page=forgot');
$email = mb_strtolower(trim((string)post('email')));
$done = 'Если такая почта зарегистрирована, на неё отправлено письмо со ссылкой для смены пароля. Проверьте также папку «Спам».';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('danger', 'Укажите корректный email');
    redirect('/?page=forgot');
}
$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
$stmt->execute([$email]);
$found = $stmt->fetch();
if ($found) {
    $token = password_reset_create($pdo, $found, client_ip());
    if ($token !== null) {
        $url = site_url('/?page=reset&token=' . $token);
        mail_send($pdo, 'password_reset', ['email' => $found['email'], 'name' => $found['full_name'], 'id' => $found['id']], 'Восстановление пароля',
            "Здравствуйте, {$found['full_name']}!\n\nКто-то (возможно, вы) запросил смену пароля в кабинете комплектования ИРО Забайкальского края.\n\nЧтобы задать новый пароль, перейдите по ссылке — она действует " . PASSWORD_RESET_TTL_MINUTES . " минут:\n{$url}\n\nЕсли вы не запрашивали смену пароля, просто проигнорируйте это письмо.",
            ['button' => ['Задать новый пароль', $url]]);
        audit($pdo, $found, 'auth.password_reset', 'Запрошена ссылка для смены пароля');
    }
}
flash_set('ok', $done);
redirect('/?page=forgot');
