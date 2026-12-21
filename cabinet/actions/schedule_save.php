<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') {
    redirect('/');
}
$courseId = (string)(post('course_id') ?? '');
require_course_manage($pdo, $user, $courseId);
$itemId = trim((string)(post('id') ?? ''));
$backSession = trim((string)(post('back_session') ?? ''));
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=schedule'
    . ($backSession !== '' ? '&session=' . urlencode($backSession) : '')
    . ($itemId !== '' ? '&lesson=' . urlencode($itemId) : '');

$existing = $pdo->prepare('SELECT id FROM schedule_items WHERE id = ? AND course_id = ?');
$existing->execute([$itemId, $courseId]);
if (!$existing->fetch()) {
    flash_set('danger', 'Занятие не найдено');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
}

$date = normalize_date((string)post('session_date'));
$time = normalize_time((string)post('start_time'));
$hours = (float)post('hours', '2');
$topic = trim((string)post('topic'));
if ($date === null || $date === '' || $time === null || $time === '' || $topic === '') {
    flash_set('danger', 'Укажите дату, время и тему занятия');
    redirect($back);
}
if ($hours <= 0 || $hours > 12) {
    flash_set('danger', 'Часы занятия: от 0.5 до 12');
    redirect($back);
}
$sessionType = dict_require($pdo, 'session_types', (string)post('session_type'), '', $back);
$course = get_course($pdo, $courseId);
$courseSessionId = trim((string)(post('course_session_id') ?? ''));
$sessionRow = null;
if ($courseSessionId !== '') {
    $sessionRow = course_session($pdo, $courseSessionId);
    if (!$sessionRow || $sessionRow['course_id'] !== $courseId) {
        flash_set('danger', 'Выберите сессию этого курса');
        redirect($back);
    }
} elseif ($course && course_is_pp($course)) {
    $sessions = list_course_sessions($pdo, $courseId);
    if (count($sessions) === 1) {
        $sessionRow = $sessions[0];
        $courseSessionId = $sessionRow['id'];
    } elseif (count($sessions) > 1) {
        flash_set('danger', 'Укажите сессию, к которой относится занятие');
        redirect($back);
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
$dateError = course_session_date_error($sessionRow, $date);
if ($dateError !== '') {
    flash_set('danger', $dateError);
    redirect($back);
}

$room = trim((string)post('room'));
$pdo->prepare('UPDATE schedule_items SET group_id=?, topic=?, session_type=?, session_date=?, hours=?, start_time=?, teacher_id=?, room=?, course_session_id=?
    WHERE id=? AND course_id=?')->execute([
    post('group_id') ?: null,
    $topic,
    $sessionType,
    $date,
    $hours,
    $time,
    post('teacher_id') ?: null,
    $room !== '' ? mb_substr($room, 0, 100) : null,
    $courseSessionId !== '' ? $courseSessionId : null,
    $itemId,
    $courseId,
]);
audit($pdo, $user, 'course.schedule', 'Курс ' . course_code_of($pdo, $courseId) . ': изменено занятие ' . format_date($date) . ' ' . $time . ', «' . $topic . '»' . ($room !== '' ? ', ауд. ' . $room : ''), $courseId);

$conflicts = schedule_conflicts(schedule_between($pdo, $date, $date));
if (!empty($conflicts[$itemId])) {
    flash_set('warn', 'Занятие сохранено, но есть накладка: ' . implode('; ', $conflicts[$itemId]) . '. Проверьте время, преподавателя или аудиторию');
} else {
    flash_set('ok', 'Занятие сохранено');
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule' . ($backSession !== '' ? '&session=' . urlencode($backSession) : ''));
