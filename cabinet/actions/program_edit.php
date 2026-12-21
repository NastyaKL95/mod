<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/data.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');

$do = post('do') ?? '';

function hours_post(string $key): float
{
    return max(0.0, (float)str_replace(',', '.', (string)post($key, '0')));
}

function back_to_program(string $programId, string $tab, string $utpId = ''): void
{
    redirect('/?page=program&id=' . urlencode($programId) . '&tab=' . $tab . ($utpId !== '' ? '&utp=' . urlencode($utpId) : ''));
}

function utp_program(PDO $pdo, string $utpId): string
{
    $stmt = $pdo->prepare('SELECT program_id FROM utps WHERE id = ?');
    $stmt->execute([$utpId]);
    $programId = $stmt->fetchColumn();
    if (!$programId) redirect('/?page=programs');
    return (string)$programId;
}

function module_utp(PDO $pdo, string $moduleId): string
{
    $stmt = $pdo->prepare('SELECT utp_id FROM utp_modules WHERE id = ?');
    $stmt->execute([$moduleId]);
    $utpId = $stmt->fetchColumn();
    if (!$utpId) redirect('/?page=programs');
    return (string)$utpId;
}

function next_sort(PDO $pdo, string $table, string $column, string $value): int
{
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM `{$table}` WHERE `{$column}` = ?");
    $stmt->execute([$value]);
    return (int)$stmt->fetchColumn();
}

function utp_audit(PDO $pdo, array $user, string $programId, string $text): void
{
    $program = get_program($pdo, $programId);
    audit($pdo, $user, 'program.utp', 'Программа «' . ($program['title'] ?? '') . '»: ' . $text, null, $programId);
}

function utp_title(PDO $pdo, string $utpId): string
{
    $stmt = $pdo->prepare('SELECT title FROM utps WHERE id = ?');
    $stmt->execute([$utpId]);
    return (string)$stmt->fetchColumn();
}

function topic_title(PDO $pdo, string $topicId): string
{
    $stmt = $pdo->prepare('SELECT title FROM program_topics WHERE id = ?');
    $stmt->execute([$topicId]);
    return (string)$stmt->fetchColumn();
}

