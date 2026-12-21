<?php
declare(strict_types=1);

/**
 * Публичный план-график курсов на год для школ и слушателей:
 * все курсы учебного года (кроме отменённых по умолчанию), с группировкой по месяцу начала.
 */

function schedule_plan_month_names(): array
{
    return [1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель', 5 => 'Май', 6 => 'Июнь',
        7 => 'Июль', 8 => 'Август', 9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь'];
}

/** Учебные годы, по которым есть курсы. */
function schedule_plan_years(PDO $pdo): array
{
    $rows = $pdo->query("SELECT DISTINCT academic_year FROM courses
        WHERE academic_year <> '' AND academic_year IS NOT NULL ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
    $years = [];
    foreach ($rows as $y) {
        $y = trim((string)$y);
        if ($y !== '') {
            $years[] = $y;
        }
    }
    if (!$years) {
        $years[] = (string)date('Y');
    }
    return $years;
}

function schedule_plan_default_year(array $years): string
{
    $now = (string)date('Y');
    if (in_array($now, $years, true)) {
        return $now;
    }
    return (string)$years[0];
}

/**
 * Курсы плана-графика. $filters: kind (ПК|ПП), department, funding, q, cancelled (1 — включить отменённые).
 */
function schedule_plan_courses(PDO $pdo, string $year, array $filters = []): array
{
    $params = [$year];
    $where = ['c.academic_year = ?'];
    if (empty($filters['cancelled'])) {
        $where[] = "c.status <> 'отменен'";
    }
    if (!empty($filters['kind']) && in_array($filters['kind'], ['ПК', 'ПП'], true)) {
        $where[] = 'p.kind = ?';
        $params[] = $filters['kind'];
    }
    if (!empty($filters['department'])) {
        $where[] = 'p.department = ?';
        $params[] = $filters['department'];
    }
    if (!empty($filters['funding'])) {
        $where[] = 'c.funding_type = ?';
        $params[] = $filters['funding'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(c.code LIKE ? OR c.utp_title LIKE ? OR p.title LIKE ? OR p.short_title LIKE ? OR c.listener_category LIKE ? OR c.location LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    $sql = 'SELECT c.id, c.code, c.start_date, c.end_date, c.hours, c.format, c.listener_category, c.location,
            c.funding_type, c.academic_year, c.status, c.applications_closed, c.estimated_period, c.listeners_planned,
            c.utp_title, p.title AS program_title, p.short_title, p.kind AS program_kind, p.department,
            u.full_name AS manager_name,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status IN (\'accepted\',\'enrolled\',\'completed\')) AS accepted_count
        FROM courses c
        JOIN programs p ON p.id = c.program_id
        LEFT JOIN users u ON u.id = c.manager_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY c.start_date IS NULL, c.start_date, p.department, c.code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $byCourse = sessions_for_courses($pdo, array_column($rows, 'id'));
    foreach ($rows as &$row) {
        $row['sessions'] = $byCourse[$row['id']] ?? [];
    }
    unset($row);
    return $rows;
}

function schedule_plan_filters_from_request(): array
{
    $text = static function (string $key): string {
        $v = $_GET[$key] ?? '';
        return is_string($v) ? trim(mb_substr($v, 0, 120)) : '';
    };
    $kind = $text('kind');
    return [
        'q' => $text('q'),
        'kind' => in_array($kind, ['ПК', 'ПП'], true) ? $kind : '',
        'department' => $text('department'),
        'funding' => $text('funding'),
        'cancelled' => $text('cancelled') === '1' ? '1' : '',
    ];
}

/** Календарный год для шкалы план-графика (из учебного года или дат курсов). */
function schedule_plan_calendar_year(string $academicYear, array $courses): int
{
    if (preg_match('/(20\d{2})/', $academicYear, $m)) {
        return (int)$m[1];
    }
    foreach ($courses as $c) {
        if (!empty($c['start_date']) && preg_match('/^(20\d{2})/', (string)$c['start_date'], $m)) {
            return (int)$m[1];
        }
    }
    return (int)date('Y');
}

/**
 * Позиция курса на годовой шкале: left и width в процентах (1 января — 0%, 31 декабря — 100%).
 * Курсы без дат пропускаются (null).
 *
 * @return array{left:float,width:float,start:string,end:string}|null
 */
function schedule_plan_bar(array $c, int $calYear): ?array
{
    $start = (string)($c['start_date'] ?? '');
    $end = (string)($c['end_date'] ?? '');
    if ($start === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
        return null;
    }
    if ($end === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $end < $start) {
        $end = $start;
    }
    $yearStart = strtotime($calYear . '-01-01');
    $yearEnd = strtotime($calYear . '-12-31');
    $days = (int)(($yearEnd - $yearStart) / 86400) + 1;
    $s = max($yearStart, strtotime($start));
    $e = min($yearEnd, strtotime($end));
    if ($e < $yearStart || $s > $yearEnd) {
        return null;
    }
    $left = (($s - $yearStart) / 86400) / $days * 100;
    $width = max(0.8, (($e - $s) / 86400 + 1) / $days * 100);
    if ($left + $width > 100) {
        $width = 100 - $left;
    }
    return [
        'left' => round($left, 2),
        'width' => round($width, 2),
        'start' => date('Y-m-d', $s),
        'end' => date('Y-m-d', $e),
    ];
}

/** Курсы по дате начала для месячного календаря. У переподготовки — дата начала каждой сессии. */
function schedule_plan_by_start_date(array $courses): array
{
    $out = [];
    foreach ($courses as $c) {
        $sessions = $c['sessions'] ?? [];
        if (($c['program_kind'] ?? '') === 'ПП' && count($sessions) > 1) {
            foreach ($sessions as $session) {
                $d = (string)($session['start_date'] ?? '');
                if ($d === '') {
                    continue;
                }
                $item = $c;
                $item['session_label'] = course_session_label($session);
                $item['session_start'] = $d;
                $out[$d][] = $item;
            }
            continue;
        }
        $d = (string)($c['start_date'] ?? '');
        if ($d === '') {
            continue;
        }
        $out[$d][] = $c;
    }
    return $out;
}

/** Варианты фильтров по уже выбранному году (без учёта остальных фильтров). */
function schedule_plan_filter_options(PDO $pdo, string $year): array
{
    $stmt = $pdo->prepare("SELECT DISTINCT p.department, c.funding_type, p.kind
        FROM courses c JOIN programs p ON p.id = c.program_id
        WHERE c.academic_year = ? AND c.status <> 'отменен'
        ORDER BY p.department, c.funding_type");
    $stmt->execute([$year]);
    $deps = [];
    $funds = [];
    foreach ($stmt as $row) {
        if (trim((string)$row['department']) !== '') {
            $deps[(string)$row['department']] = true;
        }
        if (trim((string)$row['funding_type']) !== '') {
            $funds[(string)$row['funding_type']] = true;
        }
    }
    return [
        'department' => array_keys($deps),
        'funding' => array_keys($funds),
        'kind' => ['ПК' => 'Повышение квалификации', 'ПП' => 'Профессиональная переподготовка'],
    ];
}

/** Группировка курсов по месяцу начала: [1 => [...], 0 => без даты]. */
function schedule_plan_by_month(array $courses): array
{
    $out = [];
    foreach ($courses as $c) {
        $m = 0;
        if (!empty($c['start_date']) && preg_match('/^\d{4}-(\d{2})/', (string)$c['start_date'], $mm)) {
            $m = (int)$mm[1];
        }
        $out[$m][] = $c;
    }
    ksort($out);
    return $out;
}

function schedule_plan_summary(array $courses): array
{
    $hours = 0;
    $pk = 0;
    $pp = 0;
    $open = 0;
    $planned = 0;
    foreach ($courses as $c) {
        $hours += (int)$c['hours'];
        if (($c['program_kind'] ?? '') === 'ПП') {
            $pp++;
        } else {
            $pk++;
        }
        if (($c['status'] ?? '') === 'комплектование' && !(int)$c['applications_closed']) {
            $open++;
        }
        $planned += (int)$c['listeners_planned'];
    }
    return [
        'courses' => count($courses),
        'hours' => $hours,
        'pk' => $pk,
        'pp' => $pp,
        'open' => $open,
        'listeners_planned' => $planned,
    ];
}

function schedule_plan_title(array $c): string
{
    $t = trim((string)($c['utp_title'] ?? ''));
    return $t !== '' ? $t : (string)($c['program_title'] ?? '');
}

function schedule_plan_status_label(array $c): string
{
    if (($c['status'] ?? '') === 'комплектование' && !(int)$c['applications_closed']) {
        return 'идёт набор';
    }
    $map = [
        'планирование' => 'планируется',
        'комплектование' => 'набор закрыт',
        'текущий' => 'идёт обучение',
        'завершен' => 'завершён',
        'отменен' => 'отменён',
    ];
    return $map[$c['status'] ?? ''] ?? (string)($c['status'] ?? '');
}

function schedule_plan_xlsx(array $courses, string $year): string
{
    $rows = [['Месяц', 'Код', 'Вид', 'Программа / курс', 'Часы', 'Сроки', 'Ориентир', 'Форма', 'Категория слушателей',
        'Финансирование', 'Место', 'Кафедра / подразделение', 'Руководитель', 'План слушателей', 'Принято', 'Статус']];
    $months = schedule_plan_month_names();
    foreach ($courses as $c) {
        $m = 0;
        if (!empty($c['start_date']) && preg_match('/^\d{4}-(\d{2})/', (string)$c['start_date'], $mm)) {
            $m = (int)$mm[1];
        }
        $period = '';
        if (!empty($c['start_date'])) {
            $period = format_date($c['start_date']);
            if (!empty($c['end_date'])) {
                $period .= ' — ' . format_date($c['end_date']);
            }
        }
        $sessionText = course_sessions_period_text($c['sessions'] ?? []);
        if ($sessionText !== '' && count($c['sessions'] ?? []) > 1) {
            $period = ($period !== '' ? $period . '; ' : '') . $sessionText;
        }
        $rows[] = [
            $m ? $months[$m] : 'Без даты',
            (string)$c['code'],
            (string)$c['program_kind'],
            schedule_plan_title($c),
            (int)$c['hours'],
            $period,
            (string)($c['estimated_period'] ?? ''),
            (string)$c['format'],
            (string)($c['listener_category'] ?? ''),
            (string)$c['funding_type'],
            (string)($c['location'] ?? ''),
            (string)$c['department'],
            (string)($c['manager_name'] ?? ''),
            (int)$c['listeners_planned'],
            (int)$c['accepted_count'],
            schedule_plan_status_label($c),
        ];
    }
    $widths = [12, 10, 6, 48, 8, 22, 12, 18, 28, 14, 20, 28, 22, 10, 10, 14];
    return xlsx_build([['title' => 'План ' . $year, 'rows' => $rows, 'widths' => $widths, 'header_rows' => 1]]);
}

/** HTML для печати и конвертации в PDF. */
function schedule_plan_html(array $courses, string $year, array $summary): string
{
    $months = schedule_plan_month_names();
    $byMonth = schedule_plan_by_month($courses);
    $esc = static function ($v): string {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $html = '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>План-график курсов ' . $esc($year) . '</title>'
        . '<style>
body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11pt;color:#1d2136;margin:18mm 14mm}
h1{font-size:16pt;margin:0 0 4pt} .sub{color:#687090;margin:0 0 12pt;font-size:10pt}
.meta{margin:0 0 14pt;font-size:10pt} .meta b{margin-right:10pt}
h2{font-size:12pt;margin:16pt 0 6pt;border-bottom:1px solid #cfd3e3;padding-bottom:3pt}
table{width:100%;border-collapse:collapse;margin:0 0 8pt}
th,td{border:1px solid #cfd3e3;padding:4pt 5pt;vertical-align:top;text-align:left}
th{background:#eef0f8;font-size:9pt} td{font-size:9pt}
.code{white-space:nowrap;font-weight:700} .muted{color:#687090}
.empty{color:#687090;font-style:italic}
</style></head><body>';
    $html .= '<h1>План-график курсов на ' . $esc($year) . ' год</h1>'
        . '<p class="sub">ГУ ДПО «Институт развития образования Забайкальского края». Сформировано ' . $esc(date('d.m.Y H:i')) . '.</p>'
        . '<p class="meta"><b>Курсов: ' . (int)$summary['courses'] . '</b>'
        . '<b>ПК: ' . (int)$summary['pk'] . '</b><b>ПП: ' . (int)$summary['pp'] . '</b>'
        . '<b>Открыт набор: ' . (int)$summary['open'] . '</b>'
        . '<b>Часов: ' . (int)$summary['hours'] . '</b></p>';
    if (!$courses) {
        $html .= '<p class="empty">По выбранным условиям курсов нет.</p></body></html>';
        return $html;
    }
    foreach ($byMonth as $m => $list) {
        $label = $m ? $months[$m] : 'Без даты начала';
        $html .= '<h2>' . $esc($label) . ' <span class="muted">(' . count($list) . ')</span></h2><table><thead><tr>'
            . '<th>Код</th><th>Вид</th><th>Программа / курс</th><th>Часы</th><th>Сроки</th><th>Форма</th>'
            . '<th>Категория</th><th>Финанс.</th><th>Кафедра</th><th>Статус</th></tr></thead><tbody>';
        foreach ($list as $c) {
            $period = '';
            if (!empty($c['start_date'])) {
                $period = format_date($c['start_date']);
                if (!empty($c['end_date'])) {
                    $period .= ' — ' . format_date($c['end_date']);
                }
            } elseif (!empty($c['estimated_period'])) {
                $period = (string)$c['estimated_period'];
            }
            $sessionText = course_sessions_period_text($c['sessions'] ?? []);
            if ($sessionText !== '' && count($c['sessions'] ?? []) > 1) {
                $period .= ($period !== '' ? "\n" : '') . $sessionText;
            }
            $html .= '<tr><td class="code">' . $esc($c['code']) . '</td><td>' . $esc($c['program_kind']) . '</td>'
                . '<td>' . $esc(schedule_plan_title($c)) . '</td><td>' . (int)$c['hours'] . '</td>'
                . '<td>' . $esc($period) . '</td><td>' . $esc($c['format']) . '</td>'
                . '<td>' . $esc($c['listener_category'] ?? '') . '</td><td>' . $esc($c['funding_type']) . '</td>'
                . '<td>' . $esc($c['department']) . '</td><td>' . $esc(schedule_plan_status_label($c)) . '</td></tr>';
        }
        $html .= '</tbody></table>';
    }
    $html .= '</body></html>';
    return $html;
}
