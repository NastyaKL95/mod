<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user)) {
    redirect('/');
}
$status = (string)($_GET['status'] ?? '');
$courses = courses_for($pdo, $user, $status !== '' ? $status : null);
$cfFields = ['q', 'kind', 'category', 'format', 'department', 'funding', 'hours', 'from', 'to', 'year'];
if (can_oversee($user)) {
    $cfFields[] = 'manager';
}
$cf = course_filters_from_request($cfFields);
$found = course_filter_apply($courses, $cf);
if (!$found) {
    flash_set('warn', 'По текущим фильтрам нет курсов для выгрузки');
    $back = $status !== '' ? '/?page=courses&status=' . urlencode($status) : '/?page=courses';
    redirect($back . '&' . http_build_query(array_filter($cf, static function ($v) { return $v !== '' && $v !== null; })));
}
if (($_GET['full'] ?? '') === '1') {
    audit($pdo, $user, 'report.courses', 'Полная выгрузка курсов (dep_courses): ' . count($found) . ' ' . plural_ru(count($found), 'курс', 'курса', 'курсов'));
    send_xlsx(courses_full_xlsx($pdo, $found), date('dmY') . '.xlsx');
}
audit($pdo, $user, 'report.courses', 'Выгрузка списка курсов: ' . count($found) . ' ' . plural_ru(count($found), 'курс', 'курса', 'курсов'));
$label = $status !== '' ? $status : 'все';
send_xlsx(courses_xlsx($found), 'Курсы (' . $label . ') ' . date('Y-m-d') . '.xlsx');
