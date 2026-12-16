<?php
declare(strict_types=1);

/**
 * Маска номера: «#» — порядковый номер (их количество задаёт минимальную ширину с нулями),
 * {ГГГГ} / {YYYY} — текущий год, {ГГ} / {YY} — две последние цифры года.
 */
function numbering_defaults(): array
{
    return [
        'certificate' => ['blank' => '7524{ГГГГ}###', 'blank_start' => 1, 'reg' => 'ПК-{ГГГГ}/###', 'reg_start' => 1],
        'diploma' => ['blank' => '', 'blank_start' => 1, 'reg' => 'ПП-{ГГГГ}/###', 'reg_start' => 1],
    ];
}

function numbering_settings(PDO $pdo): array
{
    $out = numbering_defaults();
    $rows = $pdo->query("SELECT k, v FROM app_meta WHERE k LIKE 'num.%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($out as $doc => $fields) {
        foreach ($fields as $field => $default) {
            $key = 'num.' . $doc . '.' . $field;
            if (array_key_exists($key, $rows)) {
                $out[$doc][$field] = is_int($default) ? max(1, (int)$rows[$key]) : (string)$rows[$key];
            }
        }
    }
    return $out;
}

function numbering_save(PDO $pdo, array $settings): void
{
    $stmt = $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)');
    foreach (numbering_defaults() as $doc => $fields) {
        foreach ($fields as $field => $default) {
            $stmt->execute(['num.' . $doc . '.' . $field, (string)($settings[$doc][$field] ?? $default)]);
        }
    }
}

/** Текст ошибки или null, если маска подходит. Пустая маска — автонумерация выключена. */
function numbering_mask_error(string $mask): ?string
{
    if ($mask === '') {
        return null;
    }
    if (mb_strlen($mask) > 64) {
        return 'маска длиннее 64 символов';
    }
    if (!preg_match('/#/', $mask)) {
        return 'в маске нет «#» — места для порядкового номера';
    }
    if (preg_match_all('/#+/', $mask) > 1) {
        return 'порядковый номер «#» должен быть одним блоком, например ###';
    }
    return null;
}

function numbering_apply_year(string $mask, int $year): string
{
    return strtr($mask, [
        '{ГГГГ}' => (string)$year, '{YYYY}' => (string)$year,
        '{ГГ}' => substr((string)$year, -2), '{YY}' => substr((string)$year, -2),
    ]);
}

function numbering_format(string $mask, int $n, int $year): string
{
    $mask = numbering_apply_year($mask, $year);
    return preg_replace_callback('/#+/', static function ($m) use ($n) {
        return str_pad((string)$n, strlen($m[0]), '0', STR_PAD_LEFT);
    }, $mask, 1);
}

function numbering_regex(string $mask, int $year): string
{
    $parts = preg_split('/#+/', numbering_apply_year($mask, $year), 2);
    return '/^' . preg_quote($parts[0], '/') . '(\d+)' . preg_quote($parts[1] ?? '', '/') . '$/iu';
}

function number_key(string $value): string
{
    return mb_strtolower(trim($value));
}

/** Все занятые номера: бланки (удостоверения и дипломы вместе) или регистрационные. */
function numbering_taken(PDO $pdo, string $field): array
{
    $sql = $field === 'reg'
        ? "SELECT registration_number FROM applications WHERE registration_number IS NOT NULL AND registration_number <> ''"
        : "SELECT certificate_number FROM applications WHERE certificate_number IS NOT NULL AND certificate_number <> ''
           UNION ALL SELECT diploma_number FROM applications WHERE diploma_number IS NOT NULL AND diploma_number <> ''";
    $out = [];
    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $v) {
        $out[number_key((string)$v)] = (string)$v;
    }
    return $out;
}

/**
 * Следующий свободный номер по маске. $reserved — номера, уже выданные в этой же операции,
 * чтобы при нумерации нескольких слушателей подряд они не совпали.
 */
function numbering_next(PDO $pdo, array $settings, string $docKind, string $field, array &$reserved = [], ?array $taken = null): ?string
{
    $mask = (string)($settings[$docKind][$field] ?? '');
    if ($mask === '' || numbering_mask_error($mask) !== null) {
        return null;
    }
    $year = (int)date('Y');
    $taken = ($taken ?? numbering_taken($pdo, $field)) + $reserved;
    $re = numbering_regex($mask, $year);
    $max = 0;
    foreach ($taken as $value) {
        if (preg_match($re, $value, $m)) {
            $max = max($max, (int)$m[1]);
        }
    }
    $n = max($max + 1, (int)($settings[$docKind][$field . '_start'] ?? 1));
    do {
        $candidate = numbering_format($mask, $n++, $year);
    } while (isset($taken[number_key($candidate)]));
    $reserved[number_key($candidate)] = $candidate;
    return $candidate;
}

