<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$old = frdo_settings($pdo);
$area = trim((string)post('area'));
$len = (int)post('series_len', '0');
frdo_settings_save($pdo, $area, $len);
$new = frdo_settings($pdo);
audit($pdo, $user, 'print.frdo_settings', 'Область деятельности: «' . $old['area'] . '» → «' . $new['area'] . '»; серия бланка: ' . $old['series_len'] . ' → ' . $new['series_len'] . ' симв.');
flash_set('ok', 'Настройки выгрузки ФРДО сохранены');
redirect('/?page=frdo');
