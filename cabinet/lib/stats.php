<?php
declare(strict_types=1);

function stats_filters_from_request(array $user): array
{
    $year = (int)date('Y');
    $date = static function (string $key, string $default): string {
        $v = (string)($_GET[$key] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $default;
    };
    $from = $date('from', $year . '-01-01');
    $to = $date('to', $year . '-12-31');
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
    $kind = (string)($_GET['kind'] ?? '');
    $form = (string)($_GET['form'] ?? '');
    $text = static function (string $key): string {
        return trim(mb_substr((string)($_GET[$key] ?? ''), 0, 255));
    };
    return [
        'from' => $from,
        'to' => $to,
        'kind' => in_array($kind, ['ПК', 'ПП'], true) ? $kind : '',
        'manager_id' => can_oversee($user) ? (string)($_GET['manager_id'] ?? '') : '',
        'form' => isset(stats_form_groups()[$form]) ? $form : '',
        'funding' => $text('funding'),
        'district' => $text('district'),
        'category' => $text('category'),
    ];
}

/** Укрупнённые формы обучения для статистики: «очно» и «дистант». */
function stats_form_groups(): array
{
    return ['ochno' => 'Очно', 'distant' => 'Дистант'];
}

/** Заочные формы и дистанционная — «дистант», остальные (очная, очно-заочная, очная с ДО) — «очно». */
function stats_form_group(string $format): string
{
    $f = mb_strtolower(trim($format));
    return (mb_strpos($f, 'заочн') === 0 || mb_strpos($f, 'дистанц') !== false) ? 'distant' : 'ochno';
}

/** Условия отбора курсов по фильтрам статистики (кроме периода). */
function stats_course_where(array $f, ?string $managerId): array
{
    $where = ["c.status <> 'отменен'"];
    $args = [];
    if ($f['kind'] !== '') {
        $where[] = 'p.kind = ?';
        $args[] = $f['kind'];
    }
    if ($managerId !== null) {
        $where[] = 'c.manager_id = ?';
        $args[] = $managerId;
    }
    if (($f['funding'] ?? '') !== '') {
        $where[] = 'c.funding_type = ?';
        $args[] = $f['funding'];
    }
    if (($f['category'] ?? '') !== '') {
        $where[] = 'c.listener_category LIKE ?';
        $args[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['category']) . '%';
    }
    if (($f['form'] ?? '') !== '') {
        $distant = "(LOWER(c.format) LIKE 'заочн%' OR LOWER(c.format) LIKE '%дистанц%')";
        $where[] = $f['form'] === 'distant' ? $distant : "NOT $distant";
    }
    return [$where, $args];
}

function stats_app_district(array $statement, ?string $userDistrict): string
{
    return trim((string)($statement['district'] ?? '')) ?: (trim((string)$userDistrict) ?: 'не указан');
}

function stats_session_kind(string $type): string
{
    $t = mb_strtolower($type);
    if (strpos($t, 'аттестац') !== false) {
        return 'attestation';
    }
    if (strpos($t, 'самостоят') !== false) {
        return 'self';
    }
    if (strpos($t, 'лекц') !== false) {
        return 'lecture';
    }
    return 'practice';
}

/** Все показатели статистики за период. */
function stats_collect(PDO $pdo, array $f, ?string $scopeManagerId): array
{
    $managerId = $scopeManagerId ?? ($f['manager_id'] !== '' ? $f['manager_id'] : null);
    [$baseWhere, $baseArgs] = stats_course_where($f, $managerId);
    $where = array_merge(['c.end_date BETWEEN ? AND ?'], $baseWhere);
    $args = array_merge([$f['from'], $f['to']], $baseArgs);
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, p.kind AS program_kind, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id = c.program_id LEFT JOIN users u ON u.id = c.manager_id
        WHERE ' . implode(' AND ', $where) . ' ORDER BY c.end_date, c.code');
    $stmt->execute($args);
    $courses = [];
    foreach ($stmt->fetchAll() as $c) {
        $courses[$c['id']] = $c;
    }

    $apps = [];
    if ($courses) {
        $in = implode(',', array_fill(0, count($courses), '?'));
        $stmt = $pdo->prepare("SELECT a.*, u.full_name, u.email, u.district AS user_district FROM applications a JOIN users u ON u.id = a.user_id
            WHERE a.course_id IN ($in) AND a.status IN ('enrolled','completed','expelled') ORDER BY u.full_name");
        $stmt->execute(array_keys($courses));
        $apps = $stmt->fetchAll();
    }
    $orgIds = [];
    foreach ($apps as $i => $a) {
        $st = json_decode((string)$a['statement_data'], true) ?: [];
        $apps[$i]['_st'] = $st;
        if (($f['district'] ?? '') !== '' && stats_app_district($st, $a['user_district']) !== $f['district']) {
            unset($apps[$i]);
            continue;
        }
        if (!empty($st['org_id'])) {
            $orgIds[(string)$st['org_id']] = true;
        }
    }
    $orgNames = [];
    if ($orgIds) {
        $in = implode(',', array_fill(0, count($orgIds), '?'));
        $stmt = $pdo->prepare("SELECT id, name FROM edu_orgs WHERE id IN ($in)");
        $stmt->execute(array_keys($orgIds));
        $orgNames = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    $totals = ['courses' => count($courses), 'trained' => 0, 'expelled' => 0, 'issued' => 0, 'person_hours' => 0];
    $byProgram = $byDistrict = $byFunding = $byMonth = $byFormat = $byOrg = [];
    $byForm = [];
    foreach (stats_form_groups() as $key => $title) {
        $byForm[$key] = ['key' => $key, 'title' => $title, 'courses' => 0, 'trained' => 0, 'person_hours' => 0];
    }
    $totals['ochno'] = $totals['distant'] = $totals['state_task'] = 0;
    $listeners = [];
    foreach ($courses as $c) {
        $p = &$byProgram[$c['program_id']];
        $p = $p ?? ['title' => $c['program_title'], 'kind' => $c['program_kind'], 'courses' => 0, 'trained' => 0, 'expelled' => 0, 'issued' => 0, 'person_hours' => 0];
        $p['courses']++;
        unset($p);
        $fund = trim((string)$c['funding_type']) ?: 'не указано';
        $fu = &$byFunding[$fund];
        $fu = $fu ?? ['title' => $fund, 'courses' => 0, 'trained' => 0, 'person_hours' => 0];
        $fu['courses']++;
        unset($fu);
        $month = substr((string)$c['end_date'], 0, 7);
        $mo = &$byMonth[$month];
        $mo = $mo ?? ['title' => month_name_ru((int)substr($month, 5, 2)) . ' ' . substr($month, 0, 4), 'courses' => 0, 'trained' => 0];
        $mo['courses']++;
        unset($mo);
        $format = trim((string)$c['format']) ?: 'не указана';
        $fm = &$byFormat[$format];
        $fm = $fm ?? ['title' => $format, 'group' => stats_form_group($format), 'courses' => 0, 'trained' => 0, 'person_hours' => 0];
        $fm['courses']++;
        unset($fm);
        $byForm[stats_form_group((string)$c['format'])]['courses']++;
    }
    foreach ($apps as $a) {
        $c = $courses[$a['course_id']];
        $st = $a['_st'];
        $district = stats_app_district($st, $a['user_district']);
        $org = !empty($st['org_id']) && isset($orgNames[$st['org_id']]) ? (string)$orgNames[$st['org_id']] : trim(preg_replace('/\s+/u', ' ', (string)($st['workplace'] ?? '')));
        $org = $org !== '' ? $org : 'не указана';
        $format = trim((string)$c['format']) ?: 'не указана';
        $form = stats_form_group((string)$c['format']);
        $trained = $a['status'] !== 'expelled';
        $hours = $trained ? (int)$c['hours'] : 0;
        $fund = trim((string)$c['funding_type']) ?: 'не указано';
        $month = substr((string)$c['end_date'], 0, 7);
        $d = &$byDistrict[$district];
        $d = $d ?? ['title' => $district, 'trained' => 0, 'expelled' => 0, 'person_hours' => 0];
        if ($trained) {
            $totals['trained']++;
            $totals['person_hours'] += $hours;
            $byProgram[$c['program_id']]['trained']++;
            $byProgram[$c['program_id']]['person_hours'] += $hours;
            $byFunding[$fund]['trained']++;
            $byFunding[$fund]['person_hours'] += $hours;
            $byMonth[$month]['trained']++;
            $d['trained']++;
            $d['person_hours'] += $hours;
            $byFormat[$format]['trained']++;
            $byFormat[$format]['person_hours'] += $hours;
            $byForm[$form]['trained']++;
            $byForm[$form]['person_hours'] += $hours;
            $totals[$form]++;
            if (mb_strtolower($fund) === 'госзадание') {
                $totals['state_task']++;
            }
            $od = &$byOrg[$district];
            $od = $od ?? ['title' => $district, 'trained' => 0, 'orgs' => []];
            $od['trained']++;
            $od['orgs'][$org] = ($od['orgs'][$org] ?? 0) + 1;
            unset($od);
        } else {
            $totals['expelled']++;
            $byProgram[$c['program_id']]['expelled']++;
            $d['expelled']++;
        }
        unset($d);
        if (!empty($a['printed_at'])) {
            $totals['issued']++;
            $byProgram[$c['program_id']]['issued']++;
        }
        $isPp = $c['program_kind'] === 'ПП';
        $listeners[] = [
            'fio' => $a['full_name'],
            'course' => $c['code'],
            'program' => $c['program_title'],
            'end_date' => $c['end_date'],
            'district' => $district,
            'workplace' => $org,
            'format' => $format,
            'position' => (string)($st['position'] ?? ''),
            'funding' => $fund,
            'hours' => (int)$c['hours'],
            'status' => app_status_label((string)$a['status']),
            'doc_number' => $isPp ? ((string)$a['diploma_number'] ?: (string)$a['certificate_number']) : (string)$a['certificate_number'],
            'reg_number' => (string)$a['registration_number'],
        ];
    }
    $sortDesc = static function (array $rows): array {
        uasort($rows, static function ($a, $b) {
            return [$b['trained'], $a['title']] <=> [$a['trained'], $b['title']];
        });
        return array_values($rows);
    };
    ksort($byMonth);
    foreach ($byOrg as &$od) {
        arsort($od['orgs']);
        $od['org_count'] = count($od['orgs']);
    }
    unset($od);
    uasort($byOrg, static function ($a, $b) {
        return [$b['trained'], $a['title']] <=> [$a['trained'], $b['title']];
    });

    $teachers = [];
    $sWhere = array_merge(['s.session_date BETWEEN ? AND ?'], $baseWhere);
    $sArgs = array_merge([$f['from'], $f['to']], $baseArgs);
    $stmt = $pdo->prepare('SELECT s.teacher_id, s.session_type, s.hours, s.course_id, u.full_name
        FROM schedule_items s JOIN courses c ON c.id = s.course_id JOIN programs p ON p.id = c.program_id
        LEFT JOIN users u ON u.id = s.teacher_id WHERE ' . implode(' AND ', $sWhere));
    $stmt->execute($sArgs);
    foreach ($stmt->fetchAll() as $s) {
        $key = $s['teacher_id'] ?: '-';
        $t = &$teachers[$key];
        $t = $t ?? ['title' => $s['full_name'] ?: 'Преподаватель не назначен', 'sessions' => 0, 'courses' => [], 'total' => 0.0,
            'lecture' => 0.0, 'practice' => 0.0, 'self' => 0.0, 'attestation' => 0.0];
        $h = (float)$s['hours'];
        $t['sessions']++;
        $t['courses'][$s['course_id']] = true;
        $t['total'] += $h;
        $t[stats_session_kind((string)$s['session_type'])] += $h;
        unset($t);
    }
    foreach ($teachers as &$t) {
        $t['courses'] = count($t['courses']);
    }
    unset($t);
    uasort($teachers, static function ($a, $b) {
        return [$b['total'], $a['title']] <=> [$a['total'], $b['title']];
    });

    return [
        'totals' => $totals,
        'courses' => array_values($courses),
        'by_program' => $sortDesc($byProgram),
        'by_district' => $sortDesc($byDistrict),
        'by_funding' => $sortDesc($byFunding),
        'by_month' => array_values($byMonth),
        'by_form' => array_values($byForm),
        'by_format' => $sortDesc($byFormat),
        'by_org' => array_values($byOrg),
        'by_start_month' => stats_by_start_month($pdo, $f, $managerId),
        'upcoming' => stats_upcoming($pdo, $f, $managerId),
        'teachers' => array_values($teachers),
        'listeners' => $listeners,
    ];
}

/** Курсы по месяцам начала с разбивкой по статусу (как «Курсы по месяцам» на планшете методиста). */
function stats_by_start_month(PDO $pdo, array $f, ?string $managerId): array
{
    [$where, $args] = stats_course_where($f, $managerId);
    array_unshift($where, 'c.start_date BETWEEN ? AND ?');
    array_unshift($args, $f['from'], $f['to']);
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(c.start_date, '%Y-%m') AS m, c.status, COUNT(*) AS n,
        SUM((SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status IN ('accepted','enrolled','completed'))) AS listeners
        FROM courses c JOIN programs p ON p.id = c.program_id WHERE " . implode(' AND ', $where) . ' GROUP BY m, c.status ORDER BY m');
    $stmt->execute($args);
    $months = [];
    foreach ($stmt->fetchAll() as $r) {
        $m = &$months[$r['m']];
        $m = $m ?? ['title' => month_name_ru((int)substr($r['m'], 5, 2)) . ' ' . substr($r['m'], 0, 4), 'courses' => 0, 'listeners' => 0, 'statuses' => []];
        $m['courses'] += (int)$r['n'];
        $m['listeners'] += (int)$r['listeners'];
        $m['statuses'][(string)$r['status']] = (int)$r['n'];
        unset($m);
    }
    return array_values($months);
}

/** Ближайшие курсы (начало сегодня и позже) с числом записавшихся. */
function stats_upcoming(PDO $pdo, array $f, ?string $managerId, int $limit = 12): array
{
    [$where, $args] = stats_course_where($f, $managerId);
    $where[] = 'c.start_date >= CURDATE()';
    $stmt = $pdo->prepare("SELECT c.id, c.code, c.start_date, c.end_date, c.status, c.format, c.funding_type, c.listeners_planned AS capacity, p.title AS program_title,
        (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status IN ('pending','accepted','enrolled')) AS listeners
        FROM courses c JOIN programs p ON p.id = c.program_id WHERE " . implode(' AND ', $where) . ' ORDER BY c.start_date, c.code LIMIT ' . $limit);
    $stmt->execute($args);
    return $stmt->fetchAll();
}

/** Круговая диаграмма (conic-gradient): первые $top долей, остальное — «прочие». */
function stats_pie(array $rows, string $key, int $top = 7): array
{
    $palette = ['#6366f1', '#38bdf8', '#f59e0b', '#ec4899', '#10b981', '#a78bfa', '#f97316', '#14b8a6', '#facc15', '#818cf8', '#fb7185', '#94a3b8'];
    $rows = array_values(array_filter($rows, static function ($r) use ($key) { return (float)$r[$key] > 0; }));
    $total = array_sum(array_column($rows, $key));
    if ($total <= 0) {
        return ['slices' => [], 'gradient' => '', 'total' => 0];
    }
    $slices = array_slice($rows, 0, $top);
    $rest = array_sum(array_column(array_slice($rows, $top), $key));
    $out = [];
    foreach ($slices as $i => $r) {
        $out[] = ['title' => $r['title'], 'value' => $r[$key], 'color' => $palette[$i % count($palette)]];
    }
    if ($rest > 0) {
        $out[] = ['title' => 'Прочие', 'value' => $rest, 'color' => '#e2e5ef'];
    }
    $acc = 0.0;
    $stops = [];
    foreach ($out as &$sl) {
        $from = $acc;
        $acc += $sl['value'] / $total * 100;
        $sl['share'] = $sl['value'] / $total * 100;
        $stops[] = $sl['color'] . ' ' . round($from, 2) . '% ' . round($acc, 2) . '%';
    }
    unset($sl);
    return ['slices' => $out, 'gradient' => 'conic-gradient(' . implode(', ', $stops) . ')', 'total' => $total];
}

function stats_xlsx(array $s, array $f): string
{
    $period = format_date($f['from']) . ' — ' . format_date($f['to']);
    $num = static function ($v) {
        $v = (float)$v;
        return floor($v) === $v ? (int)$v : $v;
    };
    $summary = [
        ['Показатель', 'Значение'],
        ['Период (дата окончания курса)', $period],
        ['Вид программ', $f['kind'] !== '' ? $f['kind'] : 'все'],
        ['Форма обучения', $f['form'] !== '' ? stats_form_groups()[$f['form']] : 'все'],
        ['Финансирование', $f['funding'] !== '' ? $f['funding'] : 'все'],
        ['Район', $f['district'] !== '' ? $f['district'] : 'все'],
        ['Категория слушателей', $f['category'] !== '' ? $f['category'] : 'все'],
        ['Курсов', $s['totals']['courses']],
        ['Обучено слушателей', $s['totals']['trained']],
        ['  из них очно', $s['totals']['ochno']],
        ['  из них дистант', $s['totals']['distant']],
        ['  из них по госзаданию', $s['totals']['state_task']],
        ['Отчислено', $s['totals']['expelled']],
        ['Выдано документов', $s['totals']['issued']],
        ['Человеко-часов', $s['totals']['person_hours']],
    ];
    $programs = [['Программа', 'Вид', 'Курсов', 'Обучено', 'Отчислено', 'Выдано документов', 'Человеко-часов']];
    foreach ($s['by_program'] as $r) {
        $programs[] = [$r['title'], $r['kind'], $r['courses'], $r['trained'], $r['expelled'], $r['issued'], $r['person_hours']];
    }
    $districts = [['Город / район', 'Обучено', 'Отчислено', 'Человеко-часов']];
    foreach ($s['by_district'] as $r) {
        $districts[] = [$r['title'], $r['trained'], $r['expelled'], $r['person_hours']];
    }
    $funding = [['Источник финансирования', 'Курсов', 'Обучено', 'Человеко-часов']];
    foreach ($s['by_funding'] as $r) {
        $funding[] = [$r['title'], $r['courses'], $r['trained'], $r['person_hours']];
    }
    $forms = [['Форма обучения', 'Группа', 'Курсов', 'Обучено', 'Человеко-часов']];
    foreach ($s['by_format'] as $r) {
        $forms[] = [$r['title'], stats_form_groups()[$r['group']], $r['courses'], $r['trained'], $r['person_hours']];
    }
    foreach ($s['by_form'] as $r) {
        $forms[] = ['Итого: ' . $r['title'], '', $r['courses'], $r['trained'], $r['person_hours']];
    }
    $orgs = [['Город / район', 'Образовательная организация', 'Обучено']];
    foreach ($s['by_org'] as $d) {
        foreach ($d['orgs'] as $name => $n) {
            $orgs[] = [$d['title'], $name, $n];
        }
    }
    $starts = [['Месяц начала', 'Курсов', 'Слушателей', 'Статусы']];
    foreach ($s['by_start_month'] as $r) {
        $parts = [];
        foreach ($r['statuses'] as $st => $n) {
            $parts[] = $st . ': ' . $n;
        }
        $starts[] = [$r['title'], $r['courses'], $r['listeners'], implode(', ', $parts)];
    }
    $upcoming = [['Код', 'Программа', 'Начало', 'Окончание', 'Форма', 'Финансирование', 'Статус', 'Записалось', 'План слушателей']];
    foreach ($s['upcoming'] as $c) {
        $upcoming[] = [$c['code'], $c['program_title'], format_date($c['start_date']), format_date($c['end_date']), $c['format'], $c['funding_type'], $c['status'], (int)$c['listeners'], (int)$c['capacity']];
    }
    $months = [['Месяц окончания', 'Курсов', 'Обучено']];
    foreach ($s['by_month'] as $r) {
        $months[] = [$r['title'], $r['courses'], $r['trained']];
    }
    $teachers = [['Преподаватель', 'Курсов', 'Занятий', 'Часов всего', 'Лекции', 'Практика', 'Самостоятельная', 'Аттестация']];
    $sum = [0, 0, 0.0, 0.0, 0.0, 0.0, 0.0];
    foreach ($s['teachers'] as $r) {
        $teachers[] = [$r['title'], $r['courses'], $r['sessions'], $num($r['total']), $num($r['lecture']), $num($r['practice']), $num($r['self']), $num($r['attestation'])];
        $sum = [$sum[0] + $r['courses'], $sum[1] + $r['sessions'], $sum[2] + $r['total'], $sum[3] + $r['lecture'], $sum[4] + $r['practice'], $sum[5] + $r['self'], $sum[6] + $r['attestation']];
    }
    $teachers[] = ['Итого', '', $sum[1], $num($sum[2]), $num($sum[3]), $num($sum[4]), $num($sum[5]), $num($sum[6])];
    $courses = [['Код', 'Программа', 'Вид', 'Начало', 'Окончание', 'Часов', 'Финансирование', 'Руководитель', 'Статус']];
    foreach ($s['courses'] as $c) {
        $courses[] = [$c['code'], $c['program_title'], $c['program_kind'], format_date($c['start_date']), format_date($c['end_date']), (int)$c['hours'],
            $c['funding_type'], $c['manager_name'], $c['status']];
    }
    $listeners = [['ФИО', 'Курс', 'Программа', 'Окончание', 'Город / район', 'Образовательная организация', 'Должность', 'Форма обучения', 'Финансирование', 'Часов', 'Статус', '№ документа', 'Рег. номер']];
    foreach ($s['listeners'] as $l) {
        $listeners[] = [$l['fio'], $l['course'], $l['program'], format_date($l['end_date']), $l['district'], $l['workplace'], $l['position'], $l['format'], $l['funding'], $l['hours'], $l['status'], $l['doc_number'], $l['reg_number']];
    }
    return xlsx_build([
        ['title' => 'Сводка', 'rows' => $summary, 'widths' => [36, 28]],
        ['title' => 'По программам', 'rows' => $programs, 'widths' => [60, 8, 10, 10, 11, 12, 14]],
        ['title' => 'По районам', 'rows' => $districts, 'widths' => [36, 10, 11, 14]],
        ['title' => 'По финансированию', 'rows' => $funding, 'widths' => [30, 10, 10, 14]],
        ['title' => 'По форме обучения', 'rows' => $forms, 'widths' => [30, 12, 10, 10, 14], 'bold_rows' => [count($forms) - 2, count($forms) - 1]],
        ['title' => 'По организациям', 'rows' => $orgs, 'widths' => [30, 60, 10]],
        ['title' => 'Курсы по месяцам начала', 'rows' => $starts, 'widths' => [22, 10, 12, 50]],
        ['title' => 'Ближайшие курсы', 'rows' => $upcoming, 'widths' => [10, 50, 12, 12, 24, 16, 16, 12, 8]],
        ['title' => 'По месяцам', 'rows' => $months, 'widths' => [22, 10, 10]],
        ['title' => 'Нагрузка преподавателей', 'rows' => $teachers, 'widths' => [36, 9, 10, 12, 10, 10, 15, 12], 'bold_rows' => [count($teachers) - 1]],
        ['title' => 'Курсы', 'rows' => $courses, 'widths' => [10, 50, 6, 12, 12, 8, 16, 30, 14]],
        ['title' => 'Слушатели', 'rows' => $listeners, 'widths' => [32, 9, 44, 12, 22, 36, 22, 22, 16, 7, 12, 16, 14]],
    ]);
}
