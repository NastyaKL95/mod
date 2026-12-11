<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=listeners';
$removeId = (string)post('remove_id');
if ($removeId !== '') {
    $pdo->prepare('DELETE FROM course_teachers WHERE course_id = ? AND teacher_id = ?')->execute([$courseId, $removeId]);
    audit($pdo, $user, 'course.teacher', 'Курс ' . course_code_of($pdo, $courseId) . ': снят преподаватель ' . audit_user_name($pdo, $removeId), $courseId);
    flash_set('ok', 'Преподаватель снят с курса');
    redirect($back);
}
[$teacherId, $error] = picked_user_id($pdo, 'teacher_id', 'teacher_email');
if ($error !== '') {
    flash_set('danger', $error);
    redirect($back);
}
if ($teacherId !== '') {
    $pdo->prepare('INSERT IGNORE INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')
        ->execute([new_id('ct_'), $courseId, $teacherId]);
    audit($pdo, $user, 'course.teacher', 'Курс ' . course_code_of($pdo, $courseId) . ': назначен преподаватель ' . audit_user_name($pdo, $teacherId), $courseId);
    flash_set('ok', 'Преподаватель назначен: ' . audit_user_name($pdo, $teacherId));
}
redirect($back);
