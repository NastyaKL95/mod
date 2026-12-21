<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$date = normalize_date((string)post('session_date'));
$time = normalize_time((string)post('start_time'));
$hours = (float)post('hours', '2');
if ($date === null || $date === '' || $time === null || $time === '') {
    flash_set('danger', 'Укажите дату и время занятия');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
}
if ($hours <= 0 || $hours > 12) {
    flash_set('danger', 'Часы занятия: от 0.5 до 12');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
}
$sessionType = dict_require($pdo, 'session_types', (string)post('session_type'), '', '/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
$course = get_course($pdo, $courseId);
$courseSessionId = trim((string)(post('course_session_id') ?? ''));
$sessionRow = null;
if ($courseSessionId !== '') {
    $sessionRow = course_session($pdo, $courseSessionId);
    if (!$sessionRow || $sessionRow['course_id'] !== $courseId) {
        flash_set('danger', 'Выберите сессию этого курса');
        redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
    }
} elseif ($course && course_is_pp($course)) {
    $sessions = list_course_sessions($pdo, $courseId);
    if (count($sessions) === 1) {
        $sessionRow = $sessions[0];
        $courseSessionId = $sessionRow['id'];
    } elseif (count($sessions) > 1) {
        flash_set('danger', 'Укажите сессию, к которой относится занятие');
        redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
    }
} else {
    $sessions = $course ? list_course_sessions($pdo, $courseId) : [];
    if (count($sessions) === 1) {
        $courseSessionId = $sessions[0]['id'];
        $sessionRow = $sessions[0];
    } else {
        $courseSessionId = '';
    }
}
$itemId = new_id('sch_');
$room = trim((string)post('room'));
$pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id,room,course_session_id)
  VALUES (?,?,?,?,?,\'нет\',?,?,?,?,?,?)')->execute([
    $itemId, $courseId,
    post('group_id') ?: null, post('topic'), $sessionType, $date,
    $hours, $time, post('teacher_id') ?: null, $room !== '' ? mb_substr($room, 0, 100) : null,
    $courseSessionId !== '' ? $courseSessionId : null,
]);
$sessionWarn = '';
if ($sessionRow && !empty($sessionRow['start_date']) && ($date < $sessionRow['start_date'] || (!empty($sessionRow['end_date']) && $date > $sessionRow['end_date']))) {
    $sessionWarn = 'Дата занятия вне сроков ' . course_session_label($sessionRow) . ' (' . format_date($sessionRow['start_date']) . ' — ' . format_date($sessionRow['end_date'] ?: $sessionRow['start_date']) . ').';
}
audit($pdo, $user, 'course.schedule', 'Курс ' . course_code_of($pdo, $courseId) . ': добавлено занятие ' . format_date($date) . ' ' . $time . ', «' . post('topic') . '»' . ($room !== '' ? ', ауд. ' . $room : ''), $courseId);

$conflicts = schedule_conflicts(schedule_between($pdo, $date, $date));
$warns = [];
if (!empty($conflicts[$itemId])) {
    $warns[] = 'есть накладка: ' . implode('; ', $conflicts[$itemId]) . '. Проверьте время, преподавателя или аудиторию';
}
if ($sessionWarn !== '') {
    $warns[] = $sessionWarn;
}
if ($warns) {
    flash_set('warn', 'Занятие добавлено, но ' . implode(' ', $warns));
} else {
    flash_set('ok', 'Занятие добавлено');
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
