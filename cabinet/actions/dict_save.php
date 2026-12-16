<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user) || request_method() !== 'POST') redirect('/');
$catalog = dict_catalog();
$dict = (string)post('dict');
if (!isset($catalog[$dict])) redirect('/?page=dicts');
$back = '/?page=dicts&dict=' . urlencode($dict);
$title = $catalog[$dict]['title'];
$do = (string)post('do');
$item = null;
if ($do !== 'add') {
    $stmt = $pdo->prepare('SELECT * FROM dict_items WHERE id = ? AND dict = ?');
    $stmt->execute([(string)post('id'), $dict]);
    $item = $stmt->fetch();
    if (!$item) {
        flash_set('danger', 'Значение не найдено');
        redirect($back);
    }
}
$exists = $pdo->prepare('SELECT id FROM dict_items WHERE dict = ? AND value = ?');

switch ($do) {
    case 'add':
        $max = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM dict_items WHERE dict = ' . $pdo->quote($dict))->fetchColumn();
        $added = [];
        foreach (preg_split('/\R/u', (string)($_POST['values'] ?? '')) as $v) {
            $v = mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, 255);
            if ($v === '' || in_array($v, $added, true)) continue;
            $exists->execute([$dict, $v]);
            if ($exists->fetch()) continue;
            $max += 10;
            $pdo->prepare('INSERT INTO dict_items (id, dict, value, sort_order) VALUES (?, ?, ?, ?)')->execute([new_id('dct_'), $dict, $v, $max]);
            $added[] = $v;
        }
        if ($added) {
            audit($pdo, $user, 'dict.update', $title . ': добавлено — ' . implode(', ', $added));
            flash_set('ok', 'Добавлено значений: ' . count($added));
        } else {
            flash_set('warn', 'Новых значений нет — такие уже есть в справочнике');
        }
        break;
    case 'rename':
        $new = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)post('value'))), 0, 255);
        if ($new === '' || $new === $item['value']) redirect($back);
        $exists->execute([$dict, $new]);
        if ($exists->fetch()) {
            flash_set('danger', 'Значение «' . $new . '» уже есть в справочнике');
            redirect($back);
        }
        $used = dict_usage_count($pdo, $dict, (string)$item['value']);
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE dict_items SET value = ? WHERE id = ?')->execute([$new, $item['id']]);
        dict_rename_usage($pdo, $dict, (string)$item['value'], $new);
        $pdo->commit();
        audit($pdo, $user, 'dict.update', $title . ': «' . $item['value'] . '» → «' . $new . '»' . ($used ? ', обновлено записей: ' . $used : ''));
        flash_set('ok', 'Переименовано' . ($used ? ', обновлено записей: ' . $used : ''));
        break;
    case 'toggle':
        $pdo->prepare('UPDATE dict_items SET active = 1 - active WHERE id = ?')->execute([$item['id']]);
        audit($pdo, $user, 'dict.update', $title . ': «' . $item['value'] . '» ' . ((int)$item['active'] ? 'скрыто из выбора' : 'снова показывается'));
        flash_set('ok', (int)$item['active'] ? 'Значение скрыто из выбора' : 'Значение снова доступно для выбора');
        break;
    case 'move':
        $items = dict_items($pdo, $dict);
        $ids = array_column($items, 'id');
        $pos = array_search($item['id'], $ids, true);
        $to = post('dir') === 'up' ? $pos - 1 : $pos + 1;
        if ($pos !== false && isset($ids[$to])) {
            [$ids[$pos], $ids[$to]] = [$ids[$to], $ids[$pos]];
            $upd = $pdo->prepare('UPDATE dict_items SET sort_order = ? WHERE id = ?');
            foreach ($ids as $i => $itemId) {
                $upd->execute([($i + 1) * 10, $itemId]);
            }
        }
        break;
    case 'delete':
        if (dict_usage_count($pdo, $dict, (string)$item['value']) > 0) {
            flash_set('danger', 'Значение используется — его можно только скрыть');
            redirect($back);
        }
        $pdo->prepare('DELETE FROM dict_items WHERE id = ?')->execute([$item['id']]);
        audit($pdo, $user, 'dict.update', $title . ': удалено «' . $item['value'] . '»');
        flash_set('ok', 'Значение удалено');
        break;
}
redirect($back);
