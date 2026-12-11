<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user)) redirect('/');
$courseId = $_GET['course_id'] ?? '';
$reportId = $_GET['report_id'] ?? '';
if (!isset(reports_list()[$reportId])) {
    http_response_code(404);
    echo 'Отчет не найден';
    exit;
}
$course = get_course($pdo, $courseId);
if (!$course || !user_can_manage_course($user, $course)) {
    http_response_code(404);
    echo 'Курс не найден';
    exit;
}
try {
    $binary = build_report_docx($pdo, $reportId, $course, (string)($_GET['variant'] ?? ''));
} catch (Throwable $e) {
    flash_set('danger', 'Не удалось сформировать документ по шаблону: ' . $e->getMessage());
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=reports');
}
audit($pdo, $user, 'report.download', reports_list()[$reportId] . ' — курс ' . $course['code'], $courseId, $reportId);
try {
    send_document($binary, reports_list()[$reportId] . ' — ' . $course['code']);
} catch (Throwable $e) {
    flash_set('danger', $e->getMessage());
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=reports');
}