switch ($do) {
    case 'topic_add':
        $programId = post('program_id') ?? '';
        if (!get_program($pdo, $programId)) redirect('/?page=programs');
        $lines = preg_split('/\r\n|\n|\r/', (string)post('title', '')) ?: [];
        $added = 0;
        $insert = $pdo->prepare('INSERT INTO program_topics (id, program_id, title) VALUES (?, ?, ?)');
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $insert->execute([new_id('top_'), $programId, $line]);
                $added++;
            }
        }
        if ($added) {
            utp_audit($pdo, $user, $programId, 'добавлено тем: ' . $added);
        }
        flash_set($added ? 'ok' : 'danger', $added ? 'Добавлено тем: ' . $added : 'Введите название темы');
        back_to_program($programId, 'topics');
        break;

    case 'topic_save':
        $stmt = $pdo->prepare('SELECT program_id FROM program_topics WHERE id = ?');
        $stmt->execute([post('id')]);
        $programId = (string)$stmt->fetchColumn();
        if ($programId === '') redirect('/?page=programs');
        if ((post('title') ?? '') !== '') {
            $oldTitle = topic_title($pdo, (string)post('id'));
            $pdo->prepare('UPDATE program_topics SET title = ? WHERE id = ?')->execute([post('title'), post('id')]);
            if ($oldTitle !== post('title')) {
                utp_audit($pdo, $user, $programId, 'тема «' . $oldTitle . '» переименована в «' . post('title') . '»');
            }
            flash_set('ok', 'Тема сохранена');
        }
        back_to_program($programId, 'topics');
        break;

    case 'topic_delete':
        $stmt = $pdo->prepare('SELECT program_id FROM program_topics WHERE id = ?');
        $stmt->execute([post('id')]);
        $programId = (string)$stmt->fetchColumn();
        if ($programId === '') redirect('/?page=programs');
        utp_audit($pdo, $user, $programId, 'удалена тема «' . topic_title($pdo, (string)post('id')) . '»');
        $pdo->prepare('DELETE FROM program_topics WHERE id = ?')->execute([post('id')]);
        flash_set('ok', 'Тема удалена');
        back_to_program($programId, 'topics');
        break;

    case 'utp_create':
        $programId = post('program_id') ?? '';
        $program = get_program($pdo, $programId);
        if (!$program) redirect('/?page=programs');
        $id = new_id('utp_');
        $pdo->prepare('INSERT INTO utps (id, program_id, title) VALUES (?, ?, ?)')
            ->execute([$id, $programId, post('title') ?: program_name($program)]);
        utp_audit($pdo, $user, $programId, 'создан УТП «' . utp_title($pdo, $id) . '»');
        flash_set('ok', 'УТП создан — добавьте модули и темы');
        back_to_program($programId, 'utp', $id);
        break;

    case 'utp_save':
        $id = post('id') ?? '';
        $programId = utp_program($pdo, $id);
        if ((post('title') ?? '') !== '') {
            $oldTitle = utp_title($pdo, $id);
            $pdo->prepare('UPDATE utps SET title = ? WHERE id = ?')->execute([post('title'), $id]);
            if ($oldTitle !== post('title')) {
                utp_audit($pdo, $user, $programId, 'УТП «' . $oldTitle . '» переименован в «' . post('title') . '»');
            }
            $pdo->prepare('UPDATE courses SET utp_title = ? WHERE utp_id = ?')->execute([post('title'), $id]);
            flash_set('ok', 'УТП сохранён');
        }
        back_to_program($programId, 'utp', $id);
        break;

    case 'utp_copy':
        $id = post('id') ?? '';
        $programId = utp_program($pdo, $id);
        $source = get_utp($pdo, $id);
        $newId = new_id('utp_');
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO utps (id, program_id, title) VALUES (?, ?, ?)')
            ->execute([$newId, $programId, $source['title'] . ' (копия)']);
        $modules = $pdo->prepare('SELECT * FROM utp_modules WHERE utp_id = ?');
        $modules->execute([$id]);
        $items = $pdo->prepare('SELECT * FROM utp_items WHERE module_id = ?');
        $insModule = $pdo->prepare('INSERT INTO utp_modules (id, utp_id, title, control_form, sort_order) VALUES (?, ?, ?, ?, ?)');
        $insItem = $pdo->prepare('INSERT INTO utp_items (id, module_id, topic_id, lecture, practice, self_work, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($modules->fetchAll() as $m) {
            $mid = new_id('mod_');
            $insModule->execute([$mid, $newId, $m['title'], $m['control_form'], $m['sort_order']]);
            $items->execute([$m['id']]);
            foreach ($items->fetchAll() as $it) {
                $insItem->execute([new_id('itm_'), $mid, $it['topic_id'], $it['lecture'], $it['practice'], $it['self_work'], $it['sort_order']]);
            }
        }
        $pdo->commit();
        utp_audit($pdo, $user, $programId, 'скопирован УТП «' . $source['title'] . '»');
        flash_set('ok', 'Создана копия УТП — измените название и часы');
        back_to_program($programId, 'utp', $newId);
        break;

    case 'utp_delete':
        $id = post('id') ?? '';
        $programId = utp_program($pdo, $id);
        utp_audit($pdo, $user, $programId, 'удалён УТП «' . utp_title($pdo, $id) . '»');
        $pdo->prepare('UPDATE courses SET utp_id = NULL WHERE utp_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM utps WHERE id = ?')->execute([$id]);
        flash_set('ok', 'УТП удалён');
        back_to_program($programId, 'utp');
        break;

    case 'module_add':
        $utpId = post('utp_id') ?? '';
        $programId = utp_program($pdo, $utpId);
        if ((post('title') ?? '') === '') {
            flash_set('danger', 'Введите название модуля');
            back_to_program($programId, 'utp', $utpId);
        }
        $pdo->prepare('INSERT INTO utp_modules (id, utp_id, title, control_form, sort_order) VALUES (?, ?, ?, ?, ?)')
            ->execute([new_id('mod_'), $utpId, post('title'), post('control_form') ?: null, next_sort($pdo, 'utp_modules', 'utp_id', $utpId)]);
        utp_audit($pdo, $user, $programId, 'УТП «' . utp_title($pdo, $utpId) . '»: добавлен модуль «' . post('title') . '»');
        back_to_program($programId, 'utp', $utpId);
        break;

    case 'module_save':
        $moduleId = post('id') ?? '';
        $utpId = module_utp($pdo, $moduleId);
        if ((post('title') ?? '') !== '') {
            $pdo->prepare('UPDATE utp_modules SET title = ?, control_form = ? WHERE id = ?')
                ->execute([post('title'), post('control_form') ?: null, $moduleId]);
            utp_audit($pdo, $user, utp_program($pdo, $utpId), 'УТП «' . utp_title($pdo, $utpId) . '»: изменён модуль «' . post('title') . '»');
        }
        back_to_program(utp_program($pdo, $utpId), 'utp', $utpId);
        break;

    case 'module_delete':
        $moduleId = post('id') ?? '';
        $utpId = module_utp($pdo, $moduleId);
        $mt = $pdo->prepare('SELECT title FROM utp_modules WHERE id = ?');
        $mt->execute([$moduleId]);
        utp_audit($pdo, $user, utp_program($pdo, $utpId), 'УТП «' . utp_title($pdo, $utpId) . '»: удалён модуль «' . $mt->fetchColumn() . '»');
        $pdo->prepare('DELETE FROM utp_modules WHERE id = ?')->execute([$moduleId]);
        back_to_program(utp_program($pdo, $utpId), 'utp', $utpId);
        break;

    case 'item_add':
        $moduleId = post('module_id') ?? '';
        $utpId = module_utp($pdo, $moduleId);
        $programId = utp_program($pdo, $utpId);
        $topic = $pdo->prepare('SELECT id FROM program_topics WHERE id = ? AND program_id = ?');
        $topic->execute([post('topic_id'), $programId]);
        if (!$topic->fetchColumn()) {
            flash_set('danger', 'Выберите тему программы');
            back_to_program($programId, 'utp', $utpId);
        }
        $pdo->prepare('INSERT INTO utp_items (id, module_id, topic_id, lecture, practice, self_work, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([new_id('itm_'), $moduleId, post('topic_id'), hours_post('lecture'), hours_post('practice'), hours_post('self_work'),
                next_sort($pdo, 'utp_items', 'module_id', $moduleId)]);
        utp_audit($pdo, $user, $programId, 'УТП «' . utp_title($pdo, $utpId) . '»: добавлена тема «' . topic_title($pdo, (string)post('topic_id')) . '» (' . hours_post('lecture') . '/' . hours_post('practice') . '/' . hours_post('self_work') . ' ч)');
        back_to_program($programId, 'utp', $utpId);
        break;

    case 'item_save':
        $stmt = $pdo->prepare('SELECT module_id FROM utp_items WHERE id = ?');
        $stmt->execute([post('id')]);
        $moduleId = (string)$stmt->fetchColumn();
        if ($moduleId === '') redirect('/?page=programs');
        $utpId = module_utp($pdo, $moduleId);
        $pdo->prepare('UPDATE utp_items SET lecture = ?, practice = ?, self_work = ? WHERE id = ?')
            ->execute([hours_post('lecture'), hours_post('practice'), hours_post('self_work'), post('id')]);
        utp_audit($pdo, $user, utp_program($pdo, $utpId), 'УТП «' . utp_title($pdo, $utpId) . '»: изменены часы темы (' . hours_post('lecture') . '/' . hours_post('practice') . '/' . hours_post('self_work') . ' ч)');
        flash_set('ok', 'Часы сохранены');
        back_to_program(utp_program($pdo, $utpId), 'utp', $utpId);
        break;

    case 'item_delete':
        $stmt = $pdo->prepare('SELECT module_id FROM utp_items WHERE id = ?');
        $stmt->execute([post('id')]);
        $moduleId = (string)$stmt->fetchColumn();
        if ($moduleId === '') redirect('/?page=programs');
        $utpId = module_utp($pdo, $moduleId);
        utp_audit($pdo, $user, utp_program($pdo, $utpId), 'УТП «' . utp_title($pdo, $utpId) . '»: удалена тема из модуля');
        $pdo->prepare('DELETE FROM utp_items WHERE id = ?')->execute([post('id')]);
        back_to_program(utp_program($pdo, $utpId), 'utp', $utpId);
        break;

    default:
        redirect('/?page=programs');
}
