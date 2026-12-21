<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$item = $pdo->prepare('SELECT session_date, start_time, topic FROM schedule_items WHERE id=? AND course_id=?');
$item->execute([$id, $courseId]);
$item = $item->fetch();
$pdo->prepare('DELETE FROM schedule_items WHERE id=? AND course_id=?')->execute([$id, $courseId]);
if ($item) {
    audit($pdo, $user, 'course.schedule', 'Курс ' . course_code_of($pdo, $courseId) . ': удалено занятие ' . format_date((string)$item['session_date']) . ' ' . $item['start_time'] . ', «' . $item['topic'] . '»', $courseId);
}
$backSession = trim((string)(post('back_session') ?? ''));
redirect('/?page=course&id=' . urlencode($courseId) . '&tab=schedule' . ($backSession !== '' ? '&session=' . urlencode($backSession) : ''));
