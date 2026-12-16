<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$app = find_application($pdo, (string)post('application_id'));
if (!$app || !(is_own_application($user, $app) || user_can_manage_course($user, (array)get_course($pdo, (string)$app['course_id'])))) {
    flash_set('danger', 'Нет доступа к этой заявке');
    redirect('/');
}
$back = '/?page=application&id=' . urlencode($app['id']) . '#scans';
$kinds = application_file_kinds();
$kind = (string)post('kind');
if (!isset($kinds[$kind])) {
    flash_set('danger', 'Неизвестный тип документа');
    redirect($back);
}
$existing = application_files($pdo, $app['id'])[$kind] ?? null;
$byStaff = !is_own_application($user, $app);
if ($existing && $existing['status'] === 'accepted' && !$byStaff) {
    flash_set('warn', 'Этот документ уже принят руководителем курса — загружать заново не нужно');
    redirect($back);
}
$file = $_FILES['scan'] ?? [];
$code = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || ($code === UPLOAD_ERR_OK && (int)$file['size'] > SCAN_MAX_BYTES)) {
    flash_set('danger', 'Файл слишком большой: не более ' . (int)(SCAN_MAX_BYTES / 1048576) . ' МБ. Сохраните скан в меньшем разрешении или в PDF.');
    redirect($back);
}
if ($code !== UPLOAD_ERR_OK) {
    flash_set('danger', $code === UPLOAD_ERR_NO_FILE ? 'Выберите файл скана' : 'Файл не загрузился (код ошибки ' . $code . ')');
    redirect($back);
}
$type = detect_scan_type((string)$file['tmp_name']);
if ($type === null) {
    flash_set('danger', 'Нужен скан или фото в формате PDF, JPG или PNG');
    redirect($back);
}
$dir = scans_storage_dir();
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
    flash_set('danger', 'Не удалось сохранить файл: нет папки ' . $dir);
    redirect($back);
}
$id = new_id('fil_');
$stored = $id . '.' . $type;
if (!move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $stored)) {
    flash_set('danger', 'Не удалось сохранить файл');
    redirect($back);
}
if ($existing) {
    @unlink($dir . '/' . $existing['stored_name']);
    $pdo->prepare('DELETE FROM application_files WHERE id = ?')->execute([$existing['id']]);
}
$pdo->prepare('INSERT INTO application_files (id, application_id, kind, original_name, stored_name, mime, size, status, uploaded_by, uploaded_at, reviewed_by, reviewed_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
    $id, $app['id'], $kind, mb_substr((string)$file['name'], 0, 255), $stored, scan_mime($type), (int)$file['size'],
    $byStaff ? 'accepted' : 'uploaded', $user['id'], date('Y-m-d H:i:s'), $byStaff ? $user['id'] : null, $byStaff ? date('Y-m-d H:i:s') : null,
]);
audit($pdo, $user, 'application.scan', $app['full_name'] . ' (курс ' . $app['course_code'] . '): загружен файл «' . $kinds[$kind] . '»' . ($byStaff ? ' сотрудником, сразу принят' : ''), $app['course_id'], $app['id']);
flash_set('ok', $byStaff ? 'Скан загружен и принят' : 'Скан загружен — руководитель курса проверит его');
redirect($back);