/** Заявка, у которой уже стоит такой номер (кроме указанной), или null. */
function number_owner(PDO $pdo, string $field, string $value, string $exceptAppId): ?array
{
    $where = $field === 'reg' ? 'a.registration_number = ?' : '(a.certificate_number = ? OR a.diploma_number = ?)';
    $args = $field === 'reg' ? [$value] : [$value, $value];
    $args[] = $exceptAppId;
    $stmt = $pdo->prepare("SELECT a.id, u.full_name, c.code AS course_code FROM applications a
        JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id
        WHERE $where AND a.id <> ? LIMIT 1");
    $stmt->execute($args);
    return $stmt->fetch() ?: null;
}

/** Номера, которые уже встречаются у нескольких заявок (старые данные до проверки уникальности). */
function number_duplicates(PDO $pdo): array
{
    $out = [];
    foreach (['blank' => 'Бланк', 'reg' => 'Рег. номер'] as $field => $label) {
        $sql = $field === 'reg'
            ? "SELECT registration_number AS n, COUNT(*) AS cnt FROM applications WHERE registration_number IS NOT NULL AND registration_number <> '' GROUP BY registration_number HAVING cnt > 1"
            : "SELECT n, COUNT(*) AS cnt FROM (
                 SELECT certificate_number AS n FROM applications WHERE certificate_number IS NOT NULL AND certificate_number <> ''
                 UNION ALL SELECT diploma_number FROM applications WHERE diploma_number IS NOT NULL AND diploma_number <> '' AND diploma_number <> COALESCE(certificate_number, '')
               ) t GROUP BY n HAVING cnt > 1";
        foreach ($pdo->query($sql)->fetchAll() as $row) {
            $out[] = ['label' => $label, 'number' => $row['n'], 'count' => (int)$row['cnt']];
        }
    }
    return $out;
}

/** Номер бланка для показа: у дипломов — номер диплома, если он есть. */
function app_doc_number(array $app): string
{
    return ($app['program_kind'] ?? '') === 'ПП'
        ? (string)(($app['diploma_number'] ?? '') ?: ($app['certificate_number'] ?? ''))
        : (string)($app['certificate_number'] ?? '');
}

function registry_filters_from_request(): array
{
    $year = (string)($_GET['year'] ?? '');
    $kind = (string)($_GET['kind'] ?? '');
    $status = (string)($_GET['status'] ?? '');
    return [
        'q' => trim((string)($_GET['q'] ?? '')),
        'year' => preg_match('/^\d{4}$/', $year) ? $year : '',
        'kind' => in_array($kind, ['ПК', 'ПП'], true) ? $kind : '',
        'status' => in_array($status, ['issued', 'waiting'], true) ? $status : '',
        'page' => max(1, (int)($_GET['p'] ?? 1)),
    ];
}

/** Реестр напечатанных документов. @return array{0: array, 1: int} */
function registry_search(PDO $pdo, array $f, ?string $managerId, ?int $limit = 50): array
{
    $where = ['a.printed_at IS NOT NULL'];
    $args = [];
    if ($f['q'] !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        $where[] = '(a.certificate_number LIKE ? OR a.diploma_number LIKE ? OR a.registration_number LIKE ? OR u.full_name LIKE ? OR c.code LIKE ?)';
        array_push($args, $like, $like, $like, $like, $like);
    }
    if ($f['year'] !== '') {
        $where[] = 'YEAR(a.printed_at) = ?';
        $args[] = (int)$f['year'];
    }
    if ($f['kind'] !== '') {
        $where[] = 'p.kind = ?';
        $args[] = $f['kind'];
    }
    if ($f['status'] === 'issued') {
        $where[] = 'a.issued_at IS NOT NULL';
    } elseif ($f['status'] === 'waiting') {
        $where[] = 'a.issued_at IS NULL';
    }
    if ($managerId !== null) {
        $where[] = 'c.manager_id = ?';
        $args[] = $managerId;
    }
    $from = 'FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id JOIN programs p ON p.id = c.program_id
        LEFT JOIN users pu ON pu.id = a.printed_by LEFT JOIN users iu ON iu.id = a.issued_by
        WHERE ' . implode(' AND ', $where);
    $stmt = $pdo->prepare("SELECT COUNT(*) $from");
    $stmt->execute($args);
    $total = (int)$stmt->fetchColumn();
    $sql = "SELECT a.*, u.full_name, u.email, c.code AS course_code, c.hours, c.start_date, c.end_date, p.title AS program_title, p.kind AS program_kind,
        pu.full_name AS printed_by_name, iu.full_name AS issued_by_name $from ORDER BY a.printed_at DESC, u.full_name";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)(($f['page'] - 1) * $limit);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return [$stmt->fetchAll(), $total];
}

function registry_xlsx(array $rows): string
{
    $data = [['№ бланка', 'Рег. номер', 'ФИО', 'Вид', 'Программа', 'Курс', 'Часов', 'Обучение с', 'по', 'Напечатан', 'Выдан', 'Кто выдал']];
    foreach ($rows as $r) {
        $data[] = [app_doc_number($r), (string)$r['registration_number'], $r['full_name'], $r['program_kind'] === 'ПП' ? 'Диплом' : 'Удостоверение',
            $r['program_title'], $r['course_code'], (int)$r['hours'], format_date($r['start_date']), format_date($r['end_date']),
            format_date($r['printed_at']), $r['issued_at'] ? format_date($r['issued_at']) : 'не выдан', (string)($r['issued_by_name'] ?? '')];
    }
    return xlsx_build([['title' => 'Реестр документов', 'rows' => $data, 'widths' => [16, 14, 34, 14, 50, 9, 7, 12, 12, 12, 12, 26]]]);
}
