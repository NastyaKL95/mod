<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$title = post('title') ?? '';
if ($title === '') {
    flash_set('danger', 'Укажите полное название программы');
    redirect($id !== '' ? '/?page=program&id=' . urlencode($id) : '/?page=programs');
}
$kind = post('kind') === 'ПП' ? 'ПП' : 'ПК';
$oldProgram = $id !== '' ? (get_program($pdo, $id) ?: []) : [];
$department = dict_require($pdo, 'departments', (string)post('department'), (string)($oldProgram['department'] ?? ''), $id !== '' ? '/?page=program&id=' . urlencode($id) : '/?page=programs');
$values = [
    post('code') ?: '',
    $title,
    post('short_title') ?: null,
    $kind,
    (int)post('hours', '0'),
    $department,
    post('description') ?: null,
    post('annotation') ?: null,
    post('qualification') ?: null,
];
if ($id !== '') {
    $before = get_program($pdo, $id) ?: [];
    $values[] = $id;
    $pdo->prepare('UPDATE programs SET code=?, title=?, short_title=?, kind=?, hours=?, department=?, description=?, annotation=?, qualification=? WHERE id=?')
        ->execute($values);
    $diff = audit_diff($before, get_program($pdo, $id) ?: [], ['code' => 'Код', 'title' => 'Название', 'short_title' => 'Краткое название', 'kind' => 'Вид', 'hours' => 'Часы', 'department' => 'Кафедра', 'qualification' => 'Присваиваемая квалификация']);
    if ($diff !== '') {
        audit($pdo, $user, 'program.update', 'Программа «' . $title . '»: ' . $diff, null, $id);
    }
    flash_set('ok', 'Программа сохранена');
} else {
    $id = new_id('prg_');
    array_unshift($values, $id);
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department,description,annotation,qualification) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute($values);
    audit($pdo, $user, 'program.create', 'Программа «' . $title . '» (' . $kind . ', ' . (int)post('hours', '0') . ' ч)', null, $id);
    flash_set('ok', 'Программа добавлена — добавьте темы и УТП');
}
redirect('/?page=program&id=' . urlencode($id));
