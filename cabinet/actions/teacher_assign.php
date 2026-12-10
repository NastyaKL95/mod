<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$teacherId = post('teacher_id') ?? '';
if ($teacherId) {
    $pdo->prepare('INSERT IGNORE INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')
        ->execute([new_id('ct_'), $courseId, $teacherId]);
    audit($pdo, $user, 'course.teacher', 'Курс ' . course_code_of($pdo, $courseId) . ': назначен преподаватель ' . audit_user_name($pdo, $teacherId), $courseId);
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
