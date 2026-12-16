<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$org = edu_org_get($pdo, (string)post('org_id'));
if (!$org) {
    flash_set('danger', 'Организация не найдена');
    redirect('/?page=orgs');
}
$back = '/?page=org&id=' . urlencode((string)$org['id']);
$do = (string)post('do');

if ($do === 'remove') {
    $stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = ?');
    $stmt->execute([(string)post('user_id')]);
    $rep = $stmt->fetch();
    if ($rep && org_rep_remove($pdo, (string)post('user_id'), (string)$org['id'])) {
        audit($pdo, $user, 'org.access', 'Снят ответственный от «' . $org['name'] . '»: ' . $rep['full_name'] . ' (' . $rep['email'] . ')', null, (string)$org['id']);
        flash_set('ok', 'Доступ снят: ' . $rep['full_name']);
    }
    redirect($back);
}

if ($do === 'assign') {
    $email = normalize_email((string)post('email'));
    if ($email === null || $email === '') {
        fail_input('Укажите корректный email', $back);
    }
    $position = mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)post('position'))), 0, 255);
    $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
    $stmt->execute([$email]);
    $target = $stmt->fetch() ?: null;
    $created = false;
    if (!$target) {
        $fullName = normalize_fio((string)post('full_name'));
        if ($fullName === null || $fullName === '') {
            fail_input('Пользователя с такой почтой нет. Чтобы создать его, укажите ФИО кириллицей', $back);
        }
        $password = normalize_password((string)post('password'));
        if ($password === null) {
            fail_input('Пользователя с такой почтой нет. Чтобы создать его, задайте пароль не короче ' . PASSWORD_MIN_LEN . ' символов', $back);
        }
        $target = ['id' => new_id('usr_'), 'full_name' => $fullName, 'email' => $email];
        $pdo->prepare("INSERT INTO users (id, email, password_hash, full_name, role, district, email_verified) VALUES (?, ?, ?, ?, 'listener', ?, 0)")
            ->execute([$target['id'], $email, hash_password($password), $fullName, $org['district'] !== '' ? $org['district'] : null]);
        $created = true;
    }
    if (!org_rep_assign($pdo, (string)$target['id'], (string)$org['id'], $position, (string)$user['id'])) {
        flash_set('warn', $target['full_name'] . ' уже назначен(а) ответственным от этой организации');
        redirect($back);
    }
    $url = site_url('/?page=login');
    mail_send($pdo, 'org_access_decision', ['email' => $target['email'], 'name' => $target['full_name'], 'id' => $target['id']], 'Доступ для образовательной организации открыт',
        "Здравствуйте, {$target['full_name']}!\n\nИРО Забайкальского края назначил вас ответственным от организации «{$org['name']}».\n\n"
        . ($created ? "Для входа используйте эту почту и пароль, который вам сообщили в институте; сменить его можно через «Забыли пароль?» на странице входа." : 'Войдите в кабинет по своей почте и паролю.')
        . " В разделе «Моя организация» видно обучение сотрудников вашей организации на курсах ИРО.\n\n{$url}",
        ['button' => ['Войти в кабинет', $url], 'key' => 'org_rep:' . $target['id'] . ':' . $org['id'] . ':' . date('YmdHis')]);
    audit($pdo, $user, 'org.access', 'Назначен ответственный от «' . $org['name'] . '»: ' . $target['full_name'] . ' (' . $email . ')' . ($created ? ', создан пользователь' : ''), null, (string)$org['id']);
    flash_set('ok', $target['full_name'] . ' назначен(а) ответственным' . ($created ? ' (создан новый пользователь)' : ''));
}
redirect($back);
