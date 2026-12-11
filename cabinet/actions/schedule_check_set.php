<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$value = post('schedule_check') ?? '';
if (!in_array($value, ['не проверено', 'проверено', 'есть замечания'], true)) redirect('/?page=schedule-check');
$pdo->prepare('UPDATE courses SET schedule_check=? WHERE id=?')->execute([$value, $courseId]);
audit($pdo, $user, 'course.schedule_check', 'Курс ' . course_code_of($pdo, $courseId) . ': расписание — ' . $value, $courseId);
flash_set('ok', 'Результат проверки расписания сохранён');
redirect(post('back') === 'course' ? '/?page=course&id=' . urlencode($courseId) . '&tab=schedule' : '/?page=schedule-check');
