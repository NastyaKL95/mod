<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$title = post('title') ?? '';
if ($title === '') {
    flash_set('danger', 'Укажите полное название программы');
    redirect($id !== '' ? '/?page=program&id=' . urlencode($id) : '/?page=programs');
}
$kind = post('kind') === 'ПП' ? 'ПП' : 'ПК';
$values = [
    post('code') ?: '',
    $title,
    post('short_title') ?: null,
    $kind,
    (int)post('hours', '0'),
    post('department') ?: 'Кафедра общего образования',
    post('description') ?: null,
    post('annotation') ?: null,
];
if ($id !== '') {
    $values[] = $id;
    $pdo->prepare('UPDATE programs SET code=?, title=?, short_title=?, kind=?, hours=?, department=?, description=?, annotation=? WHERE id=?')
        ->execute($values);
    flash_set('ok', 'Программа сохранена');
} else {
    $id = new_id('prg_');
    array_unshift($values, $id);
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department,description,annotation) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute($values);
    flash_set('ok', 'Программа добавлена — добавьте темы и УТП');
}
redirect('/?page=program&id=' . urlencode($id));
