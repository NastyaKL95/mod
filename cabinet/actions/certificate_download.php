<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user)) redirect('/');
$withBackground = ($_GET['bg'] ?? '1') === '1';
$appId = (string)($_GET['app_id'] ?? '');
$courseId = (string)($_GET['course_id'] ?? '');
$onlyWaiting = ($_GET['only'] ?? '') === 'waiting';
$variantId = (string)($_GET['variant'] ?? '');

if ($appId !== '') {
    $courseId = application_course_id($pdo, $appId);
}
$course = $courseId !== '' ? get_course($pdo, $courseId) : null;
if (!$course || ($user['role'] === 'manager' && !user_can_manage_course($user, $course))) {
    flash_set('danger', 'Курс не найден или нет доступа');
    redirect(print_url($courseId));
}
$apps = array_values(array_filter(list_applications($pdo, $courseId), static function ($a) use ($appId, $onlyWaiting) {
    if ($appId !== '') {
        return $a['id'] === $appId;
    }
    if (!in_array($a['status'], ['enrolled', 'completed'], true)) {
        return false;
    }
    return !$onlyWaiting || empty($a['printed_at']);
}));
if (!$apps) {
    flash_set('warn', 'Нет слушателей для печати по этому курсу');
    redirect(print_url($courseId));
}
$docId = print_doc_for_course($pdo, $course);
try {
    $binary = build_print_docx($pdo, $docId, $course, $apps, $withBackground, $variantId);
} catch (Throwable $e) {
    flash_set('danger', 'Не удалось сформировать документ по шаблону: ' . $e->getMessage());
    redirect(print_url($courseId));
}
$variantTitle = resolve_template($pdo, $docId, $variantId)[2];
$title = $docId === 'diploma' ? 'Дипломы' : 'Удостоверения';
$name = count($apps) === 1 ? ($docId === 'diploma' ? 'Диплом' : 'Удостоверение') . ' — ' . $apps[0]['full_name'] : $title . ' — курс ' . $course['code'];
audit($pdo, $user, 'print.download', $name . ': ' . count($apps) . ' ' . plural_ru(count($apps), 'документ', 'документа', 'документов') . ($withBackground ? ', с фоном' : ', без фона') . ($variantTitle !== '' ? ', вариант «' . $variantTitle . '»' : ''), $courseId, $appId ?: null);
try {
    send_document($binary, $name);
} catch (Throwable $e) {
    flash_set('danger', $e->getMessage());
    redirect(print_url($courseId));
}
