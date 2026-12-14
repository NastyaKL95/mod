<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = application_course_id($pdo, $id);
$course = $courseId !== '' ? get_course($pdo, $courseId) : null;
if (!$course || !user_can_print_course($user, $course)) {
    flash_set('danger', 'Нет доступа к этой заявке');
    redirect(print_url($courseId));
}
$saveOnly = (bool)post('save_only');
$number = normalize_doc_number((string)(post('doc_number') ?? post('certificate_number') ?? ''));
$regNumber = normalize_doc_number((string)post('registration_number'));
if ($number === null || $regNumber === null) {
    flash_set('danger', 'Номер бланка и регистрационный номер: буквы, цифры, дефис, пробел');
    redirect(print_url($courseId));
}
$docKind = print_doc_for_course($pdo, $course);
$auto = [];
if (!$saveOnly) {
    $settings = numbering_settings($pdo);
    if ($number === '' && ($next = numbering_next($pdo, $settings, $docKind, 'blank')) !== null) {
        $number = $next;
        $auto[] = 'номер бланка';
    }
    if ($regNumber === '' && ($next = numbering_next($pdo, $settings, $docKind, 'reg')) !== null) {
        $regNumber = $next;
        $auto[] = 'рег. номер';
    }
    if ($number === '') {
        flash_set('danger', 'Укажите номер бланка — автонумерация для этого документа не настроена');
        redirect(print_url($courseId));
    }
}
foreach ([['blank', $number, 'Номер бланка'], ['reg', $regNumber, 'Регистрационный номер']] as [$field, $value, $label]) {
    if ($value !== '' && ($owner = number_owner($pdo, $field, $value, $id))) {
        flash_set('danger', $label . ' ' . $value . ' уже занят: ' . $owner['full_name'] . ' (курс ' . $owner['course_code'] . '). Укажите другой номер.');
        redirect(print_url($courseId));
    }
}
$column = $docKind === 'diploma' ? 'diploma_number' : 'certificate_number';
$pdo->prepare("UPDATE applications SET {$column}=?, registration_number=? WHERE id=?")
    ->execute([$number !== '' ? $number : null, $regNumber !== '' ? $regNumber : null, $id]);
$info = audit_application($pdo, $id);
$who = ($info['full_name'] ?? '') . ' (курс ' . $course['code'] . ')';
$numbersText = 'бланк ' . ($number !== '' ? $number : '—') . ', рег. номер ' . ($regNumber !== '' ? $regNumber : '—') . ($auto ? ' (автоматически: ' . implode(', ', $auto) . ')' : '');
if ($saveOnly) {
    audit($pdo, $user, 'print.numbers', $who . ': ' . $numbersText, $courseId, $id);
    flash_set('ok', 'Номера сохранены');
    redirect(print_url($courseId));
}
$pdo->prepare("UPDATE applications SET printed_at=?, printed_by=?,
  status=CASE WHEN status='enrolled' THEN 'completed' ELSE status END WHERE id=?")
    ->execute([date('Y-m-d H:i:s'), $user['id'], $id]);
notify_document_ready($pdo, $id);
audit($pdo, $user, 'print.mark', $who . ': напечатано, ' . $numbersText, $courseId, $id);
flash_set('ok', 'Печать отмечена: бланк ' . $number . ($regNumber !== '' ? ', рег. номер ' . $regNumber : '') . ($auto ? ' — ' . implode(' и ', $auto) . ' присвоены автоматически' : ''));
redirect(print_url($courseId));
