<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$stmt = $pdo->prepare('SELECT * FROM application_files WHERE id = ?');
$stmt->execute([(string)post('id')]);
$file = $stmt->fetch();
$app = $file ? find_application($pdo, (string)$file['application_id']) : null;
if (!$file || !$app || $user['role'] === 'printer' || !user_can_view_application($pdo, $user, $app)) {
    flash_set('danger', 'Нет доступа к этому файлу');
    redirect('/');
}
$back = '/?page=application&id=' . urlencode($app['id']) . '#scans';
if ($user['role'] === 'listener' && $file['status'] === 'accepted') {
    flash_set('warn', 'Принятый документ удалить нельзя');
    redirect($back);
}
@unlink(scans_storage_dir() . '/' . basename((string)$file['stored_name']));
$pdo->prepare('DELETE FROM application_files WHERE id = ?')->execute([$file['id']]);
audit($pdo, $user, 'application.scan', $app['full_name'] . ' (курс ' . $app['course_code'] . '): удалён файл «' . (application_file_kinds()[$file['kind']] ?? $file['kind']) . '»', $app['course_id'], $app['id']);
flash_set('ok', 'Файл удалён');
redirect($back);
