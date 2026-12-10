<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = application_course_id($pdo, $id);
$course = $courseId !== '' ? get_course($pdo, $courseId) : null;
if (!$course || ($user['role'] === 'manager' && !user_can_manage_course($user, $course))) {
    flash_set('danger', 'Нет доступа к этой заявке');
    redirect('/?page=print');
}
$number = trim((string)(post('doc_number') ?? post('certificate_number') ?? ''));
$regNumber = trim((string)post('registration_number'));
$column = print_doc_for_course($pdo, $course) === 'diploma' ? 'diploma_number' : 'certificate_number';
$pdo->prepare("UPDATE applications SET {$column}=?, registration_number=? WHERE id=?")
    ->execute([$number !== '' ? $number : null, $regNumber !== '' ? $regNumber : null, $id]);
if (post('save_only')) {
    flash_set('ok', 'Номера сохранены');
    redirect('/?page=print');
}
$pdo->prepare("UPDATE applications SET printed_at=NOW(), printed_by=?,
  status=CASE WHEN status='enrolled' THEN 'completed' ELSE status END WHERE id=?")
    ->execute([$user['id'], $id]);
flash_set('ok', 'Печать отмечена');
redirect('/?page=print');
