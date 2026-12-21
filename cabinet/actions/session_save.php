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

if ($start === null || $end === null) {
    flash_set('danger', 'Проверьте даты сессии');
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
if (!in_array($status, course_session_statuses(), true)) {
    $status = 'планируется';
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
redirect($back);
