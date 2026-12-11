<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
$app = find_application($pdo, (string)($_GET['app_id'] ?? ''));
$doc = (string)($_GET['doc'] ?? '');
if (!$app || !in_array($doc, ['statement', 'contract'], true) || !user_can_view_application($pdo, $user, $app)) {
    flash_set('danger', 'Документ недоступен');
    redirect('/');
}
$back = '/?page=application&id=' . urlencode($app['id']) . '#scans';
if ($doc === 'statement' && empty($app['statement_data'])) {
    flash_set('warn', 'Сначала заполните и сохраните заявление — данные из него попадут в документ');
    redirect($back);
}
try {
    $binary = build_listener_docx($pdo, $doc, $app);
    send_document($binary, document_types()[$doc]['title'] . ' — ' . $app['full_name']);
} catch (Throwable $e) {
    flash_set('danger', 'Не удалось сформировать документ: ' . $e->getMessage());
    redirect($back);
}
