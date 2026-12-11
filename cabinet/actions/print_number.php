<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user) || request_method() !== 'POST') redirect('/');
$courseId = (string)post('course_id');
$course = get_course($pdo, $courseId);
if (!$course || ($user['role'] === 'manager' && !user_can_manage_course($user, $course))) {
    flash_set('danger', 'Курс не найден или нет доступа');
    redirect(print_url($courseId));
}
$docKind = print_doc_for_course($pdo, $course);
$column = $docKind === 'diploma' ? 'diploma_number' : 'certificate_number';
$settings = numbering_settings($pdo);
if (($settings[$docKind]['blank'] ?? '') === '' && ($settings[$docKind]['reg'] ?? '') === '') {
    flash_set('warn', 'Автонумерация для этого документа не настроена (раздел «Нумерация»)');
    redirect(print_url($courseId));
}
$stmt = $pdo->prepare("SELECT a.id, a.{$column} AS num, a.registration_number, u.full_name FROM applications a JOIN users u ON u.id = a.user_id
    WHERE a.course_id = ? AND a.status IN ('enrolled','completed') AND a.printed_at IS NULL ORDER BY u.full_name");
$stmt->execute([$courseId]);
$takenBlank = numbering_taken($pdo, 'blank');
$takenReg = numbering_taken($pdo, 'reg');
$resBlank = [];
$resReg = [];
$update = $pdo->prepare("UPDATE applications SET {$column} = ?, registration_number = ? WHERE id = ?");
$lines = [];
foreach ($stmt->fetchAll() as $a) {
    $num = trim((string)$a['num']);
    $reg = trim((string)$a['registration_number']);
    $changed = false;
    if ($num === '' && ($next = numbering_next($pdo, $settings, $docKind, 'blank', $resBlank, $takenBlank)) !== null) {
        $num = $next;
        $changed = true;
    }
    if ($reg === '' && ($next = numbering_next($pdo, $settings, $docKind, 'reg', $resReg, $takenReg)) !== null) {
        $reg = $next;
        $changed = true;
    }
    if ($changed) {
        $update->execute([$num !== '' ? $num : null, $reg !== '' ? $reg : null, $a['id']]);
        $lines[] = $a['full_name'] . ' — ' . ($num ?: '—') . ' / ' . ($reg ?: '—');
    }
}
if (!$lines) {
    flash_set('ok', 'Всем ожидающим печати слушателям курса номера уже присвоены');
    redirect(print_url($courseId));
}
audit($pdo, $user, 'print.numbers', 'Курс ' . $course['code'] . ': автоматически присвоены номера (' . count($lines) . '): ' . implode('; ', $lines), $courseId);
flash_set('ok', 'Номера присвоены: ' . count($lines) . ' ' . plural_ru(count($lines), 'слушатель', 'слушателя', 'слушателей') . '. Теперь можно сформировать документ.');
redirect(print_url($courseId));
