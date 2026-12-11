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
$pdo->prepare('UPDATE courses SET
  code=?, program_id=?, utp_id=?, utp_title=?, manager_id=?, academic_year=?, estimated_period=?,
  start_date=?, end_date=?, funding_type=?, format=?, listener_category=?, groups_planned=?,
  listeners_planned=?, location=?, hours=?, enroll_order_number=?, enroll_order_date=?,
  end_order_number=?, end_order_date=?, expel_order_number=?, expel_order_date=?,
  status=?, schedule_check=?, applications_closed=?, notes=?
  WHERE id=?')->execute([
    post('code'), $programId, $utpId !== '' ? $utpId : null, $utpTitle, $empty($managerId),
    post('academic_year'), $empty(post('estimated_period')), $empty(post('start_date')),
    $empty(post('end_date')), $funding, $format, $empty(post('listener_category')),
    (int)post('groups_planned', '0'), (int)post('listeners_planned', '0'), $empty(post('location')),
    (int)post('hours', '0'), $empty(post('enroll_order_number')), $empty(post('enroll_order_date')),
    $empty(post('end_order_number')), $empty(post('end_order_date')), $empty(post('expel_order_number')),
    $empty(post('expel_order_date')), post('status'), post('schedule_check'), post_bool('applications_closed'),
    $empty(post('notes')), $id,
]);
$after = get_course($pdo, $id);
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
]);
if ($diff !== '') {
    audit($pdo, $user, 'course.update', 'Курс ' . ($after['code'] ?? $course['code']) . ': ' . $diff, $id, $id);
}
flash_set('ok', 'Курс сохранён');
redirect('/?page=course&id=' . urlencode($id));
