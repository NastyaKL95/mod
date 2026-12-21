<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') {
    redirect('/');
}
$id = (string)(post('id') ?? '');
$session = course_session($pdo, $id);
if (!$session) {
    flash_set('danger', 'Сессия не найдена');
    redirect('/?page=courses');
}
$courseId = (string)$session['course_id'];
$course = require_course_manage($pdo, $user, $courseId);
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=sessions';

$count = $pdo->prepare('SELECT COUNT(*) FROM course_sessions WHERE course_id = ?');
$count->execute([$courseId]);
if ((int)$count->fetchColumn() <= 1) {
    flash_set('danger', 'У курса должна остаться хотя бы одна сессия');
    redirect($back);
}
$used = $pdo->prepare('SELECT COUNT(*) FROM schedule_items WHERE course_session_id = ?');
$used->execute([$id]);
if ((int)$used->fetchColumn() > 0) {
    flash_set('danger', 'Сначала перенесите или удалите занятия этой сессии в расписании');
    redirect($back);
}
$pdo->prepare('DELETE FROM course_sessions WHERE id = ? AND course_id = ?')->execute([$id, $courseId]);
audit($pdo, $user, 'course.session', 'Курс ' . $course['code'] . ': удалена ' . (int)$session['number'] . ' сессия', $courseId, $courseId);
if (course_is_pp($course)) {
    course_sync_dates_from_sessions($pdo, $courseId);
}
$fresh = get_course($pdo, $courseId) ?: $course;
$hoursWarn = course_sessions_hours_warning($pdo, $fresh, list_course_sessions($pdo, $courseId));
if ($hoursWarn !== '') {
    flash_set('warn', 'Сессия удалена. ' . $hoursWarn);
    redirect($back);
}
flash_set('ok', 'Сессия удалена');
redirect($back);
