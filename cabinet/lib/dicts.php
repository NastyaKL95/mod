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
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        $expr = dict_column_expr($u);
        foreach ($pdo->query("SELECT DISTINCT TRIM({$expr}) FROM `{$u[0]}` WHERE {$expr} IS NOT NULL AND TRIM({$expr}) <> ''")->fetchAll(PDO::FETCH_COLUMN) as $v) {
            if ($v !== 'null' && !in_array($v, $out, true)) {
                $out[] = (string)$v;
            }
        }
    }
    return $out;
}

function dict_usage_count(PDO $pdo, string $dict, string $value): int
{
    $n = 0;
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$u[0]}` WHERE TRIM(" . dict_column_expr($u) . ') = ?');
        $stmt->execute([$value]);
        $n += (int)$stmt->fetchColumn();
    }
    return $n;
}

/** Переименование значения вместе с данными, где оно уже записано. */
function dict_rename_usage(PDO $pdo, string $dict, string $old, string $new): void
{
    foreach (dict_catalog()[$dict]['usage'] ?? [] as $u) {
        if (isset($u[2])) {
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

function dict_select(PDO $pdo, string $dict, string $name, string $current, bool $required = false, string $placeholder = '— выберите —', string $attrs = ''): string
{
    $html = '<select name="' . h($name) . '"' . ($required ? ' required' : '') . ($attrs !== '' ? ' ' . $attrs : '') . '>';
    $html .= '<option value="">' . h($placeholder) . '</option>';
    foreach (dict_values($pdo, $dict, $current) as $v) {
        $html .= '<option' . ($v === $current ? ' selected' : '') . '>' . h($v) . '</option>';
    }
    return $html . '</select>';
}

function dict_datalist(PDO $pdo, string $dict, string $id): string
{
    $html = '<datalist id="' . h($id) . '">';
    foreach (dict_values($pdo, $dict) as $v) {
        $html .= '<option value="' . h($v) . '">';
    }
    return $html . '</datalist>';
}
