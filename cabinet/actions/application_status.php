<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
$pdo->prepare('UPDATE applications SET status=?, group_id=? WHERE id=?')
    ->execute([post('status'), post('group_id') ?: null, $id]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=listeners');
