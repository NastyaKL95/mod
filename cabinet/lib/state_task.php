<?php
declare(strict_types=1);

/**
 * Выполнение государственного задания: план (слушатели и человеко-часы по кварталам, отдельно ПК и ПП)
 * против факта по курсам с финансированием «госзадание».
 * Курс относится к месяцу и кварталу даты окончания. Факт — зачисленные и завершившие на курсах, которые уже закончились;
 * прогноз — то же по курсам, которые ещё идут или впереди (если зачисленных пока нет — плановое число слушателей курса).
 */

function state_task_kinds(): array
{
    return ['ПК' => 'Повышение квалификации', 'ПП' => 'Профессиональная переподготовка'];
}

function state_task_funding_sql(string $alias = 'c'): string
{
    return "LOWER(TRIM($alias.funding_type)) IN ('госзадание', 'государственное задание')";
}

function state_task_years(PDO $pdo): array
{
    $years = $pdo->query('SELECT DISTINCT YEAR(c.end_date) FROM courses c WHERE c.end_date IS NOT NULL AND ' . state_task_funding_sql()
        . ' UNION SELECT DISTINCT year FROM state_task_plan')->fetchAll(PDO::FETCH_COLUMN);
    $years = array_map('intval', $years);
    $years[] = (int)date('Y');
    $years = array_values(array_unique($years));
    rsort($years);
    return $years;
}

/** План: [kind][quarter] => ['listeners' => int, 'person_hours' => int]. */
function state_task_plan(PDO $pdo, int $year): array
{
    $plan = [];
    foreach (array_keys(state_task_kinds()) as $k) {
        for ($q = 1; $q <= 4; $q++) {
            $plan[$k][$q] = ['listeners' => 0, 'person_hours' => 0];
        }
    }
    $stmt = $pdo->prepare('SELECT * FROM state_task_plan WHERE year = ?');
    $stmt->execute([$year]);
    foreach ($stmt->fetchAll() as $r) {
        if (isset($plan[$r['kind']][(int)$r['quarter']])) {
            $plan[$r['kind']][(int)$r['quarter']] = ['listeners' => (int)$r['listeners'], 'person_hours' => (int)$r['person_hours']];
        }
    }
    return $plan;
}

