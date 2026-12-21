<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$used = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE program_id = ?');
$used->execute([$id]);
if ((int)$used->fetchColumn() > 0) {
    flash_set('danger', 'По программе уже есть курсы — удалить её нельзя');
    redirect('/?page=program&id=' . urlencode($id));
}
$prog = get_program($pdo, $id);
$pdo->prepare('DELETE FROM programs WHERE id = ?')->execute([$id]);
if ($prog) {
    audit($pdo, $user, 'program.delete', 'Программа «' . $prog['title'] . '»', null, $id);
}
flash_set('ok', 'Программа удалена');
redirect('/?page=programs');
