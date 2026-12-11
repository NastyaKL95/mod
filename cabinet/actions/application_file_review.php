<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$stmt = $pdo->prepare('SELECT * FROM application_files WHERE id = ?');
$stmt->execute([(string)post('id')]);
$file = $stmt->fetch();
$app = $file ? find_application($pdo, (string)$file['application_id']) : null;
if (!$file || !$app || !user_can_view_application($pdo, $user, $app)) {
    flash_set('danger', 'Нет доступа к этому файлу');
    redirect('/');
}
$back = '/?page=application&id=' . urlencode($app['id']) . '#scans';
$decision = (string)post('decision');
$comment = trim((string)post('comment'));
if (!in_array($decision, ['accept', 'reject'], true)) redirect($back);
if ($decision === 'reject' && $comment === '') {
    flash_set('danger', 'Напишите, что нужно исправить — слушатель увидит комментарий');
    redirect($back);
}
$pdo->prepare('UPDATE application_files SET status = ?, comment = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?')
    ->execute([$decision === 'accept' ? 'accepted' : 'rejected', $comment !== '' ? mb_substr($comment, 0, 1000) : null, $user['id'], date('Y-m-d H:i:s'), $file['id']]);
$label = application_file_kinds()[$file['kind']] ?? $file['kind'];
audit($pdo, $user, 'application.scan', $app['full_name'] . ' (курс ' . $app['course_code'] . '): ' . $label . ' — ' . ($decision === 'accept' ? 'принят' : 'отклонён: ' . $comment), $app['course_id'], $app['id']);
if ($decision === 'reject') {
    notify_scan_rejected($pdo, $app['id'], $label, $comment, (string)$file['id'] . ':' . date('YmdHis'));
}
flash_set('ok', $decision === 'accept' ? 'Документ принят' : 'Документ отклонён, слушатель увидит комментарий');
redirect($back);
