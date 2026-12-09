<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
$pdo->prepare("UPDATE applications SET statement_verified=1, statement_verified_by=?, statement_verified_at=NOW(),
  status=CASE WHEN status='pending' THEN 'accepted' ELSE status END WHERE id=?")
    ->execute([$user['id'], $id]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
