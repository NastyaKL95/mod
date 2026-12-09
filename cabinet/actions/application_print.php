<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$pdo->prepare("UPDATE applications SET certificate_number=?, printed_at=NOW(), printed_by=?,
  status=CASE WHEN status='enrolled' THEN 'completed' ELSE status END WHERE id=?")
    ->execute([post('certificate_number'), $user['id'], $id]);
flash_set('ok', 'Печать отмечена');
redirect('/?page=print');
