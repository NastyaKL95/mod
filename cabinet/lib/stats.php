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
    return [
        'from' => $from,
        'to' => $to,
        'kind' => in_array($kind, ['ПК', 'ПП'], true) ? $kind : '',
        'manager_id' => can_oversee($user) ? (string)($_GET['manager_id'] ?? '') : '',
    ];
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
    $where = ["c.end_date BETWEEN ? AND ?", "c.status <> 'отменен'"];
    $args = [$f['from'], $f['to']];
    if ($f['kind'] !== '') {
        $where[] = 'p.kind = ?';
        $args[] = $f['kind'];
    }
    $managerId = $scopeManagerId ?? ($f['manager_id'] !== '' ? $f['manager_id'] : null);
    if ($managerId !== null) {
        $where[] = 'c.manager_id = ?';
        $args[] = $managerId;
    }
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

    $totals = ['courses' => count($courses), 'trained' => 0, 'expelled' => 0, 'issued' => 0, 'person_hours' => 0];
    $byProgram = $byDistrict = $byFunding = $byMonth = [];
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
    }
    foreach ($apps as $a) {
        $c = $courses[$a['course_id']];
        $st = json_decode((string)$a['statement_data'], true) ?: [];
        $district = trim((string)($st['district'] ?? '')) ?: (trim((string)$a['user_district']) ?: 'не указан');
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
            'workplace' => (string)($st['workplace'] ?? ''),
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

    $teachers = [];
    $sWhere = ['s.session_date BETWEEN ? AND ?', "c.status <> 'отменен'"];
    $sArgs = [$f['from'], $f['to']];
    if ($f['kind'] !== '') {
        $sWhere[] = 'p.kind = ?';
        $sArgs[] = $f['kind'];
    }
    if ($managerId !== null) {
        $sWhere[] = 'c.manager_id = ?';
        $sArgs[] = $managerId;
    }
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
        'teachers' => array_values($teachers),
        'listeners' => $listeners,
    ];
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
        ['Курсов', $s['totals']['courses']],
        ['Обучено слушателей', $s['totals']['trained']],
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
    $listeners = [['ФИО', 'Курс', 'Программа', 'Окончание', 'Город / район', 'Место работы', 'Должность', 'Финансирование', 'Часов', 'Статус', '№ документа', 'Рег. номер']];
    foreach ($s['listeners'] as $l) {
        $listeners[] = [$l['fio'], $l['course'], $l['program'], format_date($l['end_date']), $l['district'], $l['workplace'], $l['position'], $l['funding'], $l['hours'], $l['status'], $l['doc_number'], $l['reg_number']];
    }
    return xlsx_build([
        ['title' => 'Сводка', 'rows' => $summary, 'widths' => [36, 28]],
        ['title' => 'По программам', 'rows' => $programs, 'widths' => [60, 8, 10, 10, 11, 12, 14]],
        ['title' => 'По районам', 'rows' => $districts, 'widths' => [36, 10, 11, 14]],
        ['title' => 'По финансированию', 'rows' => $funding, 'widths' => [30, 10, 10, 14]],
        ['title' => 'По месяцам', 'rows' => $months, 'widths' => [22, 10, 10]],
        ['title' => 'Нагрузка преподавателей', 'rows' => $teachers, 'widths' => [36, 9, 10, 12, 10, 10, 15, 12], 'bold_rows' => [count($teachers) - 1]],
        ['title' => 'Курсы', 'rows' => $courses, 'widths' => [10, 50, 6, 12, 12, 8, 16, 30, 14]],
        ['title' => 'Слушатели', 'rows' => $listeners, 'widths' => [32, 9, 44, 12, 22, 36, 22, 16, 7, 12, 16, 14]],
    ]);
}
