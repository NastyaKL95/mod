<?php
declare(strict_types=1);

/** Объём курса: короткие, средние, длинные программы. */
function course_hours_buckets(): array
{
    return [
        'short' => ['до 36 ч.', 0, 36],
        'mid' => ['37–72 ч.', 37, 72],
        'long' => ['от 73 до 249 ч.', 73, 249],
        'pp' => ['от 250 ч.', 250, PHP_INT_MAX],
    ];
}

/** Статусы, по которым можно искать в публичном каталоге. */
function public_course_statuses(): array
{
    return [
        'open' => 'Идёт набор',
        'planned' => 'Набор скоро',
        'all' => 'Все предстоящие',
    ];
}

/**
 * Фильтры курсов из адресной строки. $fields — какие фильтры доступны на этой странице;
 * всё остальное и недопустимые значения отбрасываются.
 */
function course_filters_from_request(array $fields): array
{
    $text = static function (string $key): string {
        $v = $_GET[$key] ?? '';
        return is_string($v) ? trim(mb_substr($v, 0, 120)) : '';
    };
    $date = static function (string $key) use ($text): string {
        $v = $text($key);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
    };
    $f = [];
    foreach ($fields as $key) {
        switch ($key) {
            case 'from':
            case 'to':
                $f[$key] = $date($key);
                break;
            case 'kind':
                $f[$key] = in_array($text($key), ['ПК', 'ПП'], true) ? $text($key) : '';
                break;
            case 'hours':
                $f[$key] = array_key_exists($text($key), course_hours_buckets()) ? $text($key) : '';
                break;
            case 'when':
                $f[$key] = array_key_exists($text($key), public_course_statuses()) ? $text($key) : 'open';
                break;
            default:
                $f[$key] = $text($key);
        }
    }
    return $f;
}

/** Сколько фильтров задано, не считая строки поиска и выбора «Набор». */
function course_filters_active(array $f): int
{
    $n = 0;
    foreach ($f as $key => $v) {
        if (!in_array($key, ['q', 'when'], true) && $v !== '') {
            $n++;
        }
    }
    return $n;
}

/** Курс попадает в период, если с ним пересекается хотя бы одна сессия. Перерыв между сессиями сам по себе курс в период не включает. */
function course_period_overlaps(array $course, string $from, string $to): bool
{
    $ranges = [];
    foreach ($course['sessions'] ?? [] as $session) {
        if (($session['status'] ?? '') === 'отменена' || empty($session['start_date'])) {
            continue;
        }
        $ranges[] = [(string)$session['start_date'], (string)(($session['end_date'] ?? '') ?: $session['start_date'])];
    }
    if (!$ranges) {
        $start = (string)($course['start_date'] ?? '');
        $end = (string)($course['end_date'] ?? '');
        if ($start === '' || $end === '') {
            return false;
        }
        $ranges[] = [$start, $end];
    }
    foreach ($ranges as [$start, $end]) {
        if ($from !== '' && $end < $from) {
            continue;
        }
        if ($to !== '' && $start > $to) {
            continue;
        }
        return true;
    }
    return false;
}

