<?php
declare(strict_types=1);

/**
 * Справочники, которые ведёт администратор.
 * strict — в формах только выбор из списка; иначе список — подсказка, можно ввести своё значение.
 * usage — где значение хранится в данных: для подсчёта использования и переименования.
 */
function dict_catalog(): array
{
    return [
        'districts' => [
            'title' => 'Районы и городские округа',
            'hint' => 'Обязательное поле пользователя и заявления слушателя, разрез статистики «По районам».',
            'strict' => true,
            'usage' => [['users', 'district'], ['applications', 'statement_data', '$.district']],
        ],
        'departments' => [
            'title' => 'Подразделения',
            'hint' => 'Кафедры и отделы, за которыми закреплены образовательные программы.',
            'strict' => true,
            'usage' => [['programs', 'department']],
        ],
        'control_forms' => [
            'title' => 'Виды аттестации',
            'hint' => 'Формы контроля по модулям УТП и итоговой аттестации.',
            'strict' => false,
            'usage' => [['utp_modules', 'control_form']],
        ],
        'session_types' => [
            'title' => 'Виды занятий',
            'hint' => 'Для расписания. В статистике нагрузки слова «лекц», «практ», «самост», «аттестац» в названии определяют колонку часов.',
            'strict' => true,
            'usage' => [['schedule_items', 'session_type']],
        ],
        'funding_types' => [
            'title' => 'Виды финансирования',
            'hint' => 'Источник финансирования курса: в карточке курса, статистике и отчётах.',
            'strict' => true,
            'usage' => [['courses', 'funding_type']],
        ],
        'formats' => [
            'title' => 'Формы проведения',
            'hint' => 'Форма обучения на курсе.',
            'strict' => true,
            'usage' => [['courses', 'format']],
        ],
        'listener_categories' => [
            'title' => 'Категории слушателей',
            'hint' => 'Подсказки для поля «Категория слушателей» курса — можно ввести и своё.',
            'strict' => false,
            'usage' => [['courses', 'listener_category']],
        ],
        'locations' => [
            'title' => 'Места проведения',
            'hint' => 'Адреса проведения курсов — подсказки, можно ввести своё.',
            'strict' => false,
            'usage' => [['courses', 'location']],
        ],
        'absence_reasons' => [
            'title' => 'Причины замещения ректора',
            'hint' => 'Подсказки для поля «Причина» при назначении исполняющего обязанности ректора.',
            'strict' => false,
            'usage' => [['rector_deputies', 'reason']],
        ],
        'rooms' => [
            'title' => 'Аудитории',
            'hint' => 'Подсказки для поля «Аудитория» в расписании.',
            'strict' => false,
            'usage' => [['schedule_items', 'room']],
        ],
        'positions' => [
            'title' => 'Должности',
            'hint' => 'Должности в заявлении слушателя. Можно выбрать несколько; в документах перечисляются через запятую.',
            'strict' => true,
            'multi' => true,
            'usage' => [['applications', 'statement_data', '$.position']],
        ],
    ];
}

function dict_defaults(): array
{
    $districts = ['Чита (город)', 'Петровск-Забайкальский (город)', 'Агинское (посёлок)', 'ЗАТО п. Горный'];
    foreach (['Агинский', 'Акшинский', 'Александрово-Заводский', 'Балейский', 'Борзинский', 'Газимуро-Заводский', 'Дульдургинский',
        'Забайкальский', 'Каларский', 'Калганский', 'Карымский', 'Краснокаменский', 'Красночикойский', 'Кыринский', 'Могойтуйский',
        'Могочинский', 'Нерчинский', 'Нерчинско-Заводский', 'Оловяннинский', 'Ононский', 'Петровск-Забайкальский', 'Приаргунский',
        'Сретенский', 'Тунгиро-Олёкминский', 'Тунгокоченский', 'Улётовский', 'Хилокский', 'Чернышевский', 'Читинский',
        'Шелопугинский', 'Шилкинский'] as $d) {
        $districts[] = $d . ' район';
    }
    $districts[] = 'Другой регион';
    return [
        'districts' => $districts,
        'departments' => ['Кафедра общего образования', 'Кафедра дошкольного и начального образования', 'Кафедра воспитания и дополнительного образования',
            'Кафедра управления образованием', 'Кафедра инклюзивного образования', 'Центр непрерывного повышения профессионального мастерства', 'Учебный отдел'],
        'control_forms' => ['Зачёт', 'Экзамен', 'Тестирование', 'Практическая работа', 'Защита проекта', 'Итоговая аттестация', 'Итоговая аттестационная работа'],
        'session_types' => ['лекция', 'практическое занятие', 'самостоятельная работа', 'итоговая аттестация'],
        'funding_types' => ['госзадание', 'договор', 'внебюджет'],
        'formats' => ['очная', 'очная с применением ДО', 'очно-заочная', 'заочная с применением ДО', 'дистанционная'],
        'listener_categories' => ['Педагоги ОО', 'Работники ДОО', 'Классные руководители ОО', 'Руководители ОО', 'Педагоги дополнительного образования', 'Учителя начальных классов'],
        'locations' => ['г. Чита, ул. Бабушкина, 108', 'г. Чита, ул. Учебная, 1', 'дистанционно'],
        'rooms' => ['214', '305', 'Актовый зал', 'Компьютерный класс'],
        'absence_reasons' => ['ежегодный отпуск', 'командировка', 'отгул', 'временная нетрудоспособность', 'учебный отпуск'],
        'positions' => [
            'учитель', 'учитель начальных классов', 'воспитатель', 'старший воспитатель',
            'педагог-психолог', 'учитель-логопед', 'учитель-дефектолог', 'социальный педагог',
            'педагог-организатор', 'педагог дополнительного образования', 'тьютор',
            'методист', 'старший методист', 'преподаватель', 'мастер производственного обучения',
            'классный руководитель', 'заведующий', 'директор', 'заместитель директора',
            'заведующий учебной частью', 'библиотекарь', 'педагог-библиотекарь',
            'инструктор по физической культуре', 'музыкальный руководитель', 'концертмейстер',
            'воспитатель группы продлённого дня', 'ассистент', 'помощник воспитателя',
        ],
    ];
}

