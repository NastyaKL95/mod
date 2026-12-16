<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
$app = find_application($pdo, (string)($_GET['app_id'] ?? ''));
if (!$app || !user_can_view_application($pdo, $user, $app)) {
    flash_set('danger', 'Документ недоступен');
    redirect('/');
}
$back = '/?page=application&id=' . urlencode($app['id']);
if (empty($app['printed_at'])) {
    flash_set('warn', 'Документ об обучении ещё не готов');
    redirect($back);
}
$course = get_course($pdo, (string)$app['course_id']);
$docId = print_doc_for_course($pdo, $course);
try {
    $binary = build_print_docx($pdo, $docId, $course, [$app], true);
    $title = ($docId === 'diploma' ? 'Диплом' : 'Удостоверение') . ' — электронная копия';
    audit($pdo, $user, 'print.download', $app['full_name'] . ' (курс ' . $app['course_code'] . '): скачана электронная копия документа', $app['course_id'], $app['id']);
    send_document($binary, $title);
} catch (Throwable $e) {
    flash_set('danger', 'Не удалось сформировать документ: ' . $e->getMessage());
    redirect($back);
}
