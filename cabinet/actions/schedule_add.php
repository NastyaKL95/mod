<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$sessionType = dict_require($pdo, 'session_types', (string)post('session_type'), '', '/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
$itemId = new_id('sch_');
$room = trim((string)post('room'));
$pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id,room)
  VALUES (?,?,?,?,?,\'нет\',?,?,?,?,?)')->execute([
    $itemId, $courseId,
    post('group_id') ?: null, post('topic'), $sessionType, post('session_date'),
    (float)post('hours', '2'), post('start_time'), post('teacher_id') ?: null, $room !== '' ? mb_substr($room, 0, 100) : null,
]);
audit($pdo, $user, 'course.schedule', 'Курс ' . course_code_of($pdo, $courseId) . ': добавлено занятие ' . format_date((string)post('session_date')) . ' ' . post('start_time') . ', «' . post('topic') . '»' . ($room !== '' ? ', ауд. ' . $room : ''), $courseId);
$date = (string)post('session_date');
$conflicts = schedule_conflicts(schedule_between($pdo, $date, $date));
if (!empty($conflicts[$itemId])) {
    flash_set('warn', 'Занятие добавлено, но есть накладка: ' . implode('; ', $conflicts[$itemId]) . '. Проверьте время, преподавателя или аудиторию.');
} else {
    flash_set('ok', 'Занятие добавлено');
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