/** Заполняет пустые справочники значениями по умолчанию и тем, что уже встречается в данных. */
function seed_dicts(PDO $pdo): void
{
    $insert = $pdo->prepare('INSERT IGNORE INTO dict_items (id, dict, value, sort_order) VALUES (?, ?, ?, ?)');
    $count = $pdo->prepare('SELECT COUNT(*) FROM dict_items WHERE dict = ?');
    foreach (dict_catalog() as $key => $meta) {
        $count->execute([$key]);
        if ((int)$count->fetchColumn() > 0) {
            continue;
        }
        $values = dict_defaults()[$key] ?? [];
        foreach (dict_used_values($pdo, $key) as $v) {
            if (!in_array($v, $values, true)) {
                $values[] = $v;
            }
        }
        foreach ($values as $i => $v) {
            $insert->execute([new_id('dct_'), $key, $v, ($i + 1) * 10]);
        }
    }
}

/** Добавляет в справочники значения, которые уже есть в данных, но отсутствуют в списке. */
function dict_add_missing_used(PDO $pdo): void
{
    $insert = $pdo->prepare('INSERT IGNORE INTO dict_items (id, dict, value, sort_order) VALUES (?, ?, ?, ?)');
    foreach (array_keys(dict_catalog()) as $key) {
        $have = array_column(dict_items($pdo, $key), 'value');
        $max = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM dict_items WHERE dict = ' . $pdo->quote($key))->fetchColumn();
        foreach (dict_used_values($pdo, $key) as $v) {
            if (!in_array($v, $have, true)) {
                $max += 10;
                $insert->execute([new_id('dct_'), $key, $v, $max]);
            }
        }
    }
}

function dict_column_expr(array $u): string
{
    return isset($u[2]) ? "JSON_UNQUOTE(JSON_EXTRACT(`{$u[1]}`, '{$u[2]}'))" : "`{$u[1]}`";
}

function dict_used_values(PDO $pdo, string $dict): array
{
    $out = [];
    $multi = !empty(dict_catalog()[$dict]['multi']);
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        $expr = dict_column_expr($u);
        foreach ($pdo->query("SELECT DISTINCT TRIM({$expr}) FROM `{$u[0]}` WHERE {$expr} IS NOT NULL AND TRIM({$expr}) <> ''")->fetchAll(PDO::FETCH_COLUMN) as $v) {
            if ($v === 'null' || $v === '') {
                continue;
            }
            $parts = $multi ? preg_split('/\s*,\s*/u', (string)$v) : [(string)$v];
            foreach ($parts ?: [] as $part) {
                $part = trim((string)$part);
                if ($part !== '' && !in_array($part, $out, true)) {
                    $out[] = $part;
                }
            }
        }
    }
    return $out;
}

