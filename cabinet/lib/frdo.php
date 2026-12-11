<?php
declare(strict_types=1);

/** Столбцы шаблона ФИС ФРДО для документов о квалификации (ДПО). */
function frdo_columns(): array
{
    return [
        'Вид документа', 'Статус документа', 'Подтверждение утраты', 'Подтверждение обмена', 'Подтверждение уничтожения',
        'Серия документа', 'Номер документа', 'Дата выдачи документа', 'Регистрационный номер',
        'Дополнительная профессиональная программа (повышение квалификации/ профессиональная переподготовка)',
        'Наименование дополнительной профессиональной программы', 'Наименование области профессиональной деятельности',
        'Укрупненные группы специальностей', 'Наименование квалификации, профессии, специальности',
        'Уровень образования ВО/СПО', 'Фамилия, указанная в дипломе о ВО или СПО', 'Серия документа о ВО/СПО', 'Номер документа о ВО/СПО',
        'Год начала обучения (для документа о квалификации)', 'Год окончания обучения (для документа о квалификации)',
        'Срок обучения, часов (для документа о квалификации)',
        'Фамилия получателя', 'Имя получателя', 'Отчество получателя', 'Дата рождения получателя', 'Пол получателя', 'СНИЛС',
        'Форма обучения', 'Источник финансирования обучения',
        'Форма получения образования на момент прекращения образовательных отношений', 'Гражданство получателя (код страны по ОКСМ)',
    ];
}

function frdo_edu_levels(): array
{
    return ['Высшее образование', 'Среднее профессиональное образование'];
}

function frdo_edu_level(string $v): string
{
    $s = mb_strtolower(trim($v));
    if ($s === '') {
        return '';
    }
    if (str_contains($s, 'высш') || preg_match('/(^|\W)во(\W|$)/u', $s)) {
        return 'Высшее образование';
    }
    if (str_contains($s, 'спо') || (str_contains($s, 'сред') && str_contains($s, 'проф'))) {
        return 'Среднее профессиональное образование';
    }
    return '';
}

function frdo_form(string $format): string
{
    $s = mb_strtolower($format);
    if (str_contains($s, 'очно-заоч') || str_contains($s, 'вечер')) {
        return 'Очно-заочная (вечерняя)';
    }
    if (str_contains($s, 'заоч') || str_contains($s, 'дистанц')) {
        return 'Заочная';
    }
    return 'Очная';
}

function frdo_funding(string $funding): string
{
    $s = mb_strtolower($funding);
    if ($s === '') {
        return '';
    }
    if (str_contains($s, 'федерал')) {
        return 'Федеральный бюджет';
    }
    if (str_contains($s, 'местн') || str_contains($s, 'муницип')) {
        return 'Местный бюджет';
    }
    if (str_contains($s, 'договор') || str_contains($s, 'плат') || str_contains($s, 'внебюдж') || str_contains($s, 'коммерч')) {
        return 'Платное обучение';
    }
    return 'Региональный бюджет';
}

/** 11 цифр СНИЛС в виде 111-222-333 44 или пустая строка, если цифр не 11. */
function frdo_snils(string $v): string
{
    $d = preg_replace('/\D/', '', $v);
    return strlen($d) === 11 ? substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6, 3) . ' ' . substr($d, 9, 2) : '';
}

function frdo_citizenship(string $v): string
{
    $s = mb_strtolower(trim($v));
    if ($s === '' || str_contains($s, 'росси') || $s === 'рф' || $s === '643') {
        return '643';
    }
    return trim($v);
}

function frdo_settings(PDO $pdo): array
{
    $rows = $pdo->query("SELECT k, v FROM app_meta WHERE k LIKE 'frdo.%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    return [
        'area' => (string)($rows['frdo.area'] ?? 'Образование и наука'),
        'series_len' => max(0, min(10, (int)($rows['frdo.series_len'] ?? 0))),
    ];
}

function frdo_settings_save(PDO $pdo, string $area, int $seriesLen): void
{
    $stmt = $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)');
    $stmt->execute(['frdo.area', mb_substr(trim($area), 0, 255)]);
    $stmt->execute(['frdo.series_len', (string)max(0, min(10, $seriesLen))]);
}

function frdo_filters_from_request(): array
{
    $date = static function (string $key, string $default): string {
        $v = (string)($_GET[$key] ?? $default);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $default;
    };
    $kind = (string)($_GET['kind'] ?? '');
    return [
        'from' => $date('from', date('Y') . '-01-01'),
        'to' => $date('to', date('Y') . '-12-31'),
        'kind' => in_array($kind, ['ПК', 'ПП'], true) ? $kind : '',
        'course_id' => (string)($_GET['course_id'] ?? ''),
        'problems' => ($_GET['problems'] ?? '') === '1',
    ];
}

