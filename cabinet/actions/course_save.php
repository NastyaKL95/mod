<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$course = require_course_manage($pdo, $user, $id);
$managerId = $course['manager_id'];
if (can_oversee($user)) {
    [$managerId, $pickError] = picked_user_id($pdo, 'manager_id', 'manager_email');
    if ($pickError !== '') {
        flash_set('danger', $pickError);
        redirect('/?page=course&id=' . urlencode($id));
    }
}
$back = '/?page=course&id=' . urlencode($id);
$funding = dict_require($pdo, 'funding_types', (string)post('funding_type'), (string)$course['funding_type'], $back);
$format = dict_require($pdo, 'formats', (string)post('format'), (string)$course['format'], $back);
$programId = post('program_id') ?? '';
$utpId = post('utp_id') ?? '';
$utpTitle = '';
if ($utpId !== '') {
    $u = $pdo->prepare('SELECT title FROM utps WHERE id = ? AND program_id = ?');
    $u->execute([$utpId, $programId]);
    $utpTitle = (string)$u->fetchColumn();
    if ($utpTitle === '') {
        $utpId = '';
    }
}
$empty = static function (?string $v) { return ($v === null || $v === '') ? null : $v; };
$code = normalize_course_code((string)post('code'));
if ($code === null || $code === '') {
    flash_set('danger', 'Проверьте код курса');
    redirect($back);
}
$kindStmt = $pdo->prepare('SELECT kind FROM programs WHERE id = ?');
$kindStmt->execute([$programId]);
$programKind = (string)$kindStmt->fetchColumn();
$isPp = $programKind === 'ПП';
if ($isPp) {
    $start = (string)($course['start_date'] ?? '');
    $end = (string)($course['end_date'] ?? '');
} else {
    $start = normalize_date((string)(post('start_date') ?? ''));
    $end = normalize_date((string)(post('end_date') ?? ''));
}
$enrollDate = normalize_date((string)(post('enroll_order_date') ?? ''));
$endOrderDate = normalize_date((string)(post('end_order_date') ?? ''));
$expelDate = normalize_date((string)(post('expel_order_date') ?? ''));
if ($start === null || $end === null || $enrollDate === null || $endOrderDate === null || $expelDate === null) {
    flash_set('danger', 'Проверьте даты курса и приказов');
    redirect($back);
}
if ($start !== '' && $end !== '' && $start > $end) {
    flash_set('danger', 'Дата окончания не может быть раньше даты начала');
    redirect($back);
}
$year = normalize_year((string)(post('academic_year') ?? ''));
if ($year === null || $year === '') {
    flash_set('danger', 'Учебный год: укажите год вида 2026 или 2026/27');
    redirect($back);
}
$hours = $isPp ? (int)$course['hours'] : (int)post('hours', '0');
if ($hours < 0 || $hours > 5000) {
    flash_set('danger', 'Объём курса в часах выглядит неверно');
    redirect($back);
}
$moodleRaw = trim((string)(post('moodle_course_id') ?? ''));
if ($moodleRaw !== '' && !ctype_digit($moodleRaw)) {
    flash_set('danger', 'ID курса в Moodle — это число из адреса курса (course/view.php?id=…)');
    redirect($back);
}
$moodleCourseId = $moodleRaw === '' || (int)$moodleRaw === 0 ? null : (int)$moodleRaw;
$moodleWarn = '';
if ($moodleCourseId !== null && $moodleCourseId !== (int)($course['moodle_course_id'] ?? 0) && moodle_configured()) {
    try {
        $moodleName = moodle_course_name($moodleCourseId);
        if ($moodleName === null) {
            $moodleWarn = 'В Moodle нет курса с ID ' . $moodleCourseId . ' — проверьте номер.';
        }
    } catch (MoodleError $e) {
        $moodleWarn = 'Не удалось проверить курс в Moodle: ' . $e->getMessage();
    }
}

