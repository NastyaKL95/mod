<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
$pdo->prepare('DELETE FROM schedule_items WHERE id=?')->execute([$id]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
