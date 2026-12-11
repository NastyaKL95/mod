<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = application_course_id($pdo, $id);
require_course_manage($pdo, $user, $courseId);
$wasPending = (audit_application($pdo, $id)['status'] ?? '') === 'pending';
$pdo->prepare("UPDATE applications SET statement_verified=1, statement_verified_by=?, statement_verified_at=NOW(),
  status=CASE WHEN status='pending' THEN 'accepted' ELSE status END WHERE id=?")
    ->execute([$user['id'], $id]);
$app = audit_application($pdo, $id);
audit($pdo, $user, 'application.verify', ($app['full_name'] ?? '') . ' (курс ' . ($app['course_code'] ?? '') . '): заявление проверено', $courseId, $id);
if ($wasPending) {
    notify_application_status($pdo, $id, 'accepted');
}
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
