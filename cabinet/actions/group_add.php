<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,?)')
    ->execute([new_id('grp_'), $courseId, post('name') ?: 'Группа', (int)post('capacity', '25')]);
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=groups');
