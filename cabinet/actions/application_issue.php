<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user) || request_method() !== 'POST') redirect('/');
$app = find_application($pdo, (string)post('id'));
$courseId = $app ? (string)$app['course_id'] : '';
$course = $app ? get_course($pdo, (string)$app['course_id']) : null;
if (!$app || !$course || ($user['role'] === 'manager' && !user_can_manage_course($user, $course))) {
    flash_set('danger', 'Нет доступа к этой заявке');
    redirect(print_url($courseId));
}
if (empty($app['printed_at'])) {
    flash_set('warn', 'Сначала отметьте печать документа');
    redirect(print_url($courseId));
}
$undo = post('undo') === '1';
$pdo->prepare('UPDATE applications SET issued_at = ?, issued_by = ? WHERE id = ?')
    ->execute([$undo ? null : date('Y-m-d H:i:s'), $undo ? null : $user['id'], $app['id']]);
audit($pdo, $user, 'print.issued', $app['full_name'] . ' (курс ' . $app['course_code'] . '): ' . ($undo ? 'отметка о выдаче снята' : 'документ выдан на руки'), $app['course_id'], $app['id']);
flash_set('ok', $undo ? 'Отметка о выдаче снята' : 'Отмечено: документ выдан ' . $app['full_name']);
redirect(print_url($courseId));
