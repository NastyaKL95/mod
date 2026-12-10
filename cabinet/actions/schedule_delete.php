<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$pdo->prepare('DELETE FROM schedule_items WHERE id=? AND course_id=?')->execute([$id, $courseId]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule');