function state_task_plan_meta(PDO $pdo, int $year): ?array
{
    $stmt = $pdo->prepare('SELECT p.updated_at, u.full_name FROM state_task_plan p LEFT JOIN users u ON u.id = p.updated_by
        WHERE p.year = ? AND p.updated_at IS NOT NULL ORDER BY p.updated_at DESC LIMIT 1');
    $stmt->execute([$year]);
    return $stmt->fetch() ?: null;
}

/** $data[kind][quarter][listeners|person_hours] из формы. */
function state_task_plan_save(PDO $pdo, int $year, array $data, string $userId): array
{
    $stmt = $pdo->prepare('REPLACE INTO state_task_plan (year, quarter, kind, listeners, person_hours, updated_at, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $sum = ['listeners' => 0, 'person_hours' => 0];
    foreach (array_keys(state_task_kinds()) as $k) {
        for ($q = 1; $q <= 4; $q++) {
            $l = max(0, min(1000000, (int)preg_replace('/\D/', '', (string)($data[$k][$q]['listeners'] ?? ''))));
            $h = max(0, min(100000000, (int)preg_replace('/\D/', '', (string)($data[$k][$q]['person_hours'] ?? ''))));
            $stmt->execute([$year, $q, $k, $l, $h, date('Y-m-d H:i:s'), $userId]);
            $sum['listeners'] += $l;
            $sum['person_hours'] += $h;
        }
    }
    return $sum;
}

function state_task_pct(int $fact, int $plan): ?float
{
    return $plan > 0 ? round($fact * 100 / $plan, 1) : null;
}

/**
 * Сводка за год. $kind — '' (все), 'ПК' или 'ПП'. $today — для тестов.
 */
function state_task_collect(PDO $pdo, int $year, string $kind = '', ?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $where = ['c.end_date BETWEEN ? AND ?', "c.status <> 'отменен'", state_task_funding_sql()];
    $args = [$year . '-01-01', $year . '-12-31'];
    if (isset(state_task_kinds()[$kind])) {
        $where[] = 'p.kind = ?';
        $args[] = $kind;
    }
    $stmt = $pdo->prepare("SELECT c.id, c.code, c.status, c.start_date, c.end_date, c.hours, c.listeners_planned, c.format,
            p.title AS program_title, p.kind AS program_kind, p.department, u.full_name AS manager_name,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status IN ('enrolled', 'completed')) AS trained,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status = 'expelled') AS expelled,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.status IN ('pending', 'accepted')) AS applied
        FROM courses c JOIN programs p ON p.id = c.program_id LEFT JOIN users u ON u.id = c.manager_id
        WHERE " . implode(' AND ', $where) . ' ORDER BY c.end_date, c.code');
    $stmt->execute($args);
    $courses = $stmt->fetchAll();
    $sessionsByCourse = sessions_for_courses($pdo, array_column($courses, 'id'));

    $planAll = state_task_plan($pdo, $year);
    $kinds = $kind !== '' && isset($planAll[$kind]) ? [$kind] : array_keys(state_task_kinds());
    $empty = static function (): array {
        return ['plan_l' => 0, 'plan_h' => 0, 'fact_l' => 0, 'fact_h' => 0, 'exp_l' => 0, 'exp_h' => 0, 'courses_done' => 0, 'courses_ahead' => 0];
    };
    $quarters = [];
    for ($q = 1; $q <= 4; $q++) {
        $quarters[$q] = $empty() + ['title' => $q . ' квартал'];
        foreach ($kinds as $k) {
            $quarters[$q]['plan_l'] += $planAll[$k][$q]['listeners'];
            $quarters[$q]['plan_h'] += $planAll[$k][$q]['person_hours'];
        }
    }
    $months = [];
    for ($m = 1; $m <= 12; $m++) {
        $q = (int)ceil($m / 3);
        $months[$m] = $empty() + ['title' => month_name_ru($m), 'quarter' => $q];
        // Квартальный план делится по месяцам поровну, остаток — в последний месяц квартала.
        foreach (['l', 'h'] as $x) {
            $qp = $quarters[$q]['plan_' . $x];
            $months[$m]['plan_' . $x] = intdiv($qp, 3) + ($m % 3 === 0 ? $qp % 3 : 0);
        }
    }
    $byKind = [];
    foreach ($kinds as $k) {
        $byKind[$k] = $empty() + ['title' => state_task_kinds()[$k]];
        for ($q = 1; $q <= 4; $q++) {
            $byKind[$k]['plan_l'] += $planAll[$k][$q]['listeners'];
            $byKind[$k]['plan_h'] += $planAll[$k][$q]['person_hours'];
        }
    }
    $byDept = [];
    $groupSizes = [];
    foreach ($courses as &$c) {
        $m = (int)substr((string)$c['end_date'], 5, 2);
        $q = (int)ceil($m / 3);
        $phase = course_phase_from_sessions($sessionsByCourse[$c['id']] ?? [], $today);
        $done = $c['status'] === 'завершен' || $phase === 'after' || ($phase === 'unknown' && (string)$c['end_date'] < $today);
        $trained = (int)$c['trained'];
        $hours = (int)$c['hours'];
        $c['done'] = $done;
        if ($done) {
            $c['stage'] = 'done';
        } elseif ($phase === 'running') {
            $c['stage'] = 'running';
        } elseif ($phase === 'break') {
            $c['stage'] = 'break';
        } elseif ($phase === 'before') {
            $c['stage'] = 'ahead';
        } else {
            $c['stage'] = (string)$c['start_date'] !== '' && (string)$c['start_date'] <= $today ? 'running' : 'ahead';
        }
        $c['expected'] = $done ? $trained : ($trained > 0 ? $trained : (int)$c['listeners_planned']);
        $c['person_hours'] = $c['expected'] * $hours;
        $dept = trim((string)$c['department']) ?: 'не указана';
        $d = &$byDept[$dept];
        $d = $d ?? $empty() + ['title' => $dept];
        $targets = [&$months[$m], &$quarters[$q], &$d];
        if (isset($byKind[$c['program_kind']])) {
            $targets[] = &$byKind[$c['program_kind']];
        }
        foreach ($targets as &$t) {
            if ($done) {
                $t['fact_l'] += $trained;
                $t['fact_h'] += $trained * $hours;
                $t['courses_done']++;
            } else {
                $t['exp_l'] += $c['expected'];
                $t['exp_h'] += $c['expected'] * $hours;
                $t['courses_ahead']++;
            }
        }
        unset($t, $d, $targets);
        if ($done && $trained > 0) {
            $groupSizes[] = $trained;
        }
    }
    unset($c);

    $total = $empty();
    foreach ($quarters as $qq) {
        foreach ($total as $k => $_) {
            $total[$k] += $qq[$k];
        }
    }
    $cum = ['plan_l' => 0, 'plan_h' => 0, 'fact_l' => 0, 'fact_h' => 0, 'exp_l' => 0, 'exp_h' => 0];
    $curMonth = (int)substr($today, 0, 4) === $year ? (int)substr($today, 5, 2) : ((int)substr($today, 0, 4) > $year ? 12 : 0);
    foreach ($months as $m => &$mo) {
        foreach ($cum as $k => $_) {
            $cum[$k] += $mo[$k];
            $mo['cum_' . $k] = $cum[$k];
        }
        $mo['past'] = $m <= $curMonth;
    }
    unset($mo);
    // План на сегодня: полные прошедшие месяцы плюс доля текущего.
    $planToDate = ['l' => 0, 'h' => 0];
    foreach ($months as $m => $mo) {
        $share = $m < $curMonth || (int)substr($today, 0, 4) > $year ? 1.0 : ($m === $curMonth ? (int)substr($today, 8, 2) / (int)date('t', strtotime($today)) : 0.0);
        $planToDate['l'] += $mo['plan_l'] * $share;
        $planToDate['h'] += $mo['plan_h'] * $share;
    }
    $forecastL = $total['fact_l'] + $total['exp_l'];
    $forecastH = $total['fact_h'] + $total['exp_h'];
    $avgGroup = $groupSizes ? array_sum($groupSizes) / count($groupSizes) : 0;
    $gapL = max(0, $total['plan_l'] - $forecastL);
    uasort($byDept, static function ($a, $b) { return ($b['fact_h'] + $b['exp_h']) <=> ($a['fact_h'] + $a['exp_h']); });

    return [
        'year' => $year,
        'kind' => $kind,
        'today' => $today,
        'courses' => $courses,
        'months' => $months,
        'quarters' => $quarters,
        'by_kind' => $byKind,
        'by_dept' => array_values($byDept),
        'total' => $total + [
            'forecast_l' => $forecastL,
            'forecast_h' => $forecastH,
            'plan_to_date_l' => (int)round($planToDate['l']),
            'plan_to_date_h' => (int)round($planToDate['h']),
            'pct_l' => state_task_pct($total['fact_l'], $total['plan_l']),
            'pct_h' => state_task_pct($total['fact_h'], $total['plan_h']),
            'forecast_pct_l' => state_task_pct($forecastL, $total['plan_l']),
            'forecast_pct_h' => state_task_pct($forecastH, $total['plan_h']),
            'gap_l' => $gapL,
            'gap_h' => max(0, $total['plan_h'] - $forecastH),
            'avg_group' => round($avgGroup, 1),
            'courses_needed' => $gapL > 0 && $avgGroup > 0 ? (int)ceil($gapL / $avgGroup) : 0,
        ],
        'has_plan' => $total['plan_l'] > 0 || $total['plan_h'] > 0,
    ];
}