$scheduleCheck = (string)post('schedule_check');
if (!in_array($scheduleCheck, ['не проверено', 'проверено', 'есть замечания'], true)) {
    $scheduleCheck = (string)$course['schedule_check'];
}
$scheduleReason = trim((string)post('schedule_check_reason'));
if ($scheduleCheck === 'есть замечания' && $scheduleReason === '') {
    flash_set('danger', 'Укажите причину замечания к расписанию');
    redirect($back);
}

$pdo->prepare('UPDATE courses SET
  code=?, program_id=?, utp_id=?, utp_title=?, manager_id=?, academic_year=?, estimated_period=?,
  start_date=?, end_date=?, funding_type=?, format=?, listener_category=?, groups_planned=?,
  listeners_planned=?, location=?, hours=?, enroll_order_number=?, enroll_order_date=?,
  end_order_number=?, end_order_date=?, expel_order_number=?, expel_order_date=?,
  status=?, schedule_check=?, schedule_check_reason=?, applications_closed=?, notes=?, moodle_course_id=?
  WHERE id=?')->execute([
    $code, $programId, $utpId !== '' ? $utpId : null, $utpTitle, $empty($managerId),
    $year, $empty(post('estimated_period')), $empty($start),
    $empty($end), $funding, $format, $empty(post('listener_category')),
    (int)post('groups_planned', '0'), (int)post('listeners_planned', '0'), $empty(post('location')),
    $hours, $empty(post('enroll_order_number')), $empty($enrollDate),
    $empty(post('end_order_number')), $empty($endOrderDate), $empty(post('expel_order_number')),
    $empty($expelDate), post('status'), $scheduleCheck,
    $scheduleCheck === 'есть замечания' ? mb_substr($scheduleReason, 0, 500) : null,
    post_bool('applications_closed'),
    $empty(post('notes')), $moodleCourseId, $id,
]);
$after = get_course($pdo, $id);
if ($after) {
    if (course_is_pp($after)) {
        course_ensure_default_session($pdo, $after);
        course_sync_dates_from_sessions($pdo, $id);
        $after = get_course($pdo, $id) ?: $after;
    } else {
        course_sync_single_session_from_course($pdo, $after);
    }
}
$named = static function (array $c) use ($pdo): array {
    $c['manager_name'] = audit_user_name($pdo, $c['manager_id'] ?? null);
    $c['applications_closed'] = !empty($c['applications_closed']) ? 'да' : 'нет';
    return $c;
};
$diff = audit_diff($named($course), $named($after ?: []), [
    'code' => 'Код', 'status' => 'Статус', 'manager_name' => 'Руководитель', 'utp_title' => 'УТП', 'hours' => 'Часы',
    'start_date' => 'Начало', 'end_date' => 'Окончание', 'location' => 'Место', 'funding_type' => 'Финансирование',
    'format' => 'Форма', 'listener_category' => 'Категория', 'groups_planned' => 'Групп по плану', 'listeners_planned' => 'Слушателей по плану',
    'enroll_order_number' => 'Приказ о зачислении №', 'enroll_order_date' => 'Приказ о зачислении от',
    'end_order_number' => 'Приказ об окончании №', 'end_order_date' => 'Приказ об окончании от',
    'expel_order_number' => 'Приказ об отчислении №', 'expel_order_date' => 'Приказ об отчислении от',
    'schedule_check' => 'Проверка расписания', 'applications_closed' => 'Приём заявок закрыт',
    'moodle_course_id' => 'ID курса в Moodle',
]);
if ($diff !== '') {
    audit($pdo, $user, 'course.update', 'Курс ' . ($after['code'] ?? $course['code']) . ': ' . $diff, $id, $id);
}
if ($moodleWarn !== '') {
    flash_set('warn', 'Курс сохранён. ' . $moodleWarn);
    redirect('/?page=course&id=' . urlencode($id));
}
flash_set('ok', 'Курс сохранён');
redirect('/?page=course&id=' . urlencode($id));
