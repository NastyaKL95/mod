<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if ($user['role'] !== 'listener' || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
$course = $pdo->prepare('SELECT applications_closed FROM courses WHERE id=?');
$course->execute([$courseId]);
$course = $course->fetch();
if (!$course || (int)$course['applications_closed']) {
    flash_set('danger', 'Приём заявок на этот курс закрыт');
    redirect('/?page=apply');
}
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
