<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id)
  VALUES (?,?,?,?,?,\'нет\',?,?,?,?)')->execute([
    new_id('sch_'), $courseId,
    post('group_id') ?: null, post('topic'), post('session_type'), post('session_date'),
    (float)post('hours', '2'), post('start_time'), post('teacher_id') ?: null,
]);
audit($pdo, $user, 'course.schedule', 'Курс ' . course_code_of($pdo, $courseId) . ': добавлено занятие ' . format_date((string)post('session_date')) . ' ' . post('start_time') . ', «' . post('topic') . '»', $courseId);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
