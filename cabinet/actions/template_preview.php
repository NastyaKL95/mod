<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user)) redirect('/');
$docId = (string)($_GET['doc'] ?? '');
$docs = document_types();
$course = get_course($pdo, (string)($_GET['course_id'] ?? ''));
if (!isset($docs[$docId]) || !$course) {
    flash_set('danger', 'Выберите документ и курс');
    redirect('/?page=templates');
}
try {
    if ($docs[$docId]['kind'] === 'print') {
        $apps = array_values(array_filter(list_applications($pdo, $course['id']), static function ($a) {
            return in_array($a['status'], ['enrolled', 'completed'], true);
        }));
        if (!$apps) {
            $apps = [['full_name' => 'Иванова Мария Петровна', 'certificate_number' => '000000000001', 'registration_number' => '0001', 'status' => 'completed']];
        }
        $binary = build_print_docx($pdo, $docId, $course, $apps, ($_GET['bg'] ?? '1') === '1');
    } else {
        $binary = build_report_docx($pdo, $docId, $course);
    }
} catch (Throwable $e) {
    flash_set('danger', 'Ошибка при заполнении шаблона: ' . $e->getMessage());
    redirect('/?page=templates#doc-' . $docId);
}
send_docx($binary, $docs[$docId]['title'] . ' — проверка на курсе ' . $course['code'] . '.docx');
