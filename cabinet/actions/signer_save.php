<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$back = '/?page=signers';
$do = (string)post('do');
$validDate = static function (string $v): bool {
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v);
};

if ($do === 'settings') {
    $name = trim(preg_replace('/\s+/u', ' ', (string)post('rector_name')));
    $basis = trim((string)post('rector_basis'));
    if (count(split_fio($name)) < 2 || $name === '' || $basis === '') {
        flash_set('danger', 'Укажите ФИО ректора и основание');
        redirect($back);
    }
    $old = rector_settings($pdo);
    rector_settings_save($pdo, $name, $basis);
    $diff = audit_diff($old, ['rector_name' => $name, 'rector_basis' => $basis], ['rector_name' => 'Ректор', 'rector_basis' => 'Основание']);
    if ($diff !== '') {
        audit($pdo, $user, 'signer.update', $diff);
    }
    flash_set('ok', 'Данные ректора сохранены');
    redirect($back);
}

$id = (string)post('id');
$old = null;
if ($do !== 'add') {
    $stmt = $pdo->prepare('SELECT * FROM rector_deputies WHERE id = ?');
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) {
        flash_set('danger', 'Замещение не найдено');
        redirect($back);
    }
}

if ($do === 'delete') {
    $pdo->prepare('DELETE FROM rector_deputies WHERE id = ?')->execute([$id]);
    audit($pdo, $user, 'signer.update', 'Удалено замещение ректора: ' . $old['full_name'] . ', ' . format_date($old['date_from']) . ' — ' . format_date($old['date_to']));
    flash_set('ok', 'Замещение удалено');
    redirect($back);
}

$name = trim(preg_replace('/\s+/u', ' ', (string)post('full_name')));
$from = (string)post('date_from');
$to = (string)post('date_to');
$orderDate = (string)post('order_date');
if ($name === '' || !$validDate($from) || !$validDate($to)) {
    flash_set('danger', 'Укажите ФИО и даты замещения');
    redirect($back);
}
if ($from > $to) {
    flash_set('danger', 'Дата начала замещения позже даты окончания');
    redirect($back);
}
if ($orderDate !== '' && !$validDate($orderDate)) {
    $orderDate = '';
}
$overlaps = rector_deputy_overlaps($pdo, $from, $to, $do === 'update' ? $id : '');
if ($overlaps) {
    $o = $overlaps[0];
    flash_set('danger', 'Период пересекается с замещением ' . $o['full_name'] . ' (' . format_date($o['date_from']) . ' — ' . format_date($o['date_to']) . ')');
    redirect($back);
}
$values = [$name, trim((string)post('position')) ?: null, $from, $to, trim((string)post('reason')) ?: null, trim((string)post('order_number')) ?: null, $orderDate ?: null];
$summary = $name . ', ' . format_date($from) . ' — ' . format_date($to) . (trim((string)post('reason')) !== '' ? ' (' . trim((string)post('reason')) . ')' : '');
if ($do === 'update') {
    $pdo->prepare('UPDATE rector_deputies SET full_name=?, position=?, date_from=?, date_to=?, reason=?, order_number=?, order_date=? WHERE id=?')->execute(array_merge($values, [$id]));
    audit($pdo, $user, 'signer.update', 'Изменено замещение ректора: ' . $summary);
    flash_set('ok', 'Замещение сохранено');
} else {
    $pdo->prepare('INSERT INTO rector_deputies (id, full_name, position, date_from, date_to, reason, order_number, order_date) VALUES (?,?,?,?,?,?,?,?)')->execute(array_merge([new_id('dep_')], $values));
    audit($pdo, $user, 'signer.update', 'Назначен исполняющий обязанности ректора: ' . $summary);
    flash_set('ok', 'Назначен исполняющий обязанности ректора: ' . $summary);
}
redirect($back);
