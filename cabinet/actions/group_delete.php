<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$g = $pdo->prepare('SELECT name FROM course_groups WHERE id = ? AND course_id = ?');
$g->execute([$id, $courseId]);
$groupName = (string)$g->fetchColumn();
$pdo->prepare('UPDATE applications SET group_id=NULL WHERE group_id=?')->execute([$id]);
$pdo->prepare('UPDATE schedule_items SET group_id=NULL WHERE group_id=?')->execute([$id]);
$pdo->prepare('DELETE FROM course_groups WHERE id=? AND course_id=?')->execute([$id, $courseId]);
if ($groupName !== '') {
    audit($pdo, $user, 'course.group', 'Курс ' . course_code_of($pdo, $courseId) . ': удалена группа «' . $groupName . '»', $courseId);
}
flash_set('ok', 'Группа удалена');
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=groups');
