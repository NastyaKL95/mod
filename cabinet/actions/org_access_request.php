<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

if (request_method() !== 'POST') redirect('/?page=org-access');
$back = '/?page=org-access';
$_SESSION['org_access_old'] = array_intersect_key($_POST, array_flip(['district', 'org_id', 'org_name', 'full_name', 'position', 'email', 'phone', 'comment']));
$fail = static function (string $msg) use ($back): void {
    flash_set('danger', $msg);
    redirect($back);
};

$ip = client_ip();
$recent = $pdo->prepare('SELECT COUNT(*) FROM org_access_requests WHERE ip = ? AND created_at >= ?');
$recent->execute([$ip, date('Y-m-d H:i:s', time() - 3600)]);
if ((int)$recent->fetchColumn() >= 5) {
    $fail('Слишком много заявок с вашего адреса за последний час. Попробуйте позже.');
}
$district = (string)post('district');
if (!dict_has($pdo, 'districts', $district)) {
    $fail('Выберите район из списка');
}
$org = edu_org_get($pdo, (string)post('org_id'));
if (!$org || !(int)$org['active']) {
    $fail('Выберите организацию из списка подсказок');
}
$fullName = normalize_fio((string)post('full_name'));
if ($fullName === null || $fullName === '') {
    $fail('Укажите ФИО кириллицей: фамилия и имя');
}
$position = trim((string)preg_replace('/\s+/u', ' ', (string)post('position')));
if ($position === '' || mb_strlen($position) > 255) {
    $fail('Укажите должность');
}
$email = normalize_email((string)post('email'));
if ($email === null || $email === '') {
    $fail('Укажите корректный email');
}
$phone = normalize_phone((string)post('phone'));
if ($phone === null) {
    $fail('Телефон укажите в формате +7 (XXX) XXX-XX-XX или оставьте пустым');
}
$password = (string)post('password');
if (post('consent') !== '1') {
    $fail('Подтвердите согласие на обработку персональных данных');
}
$comment = mb_substr(trim((string)post('comment')), 0, 1000);

$dup = $pdo->prepare("SELECT COUNT(*) FROM org_access_requests WHERE LOWER(email) = ? AND org_id = ? AND status = 'pending'");
$dup->execute([$email, $org['id']]);
if ((int)$dup->fetchColumn() > 0) {
    $fail('Заявка от этой почты на эту организацию уже на рассмотрении. Если письмо не пришло, проверьте папку «Спам».');
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
$stmt->execute([$email]);
$existing = $stmt->fetch() ?: null;
$passwordHash = null;
if ($existing) {
    if (user_is_org_rep($pdo, (string)$existing['id'], (string)$org['id'])) {
        $fail('Вы уже назначены ответственным от этой организации — просто войдите в кабинет.');
    }
    $wait = login_lock_seconds($pdo, $email, $ip);
    if ($wait > 0) {
        $fail('Слишком много неудачных попыток ввода пароля. Повторите через ' . max(1, (int)ceil($wait / 60)) . ' мин.');
    }
    if (!$existing['password_hash'] || !verify_password($password, (string)$existing['password_hash'])) {
        login_attempt_record($pdo, $email, $ip, false);
        $fail('Эта почта уже зарегистрирована в кабинете. Укажите свой текущий пароль от кабинета (или восстановите его через «Забыли пароль?» на странице входа).');
    }
} else {
    $clean = normalize_password($password);
    if ($clean === null) {
        $fail('Пароль — не короче ' . PASSWORD_MIN_LEN . ' символов');
    }
    $passwordHash = hash_password($clean);
}

$id = org_access_create($pdo, [
    'org_id' => $org['id'], 'org_name' => $org['name'], 'full_name' => $fullName, 'position' => $position, 'email' => $email,
    'phone' => $phone, 'district' => $district, 'comment' => $comment, 'password_hash' => $passwordHash,
    'existing_user_id' => $existing ? $existing['id'] : null,
]);
audit($pdo, $existing ?: ['id' => null, 'full_name' => $fullName, 'role' => 'guest'], 'org.request',
    'Заявка на доступ ответственного от «' . $org['name'] . '»: ' . $fullName . ' (' . $email . ')');
unset($_SESSION['org_access_old']);
$_SESSION['org_access_sent'] = ['email' => $email, 'org' => $org['name']];
redirect('/?page=org-access-sent');
