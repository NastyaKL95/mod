<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$stmt = $pdo->prepare('SELECT * FROM applications WHERE id=?');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app || ($user['role'] === 'listener' && $app['user_id'] !== $user['id'])) redirect('/');
if ($user['role'] !== 'listener') {
    require_course_manage($pdo, $user, $app['course_id']);
}
$accepted = post_bool('accepted');
$pdo->prepare('UPDATE applications SET contract_accepted=?, contract_data=? WHERE id=?')
    ->execute([$accepted, json_encode(['accepted' => (bool)$accepted, 'accepted_at' => date('c')], JSON_UNESCAPED_UNICODE), $id]);
$info = audit_application($pdo, $id);
audit($pdo, $user, 'application.contract', ($info['full_name'] ?? '') . ' (курс ' . ($info['course_code'] ?? '') . '): договор ' . ($accepted ? 'принят' : 'не принят'), $app['course_id'], $id);
flash_set('ok', 'Договор принят');
redirect('/?page=application&id=' . urlencode($id));