function dict_usage_count(PDO $pdo, string $dict, string $value): int
{
    $n = 0;
    $multi = !empty(dict_catalog()[$dict]['multi']);
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        if ($multi && isset($u[2])) {
            $expr = dict_column_expr($u);
            foreach ($pdo->query("SELECT TRIM({$expr}) FROM `{$u[0]}` WHERE {$expr} IS NOT NULL AND TRIM({$expr}) <> ''")->fetchAll(PDO::FETCH_COLUMN) as $raw) {
                $parts = preg_split('/\s*,\s*/u', (string)$raw) ?: [];
                foreach ($parts as $part) {
                    if (trim((string)$part) === $value) {
                        $n++;
                        break;
                    }
                }
            }
            continue;
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$u[0]}` WHERE TRIM(" . dict_column_expr($u) . ') = ?');
        $stmt->execute([$value]);
        $n += (int)$stmt->fetchColumn();
    }
    return $n;
}

/** Переименование значения вместе с данными, где оно уже записано. */
function dict_rename_usage(PDO $pdo, string $dict, string $old, string $new): void
{
    $multi = !empty(dict_catalog()[$dict]['multi']);
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        if (isset($u[2]) && $multi) {
            $expr = dict_column_expr($u);
            $rows = $pdo->query("SELECT id, `{$u[1]}` AS payload FROM `{$u[0]}` WHERE {$expr} IS NOT NULL AND TRIM({$expr}) <> ''")->fetchAll();
            $upd = $pdo->prepare("UPDATE `{$u[0]}` SET `{$u[1]}` = ? WHERE id = ?");
            foreach ($rows as $row) {
                $data = json_decode_array($row['payload']);
                $changed = false;
                if (!empty($data['positions']) && is_array($data['positions'])) {
                    $next = [];
                    foreach ($data['positions'] as $p) {
                        $p = (string)$p;
                        if ($p === $old) {
                            $p = $new;
                            $changed = true;
                        }
                        if ($p !== '' && !in_array($p, $next, true)) {
                            $next[] = $p;
                        }
                    }
                    if ($changed) {
                        $data['positions'] = $next;
                        $data['position'] = implode(', ', $next);
                    }
                } elseif (isset($data['position'])) {
                    $parts = preg_split('/\s*,\s*/u', (string)$data['position']) ?: [];
                    $next = [];
                    foreach ($parts as $p) {
                        $p = trim((string)$p);
                        if ($p === $old) {
                            $p = $new;
                            $changed = true;
                        }
                        if ($p !== '' && !in_array($p, $next, true)) {
                            $next[] = $p;
                        }
                    }
                    if ($changed) {
                        $data['positions'] = $next;
                        $data['position'] = implode(', ', $next);
                    }
                }
                if ($changed) {
                    $upd->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $row['id']]);
                }
            }
        } elseif (isset($u[2])) {
            $pdo->prepare("UPDATE `{$u[0]}` SET `{$u[1]}` = JSON_SET(`{$u[1]}`, '{$u[2]}', ?) WHERE TRIM(" . dict_column_expr($u) . ') = ?')->execute([$new, $old]);
        } else {
            $pdo->prepare("UPDATE `{$u[0]}` SET `{$u[1]}` = ? WHERE TRIM(`{$u[1]}`) = ?")->execute([$new, $old]);
        }
    }
}

function dict_items(PDO $pdo, string $dict, bool $activeOnly = false): array
{
    $stmt = $pdo->prepare('SELECT * FROM dict_items WHERE dict = ?' . ($activeOnly ? ' AND active = 1' : '') . ' ORDER BY sort_order, value');
    $stmt->execute([$dict]);
    return $stmt->fetchAll();
}

/** Значения для выпадающего списка; текущее значение сохраняется, даже если его убрали из справочника. */
function dict_values(PDO $pdo, string $dict, string $current = ''): array
{
    static $cache = [];
    if (!isset($cache[$dict])) {
        $cache[$dict] = array_column(dict_items($pdo, $dict, true), 'value');
    }
    $values = $cache[$dict];
    if ($current !== '' && !in_array($current, $values, true)) {
        $values[] = $current;
    }
    return $values;
}

function dict_has(PDO $pdo, string $dict, string $value): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM dict_items WHERE dict = ? AND value = ? AND active = 1');
    $stmt->execute([$dict, $value]);
    return (bool)$stmt->fetchColumn();
}

/** Проверяет значение строгого справочника: допускается значение из списка или прежнее значение записи. */
function dict_require(PDO $pdo, string $dict, string $value, string $old, string $back): string
{
    $value = trim($value);
    if ($value !== '' && ($value === trim($old) || dict_has($pdo, $dict, $value))) {
        return $value;
    }
    flash_set('danger', 'Выберите значение из справочника «' . (dict_catalog()[$dict]['title'] ?? $dict) . '»');
    redirect($back);
}

/**
 * Несколько значений из строгого справочника (или прежние значения записи).
 * @param list<string> $values
 * @param list<string> $oldValues
 * @return list<string>
 */
function dict_require_many(PDO $pdo, string $dict, array $values, array $oldValues, string $back): array
{
    $title = dict_catalog()[$dict]['title'] ?? $dict;
    $oldSet = [];
    foreach ($oldValues as $old) {
        $old = trim((string)$old);
        if ($old !== '') {
            $oldSet[$old] = true;
        }
    }
    $out = [];
    foreach ($values as $value) {
        $value = trim((string)$value);
        if ($value === '') {
            continue;
        }
        if (!isset($oldSet[$value]) && !dict_has($pdo, $dict, $value)) {
            flash_set('danger', 'Выберите значения из справочника «' . $title . '»');
            redirect($back);
        }
        if (!in_array($value, $out, true)) {
            $out[] = $value;
        }
    }
    if (!$out) {
        flash_set('danger', 'Выберите хотя бы одно значение из справочника «' . $title . '»');
        redirect($back);
    }
    return $out;
}

/** Должности из заявления: массив или строка через запятую. */
function statement_positions(array $statement): array
{
    if (!empty($statement['positions']) && is_array($statement['positions'])) {
        $out = [];
        foreach ($statement['positions'] as $p) {
            $p = trim((string)$p);
            if ($p !== '' && !in_array($p, $out, true)) {
                $out[] = $p;
            }
        }
        return $out;
    }
    $raw = trim((string)($statement['position'] ?? ''));
    if ($raw === '') {
        return [];
    }
    $out = [];
    foreach (preg_split('/\s*,\s*/u', $raw) ?: [] as $p) {
        $p = trim((string)$p);
        if ($p !== '' && !in_array($p, $out, true)) {
            $out[] = $p;
        }
    }
    return $out;
}

function dict_select(PDO $pdo, string $dict, string $name, string $current, bool $required = false, string $placeholder = '— выберите —', string $attrs = ''): string
{
    $html = '<select name="' . h($name) . '"' . ($required ? ' required' : '') . ($attrs !== '' ? ' ' . $attrs : '') . '>';
    $html .= '<option value="">' . h($placeholder) . '</option>';
    foreach (dict_values($pdo, $dict, $current) as $v) {
        $html .= '<option' . ($v === $current ? ' selected' : '') . '>' . h($v) . '</option>';
    }
    return $html . '</select>';
}

/**
 * Множественный выбор из справочника: поле как select, по клику — выпадающий список с поиском.
 * @param list<string> $selected
 */
function dict_multiselect(PDO $pdo, string $dict, string $name, array $selected, bool $required = false, string $searchPlaceholder = 'Поиск…'): string
{
    $selected = array_values(array_filter(array_map(static function ($v) {
        return trim((string)$v);
    }, $selected), static function ($v) {
        return $v !== '';
    }));
    $options = dict_values($pdo, $dict);
    foreach ($selected as $cur) {
        if (!in_array($cur, $options, true)) {
            $options[] = $cur;
        }
    }
    sort($options, SORT_STRING);
    $selectedMap = array_fill_keys($selected, true);
    $title = dict_catalog()[$dict]['title'] ?? $dict;
    $emptyLabel = '— выберите из списка —';
    $html = '<div class="msel" data-msel' . ($required ? ' data-required="1"' : '') . ' data-empty="' . h($emptyLabel) . '">';
    $html .= '<button type="button" class="msel-toggle" aria-haspopup="listbox" aria-expanded="false">';
    $html .= '<span class="msel-chips" aria-live="polite">';
    if ($selected) {
        foreach ($selected as $v) {
            $html .= '<span class="msel-chip" data-value="' . h($v) . '">' . h($v) . ' <button type="button" class="msel-chip-x" aria-label="Убрать" data-value="' . h($v) . '">×</button></span>';
        }
    } else {
        $html .= '<span class="msel-placeholder">' . h($emptyLabel) . '</span>';
    }
    $html .= '</span><span class="msel-caret" aria-hidden="true"></span></button>';
    $html .= '<div class="msel-drop" hidden>';
    $html .= '<input type="search" class="msel-search" placeholder="' . h($searchPlaceholder) . '" autocomplete="off" aria-label="' . h($searchPlaceholder) . '">';
    $html .= '<div class="msel-list" role="listbox" aria-multiselectable="true" aria-label="' . h($title) . '">';
    foreach ($options as $v) {
        $id = 'msel_' . preg_replace('/[^a-zA-Z0-9]+/', '_', $name . '_' . $v);
        $checked = isset($selectedMap[$v]) ? ' checked' : '';
        $html .= '<label class="msel-option" data-label="' . h(mb_strtolower($v)) . '">';
        $html .= '<input type="checkbox" name="' . h($name) . '[]" value="' . h($v) . '" id="' . h($id) . '"' . $checked . '>';
        $html .= '<span>' . h($v) . '</span></label>';
    }
    $html .= '</div></div>';
    $html .= '<p class="hint msel-hint">Можно выбрать несколько должностей.</p>';
    return $html . '</div>';
}

function dict_datalist(PDO $pdo, string $dict, string $id): string
{
    $html = '<datalist id="' . h($id) . '">';
    foreach (dict_values($pdo, $dict) as $v) {
        $html .= '<option value="' . h($v) . '">';
    }
    return $html . '</datalist>';
}
