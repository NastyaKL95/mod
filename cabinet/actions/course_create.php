<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$code = normalize_course_code((string)(post('code') ?? ''));
$programId = post('program_id') ?? '';
$program = $pdo->prepare('SELECT * FROM programs WHERE id=?');
$program->execute([$programId]);
$program = $program->fetch();
if ($code === null || $code === '' || !$program) {
    flash_set('danger', 'Укажите корректный код курса и программу');
    redirect('/?page=courses');
}
$start = normalize_date((string)(post('start_date') ?? ''));
$end = normalize_date((string)(post('end_date') ?? ''));
if ($start === null || $end === null) {
    flash_set('danger', 'Проверьте даты начала и окончания курса');
    redirect('/?page=courses');
}
if ($start !== '' && $end !== '' && $start > $end) {
    flash_set('danger', 'Дата окончания не может быть раньше даты начала');
    redirect('/?page=courses');
}
$year = normalize_year((string)(post('academic_year') ?: date('Y')));
if ($year === null || $year === '') {
    flash_set('danger', 'Учебный год: укажите год вида 2026 или 2026/27');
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
$utpId = post('utp_id') ?? '';
$utp = null;
if ($utpId !== '') {
    $u = $pdo->prepare('SELECT * FROM utps WHERE id = ? AND program_id = ?');
    $u->execute([$utpId, $programId]);
    $utp = $u->fetch() ?: null;
}
$hours = (int)$program['hours'];
if ($utp) {
    $h = $pdo->prepare('SELECT COALESCE(SUM(i.lecture + i.practice + i.self_work), 0) FROM utp_items i JOIN utp_modules m ON m.id = i.module_id WHERE m.utp_id = ?');
    $h->execute([$utp['id']]);
    $hours = (int)round((float)$h->fetchColumn()) ?: $hours;
}
$id = new_id('crs_');
$pdo->prepare('INSERT INTO courses (id,code,program_id,utp_id,utp_title,manager_id,academic_year,hours,status,start_date,end_date)
  VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([
    $id, $code, $programId, $utp ? $utp['id'] : null, $utp ? $utp['title'] : '', (can_oversee($user) && post('manager_id')) ? post('manager_id') : $user['id'],
    $year, $hours, $status,
    $start !== '' ? $start : null, $end !== '' ? $end : null,
]);
$pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,25)')
    ->execute([new_id('grp_'), $id, 'Группа 1']);
$created = get_course($pdo, $id);
if ($created) {
    course_ensure_default_session($pdo, $created);
}
audit($pdo, $user, 'course.create', 'Курс ' . $code . ': ' . $program['title'] . ($utp ? ', УТП «' . $utp['title'] . '»' : ''), $id, $id);
$createdPp = ($program['kind'] ?? '') === 'ПП';
flash_set('ok', $createdPp
    ? 'Курс переподготовки создан. Сроки первой сессии можно уточнить, остальные сессии добавьте на вкладке «Сессии».'
    : 'Курс создан — заполните остальные сведения');
redirect('/?page=course&id=' . urlencode($id) . ($createdPp ? '&tab=sessions' : ''));