/** Напечатанные документы за период с данными для ФРДО и списком незаполненных сведений. */
function frdo_rows(PDO $pdo, array $f, ?string $managerId): array
{
    $where = ['a.printed_at IS NOT NULL', 'COALESCE(c.end_order_date, DATE(a.printed_at)) BETWEEN ? AND ?'];
    $params = [$f['from'], $f['to']];
    if ($f['kind'] !== '') {
        $where[] = 'p.kind = ?';
        $params[] = $f['kind'];
    }
    if ($f['course_id'] !== '') {
        $where[] = 'c.id = ?';
        $params[] = $f['course_id'];
    }
    if ($managerId !== null) {
        $where[] = 'c.manager_id = ?';
        $params[] = $managerId;
    }
    $stmt = $pdo->prepare('SELECT a.id, a.certificate_number, a.diploma_number, a.registration_number, a.printed_at, a.statement_data, a.course_id,
            u.full_name, c.code AS course_code, c.start_date, c.end_date, c.end_order_date, c.hours, c.format, c.funding_type,
            p.title AS program_title, p.kind AS program_kind, p.qualification
        FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id JOIN programs p ON p.id = c.program_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(c.end_order_date, DATE(a.printed_at)), c.code, u.full_name');
    $stmt->execute($params);
    $settings = frdo_settings($pdo);
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $row = frdo_row($r, $settings);
        if ($f['problems'] && !$row['problems']) {
            continue;
        }
        $out[] = $row;
    }
    return $out;
}

function frdo_row(array $r, array $settings): array
{
    $s = json_decode((string)($r['statement_data'] ?? ''), true) ?: [];
    $isPp = $r['program_kind'] === 'ПП';
    [$last, $first, $middle] = split_fio((string)$r['full_name']);
    $number = trim((string)($isPp ? ($r['diploma_number'] ?: $r['certificate_number']) : $r['certificate_number']));
    $series = '';
    if ($settings['series_len'] > 0 && mb_strlen($number) > $settings['series_len']) {
        $series = mb_substr($number, 0, $settings['series_len']);
        $number = mb_substr($number, $settings['series_len']);
    }
    $issue = ($r['end_order_date'] ?? null) ?: substr((string)$r['printed_at'], 0, 10);
    $birth = (string)($s['birthdate'] ?? '');
    $gender = (string)($s['gender'] ?? '');
    $edu = frdo_edu_level((string)($s['edu_level'] ?? ''));
    $snils = frdo_snils((string)($s['snils'] ?? ''));
    $cells = [
        $isPp ? 'Диплом о профессиональной переподготовке' : 'Удостоверение о повышении квалификации',
        'Оригинал', 'Нет', 'Нет', 'Нет',
        $series, $number, format_date($issue), (string)$r['registration_number'],
        $isPp ? 'Профессиональная переподготовка' : 'Повышение квалификации',
        (string)$r['program_title'],
        $isPp ? $settings['area'] : '',
        '',
        $isPp ? trim((string)($r['qualification'] ?? '')) : '',
        $edu,
        trim((string)($s['diploma_lastname'] ?? '')) ?: $last,
        trim((string)($s['diploma_series'] ?? '')),
        trim((string)($s['diploma_number'] ?? '')),
        $r['start_date'] ? substr((string)$r['start_date'], 0, 4) : '',
        $r['end_date'] ? substr((string)$r['end_date'], 0, 4) : '',
        (int)$r['hours'],
        $last, $first, $middle,
        $birth !== '' ? format_date($birth) : '',
        $gender === 'male' ? 'Муж' : ($gender === 'female' ? 'Жен' : ''),
        $snils,
        frdo_form((string)$r['format']),
        frdo_funding((string)$r['funding_type']),
        'В образовательной организации',
        frdo_citizenship((string)($s['citizenship'] ?? '')),
    ];
    $problems = [];
    if (!$s) {
        $problems[] = 'нет заявления';
    } else {
        if ($snils === '' && frdo_citizenship((string)($s['citizenship'] ?? '')) === '643') $problems[] = 'СНИЛС';
        if ($birth === '') $problems[] = 'дата рождения';
        if ($cells[25] === '') $problems[] = 'пол';
        if ($edu === '') $problems[] = 'уровень образования';
        if ($cells[16] === '' && $cells[17] === '') $problems[] = 'диплом о ВО/СПО';
    }
    if ($number === '') $problems[] = 'номер бланка';
    if (trim((string)$r['registration_number']) === '') $problems[] = 'рег. номер';
    if ($cells[28] === '') $problems[] = 'источник финансирования';
    if ($isPp && $cells[13] === '') $problems[] = 'квалификация в программе';
    return [
        'id' => $r['id'], 'course_id' => $r['course_id'], 'full_name' => $r['full_name'], 'course_code' => $r['course_code'],
        'program_kind' => $r['program_kind'], 'issue' => $issue, 'cells' => $cells, 'problems' => $problems,
    ];
}

function frdo_xlsx(array $rows): string
{
    $data = [frdo_columns()];
    foreach ($rows as $r) {
        $data[] = $r['cells'];
    }
    $widths = [30, 12, 10, 10, 10, 10, 16, 13, 16, 26, 50, 26, 20, 26, 26, 20, 14, 16, 12, 12, 10, 18, 16, 18, 13, 8, 16, 18, 20, 26, 14];
    return xlsx_build([['title' => 'ДПО', 'rows' => $data, 'widths' => $widths]]);
}
