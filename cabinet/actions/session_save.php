<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') {
    redirect('/');
}
$courseId = (string)(post('course_id') ?? '');
$course = require_course_manage($pdo, $user, $courseId);
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=sessions';
if (!course_shows_sessions($pdo, $course) && !course_is_pp($course)) {
    flash_set('danger', 'Сессии ведутся у курсов профессиональной переподготовки');
    redirect('/?page=course&id=' . urlencode($courseId));
}

$id = trim((string)(post('id') ?? ''));
$number = (int)post('number', '0');
$title = trim((string)(post('title') ?? ''));
$start = normalize_date((string)(post('start_date') ?? ''));
$end = normalize_date((string)(post('end_date') ?? ''));
$hours = (int)post('hours', '0');
$status = (string)(post('status') ?? 'планируется');
$notes = trim((string)(post('notes') ?? ''));

if ($start === null || $end === null || $start === '' || $end === '') {
    flash_set('danger', 'Укажите даты начала и окончания сессии');
    redirect($back);
}
if ($start !== '' && $end !== '' && $start > $end) {
    flash_set('danger', 'Дата окончания сессии не может быть раньше даты начала');
    redirect($back);
}
if ($hours < 0 || $hours > 5000) {
    flash_set('danger', 'Объём сессии в часах выглядит неверно');
    redirect($back);
}
if ($status !== 'отменена') {
    $status = course_session_status_from_dates($start !== '' ? $start : null, $end !== '' ? $end : null);
}
if ($title === '') {
    $title = $number > 0 ? $number . ' сессия' : '';
}
$title = mb_substr($title, 0, 255);
$notes = $notes !== '' ? mb_substr($notes, 0, 2000) : null;

if ($id !== '') {
    $existing = course_session($pdo, $id);
    if (!$existing || $existing['course_id'] !== $courseId) {
        flash_set('danger', 'Сессия не найдена');
        redirect($back);
    }
    if ($number < 1) {
        $number = (int)$existing['number'];
    }
} else {
    if ($number < 1) {
        $number = course_session_next_number($pdo, $courseId);
    }
}

$dup = $pdo->prepare('SELECT id FROM course_sessions WHERE course_id = ? AND number = ? AND id <> ?');
$dup->execute([$courseId, $number, $id !== '' ? $id : '']);
if ($dup->fetch()) {
    flash_set('danger', 'Сессия с номером ' . $number . ' уже есть');
    redirect($back);
}
if ($status !== 'отменена') {
    $overlap = course_session_overlap($pdo, $courseId, $id, $start !== '' ? $start : null, $end !== '' ? $end : null);
    if ($overlap) {
        flash_set('danger', 'Сроки пересекаются с ' . course_session_label($overlap) . ' (' . format_date($overlap['start_date']) . ' — ' . format_date($overlap['end_date']) . ')');
        redirect($back);
    }
}
if ($id !== '' && $start !== '' && $end !== '') {
    $outside = course_session_lessons_outside($pdo, $id, $start, $end);
    if ($outside > 0) {
        flash_set('danger', 'В новых сроках не помещаются занятия этой сессии: ' . $outside . '. Сначала перенесите занятия в расписании.');
        redirect($back);
    }
}

if ($id !== '') {
    $pdo->prepare('UPDATE course_sessions SET number=?, title=?, start_date=?, end_date=?, hours=?, status=?, notes=? WHERE id=? AND course_id=?')
        ->execute([$number, $title, $start !== '' ? $start : null, $end !== '' ? $end : null, $hours, $status, $notes, $id, $courseId]);
    audit($pdo, $user, 'course.session', 'Курс ' . $course['code'] . ': сохранена ' . $number . ' сессия', $courseId, $courseId);
    flash_set('ok', 'Сессия сохранена');
} else {
    $id = new_id('ses_');
    $pdo->prepare('INSERT INTO course_sessions (id, course_id, number, title, start_date, end_date, hours, status, notes)
        VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$id, $courseId, $number, $title !== '' ? $title : $number . ' сессия', $start !== '' ? $start : null, $end !== '' ? $end : null, $hours, $status, $notes]);
    audit($pdo, $user, 'course.session', 'Курс ' . $course['code'] . ': добавлена ' . $number . ' сессия', $courseId, $courseId);
    flash_set('ok', 'Сессия добавлена');
}

if (course_is_pp($course)) {
    course_sync_dates_from_sessions($pdo, $courseId);
}
$fresh = get_course($pdo, $courseId) ?: $course;
$hoursWarn = course_sessions_hours_warning($pdo, $fresh, list_course_sessions($pdo, $courseId));
if ($hoursWarn !== '') {
    flash_set('warn', 'Сессия сохранена. ' . $hoursWarn);
}
redirect($back);
