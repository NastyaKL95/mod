<?php
declare(strict_types=1);

/** Начало и конец занятия в минутах от полуночи (как в session_time_range: 45 минут и 10 минут перерыва между парами). */
function session_bounds(?string $start, $hours): ?array
{
    if (!$start || !preg_match('/^(\d{1,2}):(\d{2})/', $start, $m)) {
        return null;
    }
    $from = (int)$m[1] * 60 + (int)$m[2];
    $h = max(0.0, (float)$hours);
    $pairs = (int)ceil($h / 2);
    $length = (int)round($h * 45 + max(0, $pairs - 1) * 10);
    return [$from, $from + max(1, $length)];
}

function minutes_label(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
}

function normalize_room(?string $room): string
{
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string)$room)));
}

/** Занятия всех курсов за период с курсом и преподавателем. */
function schedule_between(PDO $pdo, string $from, string $to): array
{
    $stmt = $pdo->prepare('SELECT s.*, c.code AS course_code, c.manager_id, p.title AS program_title, u.full_name AS teacher_name, g.name AS group_name,
            cs.number AS session_number, cs.title AS session_title
        FROM schedule_items s
        JOIN courses c ON c.id = s.course_id
        JOIN programs p ON p.id = c.program_id
        LEFT JOIN users u ON u.id = s.teacher_id
        LEFT JOIN course_groups g ON g.id = s.group_id
        LEFT JOIN course_sessions cs ON cs.id = s.course_session_id
        WHERE s.session_date BETWEEN ? AND ?
        ORDER BY s.session_date, s.start_time, c.code');
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

/**
 * Накладки: один преподаватель или одна аудитория в одно время.
 * @return array<string, string[]> id занятия => описания конфликтов
 */
function schedule_conflicts(array $items): array
{
    $byDate = [];
    foreach ($items as $item) {
        $bounds = session_bounds($item['start_time'] ?? null, $item['hours'] ?? 0);
        if ($bounds) {
            $item['_b'] = $bounds;
            $byDate[$item['session_date']][] = $item;
        }
    }
    $out = [];
    foreach ($byDate as $list) {
        $n = count($list);
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $a = $list[$i];
                $b = $list[$j];
                if ($a['_b'][0] >= $b['_b'][1] || $b['_b'][0] >= $a['_b'][1]) {
                    continue;
                }
                $reasons = [];
                if (!empty($a['teacher_id']) && $a['teacher_id'] === $b['teacher_id']) {
                    $reasons[] = 'преподаватель ' . short_name((string)$a['teacher_name']);
                }
                $room = normalize_room($a['room'] ?? '');
                if ($room !== '' && $room === normalize_room($b['room'] ?? '')) {
                    $reasons[] = 'аудитория ' . trim((string)$a['room']);
                }
                if (!$reasons) {
                    continue;
                }
                $what = implode(' и ', $reasons);
                $out[$a['id']][] = ucfirst_ru($what) . ' занят(а): курс ' . $b['course_code'] . ', ' . minutes_label($b['_b'][0]) . '–' . minutes_label($b['_b'][1]) . ', «' . $b['topic'] . '»';
                $out[$b['id']][] = ucfirst_ru($what) . ' занят(а): курс ' . $a['course_code'] . ', ' . minutes_label($a['_b'][0]) . '–' . minutes_label($a['_b'][1]) . ', «' . $a['topic'] . '»';
            }
        }
    }
    return $out;
}

/** Накладки для занятий указанного курса (сравнение со всеми курсами в те же даты). */
function course_schedule_conflicts(PDO $pdo, array $items): array
{
    if (!$items) {
        return [];
    }
    $dates = array_column($items, 'session_date');
    $all = schedule_between($pdo, min($dates), max($dates));
    $ids = array_flip(array_column($items, 'id'));
    return array_intersect_key(schedule_conflicts($all), $ids);
}

function ucfirst_ru(string $s): string
{
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

/** Понедельник недели, в которую входит дата. */
function week_start(string $date): string
{
    $ts = strtotime($date) ?: time();
    return date('Y-m-d', strtotime('-' . ((int)date('N', $ts) - 1) . ' days', $ts));
}

function month_name_ru(int $month): string
{
    $names = ['', 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
    return $names[$month] ?? '';
}

/** Цвет курса в календаре — стабильный по коду. */
function course_color_index(string $code): int
{
    return abs(crc32($code)) % 8;
}
