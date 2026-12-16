<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$userId = (string)post('user_id');
$courseId = (string)post('course_id');
$role = (string)post('role');
$remove = (bool)post('remove');
$back = '/?page=user&id=' . urlencode($userId);
$stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = ?');
$stmt->execute([$userId]);
$target = $stmt->fetch();
$course = get_course($pdo, $courseId);
if (!$target || !$course || !in_array($role, ['manager', 'teacher'], true)) {
    flash_set('danger', 'Выберите курс и роль');
    redirect($back);
}
$who = $target['full_name'];
$code = $course['code'];
if ($role === 'manager') {
    if ($remove) {
        $pdo->prepare('UPDATE courses SET manager_id = NULL WHERE id = ? AND manager_id = ?')->execute([$courseId, $userId]);
        audit($pdo, $user, 'course.update', 'Курс ' . $code . ': снят руководитель ' . $who, $courseId);
        flash_set('ok', $who . ' больше не руководитель курса ' . $code);
    } else {
        $previous = (string)($course['manager_name'] ?? '');
        $pdo->prepare('UPDATE courses SET manager_id = ? WHERE id = ?')->execute([$userId, $courseId]);
        audit($pdo, $user, 'course.update', 'Курс ' . $code . ': руководитель ' . ($previous !== '' ? $previous . ' → ' : '') . $who, $courseId);
        flash_set('ok', $who . ' назначен(а) руководителем курса ' . $code . ($previous !== '' && $previous !== $who ? ' вместо ' . $previous : ''));
    }
} elseif ($remove) {
    $pdo->prepare('DELETE FROM course_teachers WHERE course_id = ? AND teacher_id = ?')->execute([$courseId, $userId]);
    audit($pdo, $user, 'course.teacher', 'Курс ' . $code . ': снят преподаватель ' . $who, $courseId);
    flash_set('ok', $who . ' снят(а) с преподавания на курсе ' . $code);
} else {
    $pdo->prepare('INSERT IGNORE INTO course_teachers (id, course_id, teacher_id) VALUES (?, ?, ?)')->execute([new_id('ct_'), $courseId, $userId]);
    audit($pdo, $user, 'course.teacher', 'Курс ' . $code . ': назначен преподаватель ' . $who, $courseId);
    flash_set('ok', $who . ' назначен(а) преподавателем курса ' . $code);
}
redirect($back);
