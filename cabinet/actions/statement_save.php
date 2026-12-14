<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$stmt = $pdo->prepare('SELECT * FROM applications WHERE id=?');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) redirect('/');
if (!is_own_application($user, $app)) {
    require_course_manage($pdo, $user, $app['course_id']);
}
$back = '/?page=application&id=' . urlencode($id);
$oldStatement = json_decode_array($app['statement_data']);
$data = statement_from_post($pdo, $back, (string)($oldStatement['district'] ?? ''));
$pdo->prepare('UPDATE applications SET statement_data=?, statement_verified=0, statement_verified_by=NULL, statement_verified_at=NULL WHERE id=?')
    ->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $id]);
$info = audit_application($pdo, $id);
audit($pdo, $user, 'application.statement', ($info['full_name'] ?? '') . ' (курс ' . ($info['course_code'] ?? '') . '): заявление сохранено', $app['course_id'], $id);
flash_set('ok', 'Заявление сохранено');
redirect($back);
