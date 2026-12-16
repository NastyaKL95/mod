<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') {
    redirect('/');
}
$courseId = (string)(post('course_id') ?? '');
require_course_manage($pdo, $user, $courseId);
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=listeners';
$ids = $_POST['ids'] ?? [];
if (!is_array($ids)) {
    $ids = $ids !== null && $ids !== '' ? [(string)$ids] : [];
}
$ids = array_values(array_unique(array_filter(array_map(static function ($v) {
    return trim((string)$v);
}, $ids), static function ($v) {
    return $v !== '';
})));
if (!$ids) {
    flash_set('warn', 'Отметьте хотя бы одну заявку');
    redirect($back);
}
$bulk = (string)(post('bulk') ?? '');
$allowedStatus = ['accepted', 'rejected', 'enrolled'];
$setStatus = in_array($bulk, $allowedStatus, true) ? $bulk : null;
$setGroup = $bulk === 'group';
$groupId = post('group_id');
$groupId = $groupId === '' || $groupId === null ? null : (string)$groupId;
if ($setGroup && $groupId !== null) {
    $g = $pdo->prepare('SELECT id FROM course_groups WHERE id = ? AND course_id = ?');
    $g->execute([$groupId, $courseId]);
    if (!$g->fetch()) {
        flash_set('danger', 'Группа не найдена в этом курсе');
        redirect($back);
    }
}
if (!$setStatus && !$setGroup) {
    flash_set('danger', 'Неизвестное массовое действие');
    redirect($back);
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT a.id, a.status, a.group_id, a.user_id, u.full_name, c.code AS course_code
    FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id
    WHERE a.course_id = ? AND a.id IN ($placeholders)");
$stmt->execute(array_merge([$courseId], $ids));
$rows = $stmt->fetchAll();
if (!$rows) {
    flash_set('warn', 'Выбранные заявки не найдены');
    redirect($back);
}

$labels = app_status_labels();
$changed = 0;
$notified = 0;
$changedIds = [];
$groupName = 'без группы';
if ($setGroup && $groupId !== null) {
    $gn = $pdo->prepare('SELECT name FROM course_groups WHERE id = ?');
    $gn->execute([$groupId]);
    $groupName = (string)($gn->fetchColumn() ?: 'без группы');
}

foreach ($rows as $row) {
    $updates = [];
    $params = [];
    $changes = [];
    if ($setStatus && (string)$row['status'] !== $setStatus) {
        $updates[] = 'status = ?';
        $params[] = $setStatus;
        $changes[] = ($labels[$row['status']] ?? $row['status']) . ' → ' . $labels[$setStatus];
    }
    if ($setGroup && (string)($row['group_id'] ?? '') !== (string)($groupId ?? '')) {
        $updates[] = 'group_id = ?';
        $params[] = $groupId;
        $changes[] = 'группа: ' . $groupName;
    }
    if (!$updates) {
        continue;
    }
    $params[] = $row['id'];
    $pdo->prepare('UPDATE applications SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
    $changed++;
    $changedIds[] = (string)$row['id'];
    if ($setStatus && (string)$row['status'] !== $setStatus) {
        notify_application_status($pdo, (string)$row['id'], $setStatus);
        $notified++;
    }
    audit($pdo, $user, 'application.bulk', $row['full_name'] . ' (курс ' . $row['course_code'] . '): ' . implode(', ', $changes), $courseId, $row['id']);
}

@set_time_limit(300);
$moodle = moodle_sync_after_change($pdo, $courseId, $changedIds);
$moodleText = moodle_summary_text($moodle);
$moodleText = $moodleText !== '' ? '; ' . $moodleText : '';

if ($changed === 0) {
    flash_set('warn', 'Изменений нет — выбранные заявки уже в нужном состоянии');
} elseif ($setStatus) {
    flash_set($moodle && $moodle['errors'] ? 'warn' : 'ok', 'Обновлено заявок: ' . $changed . ' → «' . $labels[$setStatus] . '»' . ($notified ? ', писем: ' . $notified : '') . $moodleText);
} else {
    flash_set($moodle && $moodle['errors'] ? 'warn' : 'ok', 'Группа «' . $groupName . '» присвоена ' . $changed . ' ' . plural_ru($changed, 'слушателю', 'слушателям', 'слушателям') . $moodleText);
}
redirect($back);
