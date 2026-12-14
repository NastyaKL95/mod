<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user)) {
    redirect('/');
}
$courseId = (string)($_GET['course_id'] ?? '');
$course = get_course($pdo, $courseId);
if (!$course) {
    flash_set('danger', 'Курс не найден');
    redirect('/?page=courses');
}
require_course_manage($pdo, $user, $courseId);
$apps = list_applications($pdo, $courseId);
if (isset($_GET['q']) && is_string($_GET['q'])) {
    $_GET['q'] = trim($_GET['q']);
}
$filtered = list_filter($apps, ['full_name', 'email']);
if (!$filtered) {
    flash_set('warn', 'По текущему фильтру нет слушателей для выгрузки');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners' . (list_query() !== '' ? '&q=' . urlencode(list_query()) : ''));
}
audit($pdo, $user, 'report.listeners', 'Выгрузка слушателей курса ' . $course['code'] . ': ' . count($filtered));
send_xlsx(listeners_xlsx($filtered, (string)$course['code']), 'Слушатели ' . $course['code'] . ' ' . date('Y-m-d') . '.xlsx');
