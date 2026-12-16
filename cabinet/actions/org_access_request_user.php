<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);

$back = '/?page=org-request';
if (request_method() !== 'POST') redirect($back);
$_SESSION['org_request_old'] = array_intersect_key($_POST, array_flip(['district', 'org_id', 'org_name', 'position', 'phone', 'comment']));
$fail = static function (string $msg) use ($back): void {
    flash_set('danger', $msg);
    redirect($back);
};

$recent = $pdo->prepare('SELECT COUNT(*) FROM org_access_requests WHERE existing_user_id = ? AND created_at >= ?');
$recent->execute([$user['id'], date('Y-m-d H:i:s', time() - 3600)]);
if ((int)$recent->fetchColumn() >= 5) {
    $fail('Слишком много заявок за последний час. Попробуйте позже.');
}
$district = (string)post('district');
if (!dict_has($pdo, 'districts', $district)) {
    $fail('Выберите район из списка');
}
$org = edu_org_get($pdo, (string)post('org_id'));
if (!$org || !(int)$org['active']) {
    $fail('Выберите организацию из списка подсказок');
}
$position = trim((string)preg_replace('/\s+/u', ' ', (string)post('position')));
if ($position === '' || mb_strlen($position) > 255) {
    $fail('Укажите должность');
}
$phone = normalize_phone((string)post('phone'));
if ($phone === null) {
    $fail('Телефон укажите в формате +7 (XXX) XXX-XX-XX или оставьте пустым');
}
if (post('consent') !== '1') {
    $fail('Подтвердите, что назначены ответственным от организации');
}
$comment = mb_substr(trim((string)post('comment')), 0, 1000);

if (user_is_org_rep($pdo, (string)$user['id'], (string)$org['id'])) {
    $fail('Вы уже ответственный от этой организации — она в разделе «Моя организация».');
}
$dup = $pdo->prepare("SELECT COUNT(*) FROM org_access_requests WHERE existing_user_id = ? AND org_id = ? AND status = 'pending'");
$dup->execute([$user['id'], $org['id']]);
if ((int)$dup->fetchColumn() > 0) {
    $fail('Заявка на эту организацию уже на рассмотрении.');
}

org_access_create($pdo, [
    'org_id' => $org['id'], 'org_name' => $org['name'], 'full_name' => (string)$user['full_name'], 'position' => $position,
    'email' => mb_strtolower((string)$user['email']), 'phone' => $phone, 'district' => $district, 'comment' => $comment,
    'password_hash' => null, 'existing_user_id' => $user['id'], 'verified' => true,
]);
audit($pdo, $user, 'org.request', 'Заявка на доступ ответственного от «' . $org['name'] . '» из кабинета: ' . $user['full_name'] . ' (' . $user['email'] . ')');
unset($_SESSION['org_request_old']);
flash_set('ok', 'Заявка отправлена в ИРО. Когда её рассмотрят, придёт письмо, а в меню появится раздел «Моя организация».');
redirect($back);
