<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/data.php';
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
$utpStructure = !empty($course['utp_id']) ? utp_structure($pdo, $course['utp_id']) : null;
$binary = build_report_docx($reportId, $course, list_applications($pdo, $courseId), list_schedule($pdo, $courseId), $utpStructure);
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $reportId . '-' . $course['code'] . '.docx"');
header('Content-Length: ' . strlen($binary));
echo $binary;
exit;
