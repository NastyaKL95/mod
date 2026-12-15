<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$back = '/?page=org-requests';
$req = org_access_find($pdo, (string)post('id'));
if (!$req) {
    flash_set('danger', 'Заявка не найдена');
    redirect($back);
}
$note = trim((string)post('note'));
try {
    if ((string)post('decision') === 'approve') {
        org_access_approve($pdo, $req, $user, $note);
        flash_set('ok', $req['full_name'] . ' назначен(а) ответственным от «' . $req['org_name'] . '». Письмо о решении отправлено.');
    } elseif ((string)post('decision') === 'reject') {
        if ($note === '') {
            flash_set('danger', 'Напишите причину отказа — заявитель увидит её в письме');
            redirect($back);
        }
        org_access_reject($pdo, $req, $user, $note);
        flash_set('ok', 'Заявка отклонена');
    }
} catch (RuntimeException $e) {
    flash_set('danger', $e->getMessage());
}
redirect($back);
