<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = application_course_id($pdo, $id);
require_course_manage($pdo, $user, $courseId);
$status = post('status') ?? '';
if (!array_key_exists($status, app_status_labels())) {
    flash_set('danger', 'Неизвестный статус заявки');
    redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
}
$groupId = post('group_id') ?: null;
if ($groupId !== null) {
    $group = $pdo->prepare('SELECT id FROM course_groups WHERE id = ? AND course_id = ?');
    $group->execute([$groupId, $courseId]);
    if (!$group->fetch()) {
        flash_set('danger', 'Группа не найдена в этом курсе');
        redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
    }
}
$before = audit_application($pdo, $id);
$pdo->prepare('UPDATE applications SET status=?, group_id=? WHERE id=?')
    ->execute([$status, $groupId, $id]);
$labels = app_status_labels();
$changes = [];
if (($before['status'] ?? '') !== $status) {
    $changes[] = ($labels[$before['status'] ?? ''] ?? ($before['status'] ?? '—')) . ' → ' . $labels[$status];
}
if ((string)($before['group_id'] ?? '') !== (string)(post('group_id') ?? '')) {
    $g = $pdo->prepare('SELECT name FROM course_groups WHERE id = ?');
    $g->execute([post('group_id')]);
    $changes[] = 'группа: ' . ((string)$g->fetchColumn() ?: 'без группы');
}
if (($before['status'] ?? '') !== $status) {
    notify_application_status($pdo, $id, $status);
}
if ($changes) {
    audit($pdo, $user, 'application.status', ($before['full_name'] ?? '') . ' (курс ' . ($before['course_code'] ?? '') . '): ' . implode(', ', $changes), $courseId, $id);
    $moodle = moodle_sync_after_change($pdo, $courseId, [$id]);
    if ($moodle && $moodle['errors']) {
        flash_set('warn', 'Moodle: ' . implode('; ', array_values($moodle['errors'])));
    } elseif ($moodle && moodle_summary_text($moodle) !== '') {
        flash_set('ok', 'Сохранено, ' . moodle_summary_text($moodle));
    }
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
