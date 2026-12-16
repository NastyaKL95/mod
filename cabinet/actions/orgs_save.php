<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$ret = $_POST['_return'] ?? '';
$back = is_string($ret) && strpos($ret, '/?page=orgs') === 0 ? $ret : '/?page=orgs';
$do = (string)post('do');

if ($do === 'fix_names') {
    $result = edu_orgs_fix_names($pdo);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: автоправка названий — исправлено ' . $result['fixed']
        . ', на проверку ' . $result['review']);
    flash_set('ok', 'Исправлено названий: ' . $result['fixed'] . '. Осталось проверить вручную: ' . $result['review']
        . ' (короткие, «Реорганизация…», неполные аббревиатуры).');
    redirect($result['review'] > 0 ? '/?page=orgs&flag=names' : $back);
}

if ($do === 'rename') {
    $org = edu_org_get($pdo, (string)post('id'));
    if (!$org) {
        flash_set('danger', 'Организация не найдена');
        redirect($back);
    }
    $name = mb_substr(edu_org_name_normalize((string)post('name')), 0, 500);
    if ($name === '') {
        flash_set('danger', 'Укажите название');
        redirect($back);
    }
    $note = $name !== $org['name'] ? ("\n" . date('d.m.Y') . ': ' . $org['name']) : '';
    $pdo->prepare('UPDATE edu_orgs SET name = ?, old_names = CONCAT(IFNULL(old_names, \'\'), ?), updated_at = NOW() WHERE id = ?')
        ->execute([$name, $note, $org['id']]);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: переименована — ' . $org['name'] . ' → ' . $name);
    flash_set('ok', 'Название сохранено');
    redirect($back);
}

if ($do === 'add') {
    $name = mb_substr(edu_org_name_normalize((string)post('name')), 0, 500);
    $district = (string)post('district');
    if ($name === '' || !dict_has($pdo, 'districts', $district)) {
        flash_set('danger', 'Укажите название и район из справочника');
        redirect($back);
    }
    $exists = $pdo->prepare('SELECT COUNT(*) FROM edu_orgs WHERE name = ? AND district = ?');
    $exists->execute([$name, $district]);
    if ((int)$exists->fetchColumn()) {
        flash_set('warn', 'Такая организация в этом районе уже есть');
        redirect($back);
    }
    $type = in_array(post('org_type'), ['Дошкольное образование', 'Общеобразовательная', 'Дополнительное образование детей', 'Профессиональное образование', 'Другое'], true) ? (string)post('org_type') : 'Другое';
    $pdo->prepare("INSERT INTO edu_orgs (id, name, district, city, org_type, source, active, updated_at) VALUES (?, ?, ?, ?, ?, 'manual', 1, NOW())")
        ->execute([new_id('org_'), $name, $district, mb_substr(trim((string)post('city')), 0, 255), $type]);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: добавлена — ' . $name);
    flash_set('ok', 'Организация добавлена');
    redirect($back);
}

$org = edu_org_get($pdo, (string)post('id'));
if (!$org) {
    flash_set('danger', 'Организация не найдена');
    redirect($back);
}
if ($do === 'toggle') {
    $pdo->prepare('UPDATE edu_orgs SET active = 1 - active, updated_at = NOW() WHERE id = ?')->execute([$org['id']]);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: ' . ($org['active'] ? 'скрыта' : 'возвращена') . ' — ' . $org['name']);
    flash_set('ok', $org['active'] ? 'Организация скрыта из выбора' : 'Организация снова доступна');
} elseif ($do === 'inn') {
    $inn = preg_replace('/\D/', '', (string)post('inn'));
    if ($inn !== '' && !inn_valid($inn)) {
        flash_set('danger', 'ИНН должен состоять из 10 или 12 цифр с верным контрольным числом');
        redirect($back);
    }
    $pdo->prepare('UPDATE edu_orgs SET inn = ?, updated_at = NOW() WHERE id = ?')->execute([$inn, $org['id']]);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: ИНН ' . ($inn ?: 'удалён') . ' — ' . $org['name']);
    flash_set('ok', $inn !== '' ? 'ИНН сохранён' : 'ИНН удалён');
} elseif ($do === 'district') {
    $district = (string)post('district');
    if (!dict_has($pdo, 'districts', $district)) {
        flash_set('danger', 'Выберите район из справочника');
        redirect($back);
    }
    $stmt = $pdo->prepare('UPDATE edu_orgs SET district = ?, updated_at = NOW() WHERE id = ?');
    if ($org['sg_province'] !== '') {
        $stmt = $pdo->prepare('UPDATE edu_orgs SET district = ?, updated_at = NOW() WHERE sg_province = (SELECT p FROM (SELECT sg_province AS p FROM edu_orgs WHERE id = ?) t)');
    }
    $stmt->execute([$district, $org['id']]);
    audit($pdo, $user, 'dict.update', 'Образовательные организации: район «' . $district . '» для ' . ($org['sg_province'] ?: $org['name']));
    flash_set('ok', $org['sg_province'] !== '' ? 'Район назначен всем организациям «' . $org['sg_province'] . '»' : 'Район изменён');
}
redirect($back);