function state_task_stage_labels(): array
{
    return ['done' => 'завершён', 'running' => 'идёт', 'break' => 'перерыв', 'ahead' => 'впереди'];
}

function state_task_xlsx(array $s): string
{
    $pct = static function (?float $v) { return $v === null ? '—' : $v; };
    $kindTitle = $s['kind'] !== '' ? state_task_kinds()[$s['kind']] : 'ПК и ПП';
    $t = $s['total'];
    $summary = [
        ['Показатель', 'Слушатели', 'Человеко-часы'],
        ['Год', $s['year'], ''],
        ['Программы', $kindTitle, ''],
        ['План на год', $t['plan_l'], $t['plan_h']],
        ['План на ' . format_date($s['today']), $t['plan_to_date_l'], $t['plan_to_date_h']],
        ['Факт (завершённые курсы)', $t['fact_l'], $t['fact_h']],
        ['Выполнение годового плана, %', $pct($t['pct_l']), $pct($t['pct_h'])],
        ['Ожидается по идущим и будущим курсам', $t['exp_l'], $t['exp_h']],
        ['Прогноз на конец года', $t['forecast_l'], $t['forecast_h']],
        ['Прогноз выполнения, %', $pct($t['forecast_pct_l']), $pct($t['forecast_pct_h'])],
        ['Не хватает до плана', $t['gap_l'], $t['gap_h']],
        ['Средняя группа на завершённых курсах', $t['avg_group'], ''],
        ['Нужно ещё курсов (при средней группе)', $t['courses_needed'], ''],
    ];
    $head = ['Период', 'План, слуш.', 'Факт, слуш.', 'Ожидается, слуш.', '% плана', 'План, чел.-ч', 'Факт, чел.-ч', 'Ожидается, чел.-ч', '% плана', 'Курсов завершено', 'Курсов впереди'];
    $row = static function (array $r) use ($pct): array {
        return [$r['title'], $r['plan_l'], $r['fact_l'], $r['exp_l'], $pct(state_task_pct($r['fact_l'], $r['plan_l'])),
            $r['plan_h'], $r['fact_h'], $r['exp_h'], $pct(state_task_pct($r['fact_h'], $r['plan_h'])), $r['courses_done'], $r['courses_ahead']];
    };
    $quarters = [$head];
    foreach ($s['quarters'] as $q) {
        $quarters[] = $row($q);
    }
    $quarters[] = $row($t + ['title' => 'Итого за год']);
    $months = [array_merge($head, ['План нарастающим, слуш.', 'Факт нарастающим, слуш.', 'План нарастающим, чел.-ч', 'Факт нарастающим, чел.-ч'])];
    foreach ($s['months'] as $m) {
        $months[] = array_merge($row($m), [$m['cum_plan_l'], $m['cum_fact_l'], $m['cum_plan_h'], $m['cum_fact_h']]);
    }
    $kinds = [array_merge(['Вид программ'], array_slice($head, 1))];
    foreach ($s['by_kind'] as $k) {
        $kinds[] = $row($k);
    }
    $depts = [['Кафедра', 'Факт, слуш.', 'Ожидается, слуш.', 'Факт, чел.-ч', 'Ожидается, чел.-ч', 'Курсов завершено', 'Курсов впереди']];
    foreach ($s['by_dept'] as $d) {
        $depts[] = [$d['title'], $d['fact_l'], $d['exp_l'], $d['fact_h'], $d['exp_h'], $d['courses_done'], $d['courses_ahead']];
    }
    $courses = [['Код', 'Программа', 'Вид', 'Кафедра', 'Руководитель', 'Начало', 'Окончание', 'Часов', 'Этап', 'План слушателей', 'Подали заявки', 'Обучено', 'Отчислено', 'Человеко-часов (факт или прогноз)']];
    foreach ($s['courses'] as $c) {
        $courses[] = [$c['code'], $c['program_title'], $c['program_kind'], (string)$c['department'], (string)$c['manager_name'], format_date($c['start_date']), format_date($c['end_date']),
            (int)$c['hours'], state_task_stage_labels()[$c['stage']], (int)$c['listeners_planned'], (int)$c['applied'], (int)$c['trained'], (int)$c['expelled'], $c['person_hours']];
    }
    return xlsx_build([
        ['title' => 'Сводка', 'rows' => $summary, 'widths' => [44, 16, 16], 'header_rows' => 1],
        ['title' => 'По кварталам', 'rows' => $quarters, 'widths' => [16, 11, 11, 14, 9, 12, 12, 14, 9, 12, 12], 'header_rows' => 1],
        ['title' => 'По месяцам', 'rows' => $months, 'widths' => [12, 11, 11, 14, 9, 12, 12, 14, 9, 12, 12, 14, 14, 14, 14], 'header_rows' => 1],
        ['title' => 'По видам программ', 'rows' => $kinds, 'widths' => [34, 11, 11, 14, 9, 12, 12, 14, 9, 12, 12], 'header_rows' => 1],
        ['title' => 'По кафедрам', 'rows' => $depts, 'widths' => [44, 12, 14, 12, 14, 12, 12], 'header_rows' => 1],
        ['title' => 'Курсы', 'rows' => $courses, 'widths' => [10, 50, 6, 34, 26, 11, 11, 7, 10, 10, 10, 9, 9, 14], 'header_rows' => 1],
    ]);
}
