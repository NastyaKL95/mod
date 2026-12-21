<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
$course = $pdo->prepare('SELECT status, start_date, end_date, applications_closed, manager_id FROM courses WHERE id=?');
$course->execute([$courseId]);
$course = $course->fetch();
if (!$course || !course_accepts_applications($course)) {
    flash_set('danger', 'Приём заявок на этот курс закрыт');
    redirect('/?page=apply');
}
if ((string)$course['manager_id'] === (string)$user['id'] || user_teaches_course($pdo, $user, $courseId)) {
    flash_set('danger', 'Вы руководитель или преподаватель этого курса — записаться на него слушателем нельзя');
    redirect('/?page=apply');
}
$_SESSION['ws'] = 'learn';
$check = $pdo->prepare('SELECT id FROM applications WHERE course_id=? AND user_id=?');
$check->execute([$courseId, $user['id']]);
if ($check->fetch()) redirect('/');
$id = new_id('app_');
$pdo->prepare('INSERT INTO applications (id,course_id,user_id,status) VALUES (?,?,?,\'pending\')')
    ->execute([$id, $courseId, $user['id']]);
$app = audit_application($pdo, $id);
audit($pdo, $user, 'application.create', 'Заявка на курс ' . ($app['course_code'] ?? ''), $courseId, $id);
notify_application_new($pdo, $id);
redirect('/?page=application&id=' . urlencode($id));
