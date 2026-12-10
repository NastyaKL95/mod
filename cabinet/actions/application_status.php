<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = application_course_id($pdo, $id);
require_course_manage($pdo, $user, $courseId);
$status = post('status') ?? '';
if (!array_key_exists($status, app_status_labels())) {
    flash_set('danger', 'Неизвестный статус заявки');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
}
$pdo->prepare('UPDATE applications SET status=?, group_id=? WHERE id=?')
    ->execute([$status, post('group_id') ?: null, $id]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
