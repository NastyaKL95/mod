<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$title = post('title') ?? '';
if ($title === '') {
    flash_set('danger', 'Укажите название программы');
    redirect('/?page=programs');
}
$values = [
    post('code') ?: '—',
    $title,
    post('kind') ?: 'ПК',
    (int)post('hours', '0'),
    post('department') ?: 'Кафедра общего образования',
];
if ($id !== '') {
    $values[] = $id;
    $pdo->prepare('UPDATE programs SET code=?, title=?, kind=?, hours=?, department=? WHERE id=?')->execute($values);
    flash_set('ok', 'Программа сохранена');
} else {
    array_unshift($values, new_id('prg_'));
    $pdo->prepare('INSERT INTO programs (id,code,title,kind,hours,department) VALUES (?,?,?,?,?,?)')->execute($values);
    flash_set('ok', 'Программа добавлена');
}
redirect('/?page=programs');
