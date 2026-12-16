<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$old = numbering_settings($pdo);
$new = [];
$errors = [];
$titles = ['certificate' => 'Удостоверение', 'diploma' => 'Диплом'];
foreach (numbering_defaults() as $doc => $fields) {
    foreach (['blank' => 'номер бланка', 'reg' => 'рег. номер'] as $field => $label) {
        $mask = trim((string)($_POST[$doc . '_' . $field] ?? ''));
        if ($err = numbering_mask_error($mask)) {
            $errors[] = $titles[$doc] . ', ' . $label . ': ' . $err;
        }
        $new[$doc][$field] = $mask;
        $new[$doc][$field . '_start'] = max(1, (int)($_POST[$doc . '_' . $field . '_start'] ?? 1));
    }
}
if ($errors) {
    flash_set('danger', 'Маски не сохранены. ' . implode('; ', $errors));
    redirect('/?page=numbering');
}
numbering_save($pdo, $new);
$changes = [];
foreach ($new as $doc => $fields) {
    foreach ($fields as $field => $value) {
        if ((string)$old[$doc][$field] !== (string)$value) {
            $changes[] = $titles[$doc] . ' ' . str_replace(['blank_start', 'reg_start', 'blank', 'reg'], ['бланк (начало)', 'рег. номер (начало)', 'бланк', 'рег. номер'], $field)
                . ': «' . $old[$doc][$field] . '» → «' . $value . '»';
        }
    }
}
audit($pdo, $user, 'print.numbering', $changes ? implode('; ', $changes) : 'Настройки нумерации сохранены без изменений');
flash_set('ok', 'Настройки нумерации сохранены');
redirect('/?page=numbering');
