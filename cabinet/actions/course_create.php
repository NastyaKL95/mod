<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$code = post('code') ?? '';
$programId = post('program_id') ?? '';
$program = $pdo->prepare('SELECT * FROM programs WHERE id=?');
$program->execute([$programId]);
$program = $program->fetch();
if ($code === '' || !$program) {
    flash_set('danger', 'Укажите код курса и программу');
    redirect('/?page=courses');
}
$exists = $pdo->prepare('SELECT id FROM courses WHERE code=?');
$exists->execute([$code]);
if ($exists->fetch()) {
    flash_set('danger', 'Курс с таким кодом уже есть');
    redirect('/?page=courses');
}
$status = post('status') ?: 'планирование';
if (!in_array($status, ['планирование', 'комплектование', 'текущий', 'отменен', 'завершен'], true)) {
    $status = 'планирование';
}
$id = new_id('crs_');
$pdo->prepare('INSERT INTO courses (id,code,program_id,utp_title,manager_id,academic_year,hours,status,start_date,end_date)
  VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([
    $id, $code, $programId, post('utp_title') ?: mb_strtoupper($program['title']), $user['id'],
    post('academic_year') ?: date('Y'), (int)$program['hours'], $status,
    post('start_date') ?: null, post('end_date') ?: null,
]);
$pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,25)')
    ->execute([new_id('grp_'), $id, 'Группа 1']);
flash_set('ok', 'Курс создан — заполните остальные сведения');
redirect('/?page=course&id=' . urlencode($id));