function course_filter_apply(array $courses, array $f): array
{
    $lower = static function ($s): string {
        return mb_strtolower(trim((string)$s));
    };
    $words = preg_split('/\s+/u', $lower($f['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $buckets = course_hours_buckets();
    return array_values(array_filter($courses, static function ($c) use ($f, $words, $lower, $buckets) {
        if ($words) {
            $hay = $lower(implode(' ', [$c['code'] ?? '', $c['program_title'] ?? '', $c['short_title'] ?? '', $c['utp_title'] ?? '',
                $c['annotation'] ?? '', $c['listener_category'] ?? '', $c['location'] ?? '', $c['manager_name'] ?? '', $c['department'] ?? '']));
            foreach ($words as $w) {
                if (mb_strpos($hay, $w) === false) {
                    return false;
                }
            }
        }
        $eq = ['kind' => 'program_kind', 'format' => 'format', 'department' => 'department', 'funding' => 'funding_type', 'year' => 'academic_year', 'manager' => 'manager_id'];
        foreach ($eq as $key => $col) {
            if (($f[$key] ?? '') !== '' && (string)($c[$col] ?? '') !== $f[$key]) {
                return false;
            }
        }
        if (($f['category'] ?? '') !== '' && mb_strpos($lower($c['listener_category'] ?? ''), $lower($f['category'])) === false) {
            return false;
        }
        if ((($f['from'] ?? '') !== '' || ($f['to'] ?? '') !== '') && !course_period_overlaps($c, (string)($f['from'] ?? ''), (string)($f['to'] ?? ''))) {
            return false;
        }
        if (($f['hours'] ?? '') !== '') {
            [, $min, $max] = $buckets[$f['hours']];
            if ((int)$c['hours'] < $min || (int)$c['hours'] > $max) {
                return false;
            }
        }
        if (($f['when'] ?? 'all') === 'open' && empty($c['is_open'])) {
            return false;
        }
        if (($f['when'] ?? 'all') === 'planned' && !empty($c['is_open'])) {
            return false;
        }
        return true;
    }));
}

/** Значения для выпадающих списков фильтра — только те, что встречаются в курсах. */
function course_filter_options(array $courses): array
{
    $collect = static function (string $col) use ($courses): array {
        $vals = [];
        foreach ($courses as $c) {
            $v = trim((string)($c[$col] ?? ''));
            if ($v !== '') {
                $vals[$v] = $v;
            }
        }
        uasort($vals, static function ($a, $b) { return strcoll($a, $b) ?: strcmp($a, $b); });
        return $vals;
    };
    $categories = [];
    foreach ($courses as $c) {
        foreach (preg_split('/\s*[,;]\s*/u', trim((string)($c['listener_category'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $categories[$part] = $part;
        }
    }
    ksort($categories);
    $managers = [];
    foreach ($courses as $c) {
        if (!empty($c['manager_id'])) {
            $managers[$c['manager_id']] = (string)$c['manager_name'];
        }
    }
    asort($managers);
    $years = $collect('academic_year');
    krsort($years);
    return [
        'kind' => ['ПК' => 'Повышение квалификации', 'ПП' => 'Профессиональная переподготовка'],
        'format' => $collect('format'),
        'department' => $collect('department'),
        'funding' => $collect('funding_type'),
        'category' => $categories,
        'year' => $years,
        'manager' => $managers,
        'hours' => array_map(static function ($b) { return $b[0]; }, course_hours_buckets()),
        'when' => public_course_statuses(),
    ];
}

/** Каталог для гостей и слушателей: курсы с открытым набором и запланированные. */
function public_courses(PDO $pdo): array
{
    $stmt = $pdo->prepare("SELECT c.id, c.code, c.start_date, c.end_date, c.hours, c.format, c.listener_category, c.location, c.funding_type,
            c.academic_year, c.status, c.applications_closed, c.manager_id,
            p.title AS program_title, p.short_title, p.kind AS program_kind, p.department, p.annotation, u.full_name AS manager_name,
            (c.status = 'комплектование' AND c.applications_closed = 0 AND (c.end_date IS NULL OR c.end_date >= ?)) AS is_open
        FROM courses c JOIN programs p ON p.id = c.program_id LEFT JOIN users u ON u.id = c.manager_id
        WHERE (c.status = 'комплектование' AND c.applications_closed = 0 AND (c.end_date IS NULL OR c.end_date >= ?))
           OR (c.status = 'планирование' AND (c.start_date IS NULL OR c.start_date >= ?))
        ORDER BY c.start_date IS NULL, c.start_date, c.code");
    $today = date('Y-m-d');
    $stmt->execute([$today, $today, $today]);
    $rows = $stmt->fetchAll();
    $byCourse = sessions_for_courses($pdo, array_column($rows, 'id'));
    foreach ($rows as &$row) {
        $row['sessions'] = $byCourse[$row['id']] ?? [];
    }
    unset($row);
    return $rows;
}
