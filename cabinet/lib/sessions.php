<?php
declare(strict_types=1);

/**
 * Сессии профессиональной переподготовки.
 * Курс ПП — один набор слушателей; обучение идёт несколькими сессиями со своими сроками.
 */

function course_is_pp(array $course): bool
{
    return ($course['program_kind'] ?? '') === 'ПП';
}

/** Вкладка «Сессии» у переподготовки и у любого курса, где сессий больше одной. */
function course_shows_sessions(PDO $pdo, array $course): bool
{
    if (course_is_pp($course)) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM course_sessions WHERE course_id = ?');
    $stmt->execute([(string)$course['id']]);
    return (int)$stmt->fetchColumn() > 1;
}

function course_session_status_from_course(array $course): string
{
    $map = [
        'текущий' => 'идёт',
        'завершен' => 'завершена',
        'отменен' => 'отменена',
    ];
    return $map[$course['status'] ?? ''] ?? 'планируется';
}

function course_session_statuses(): array
{
    return ['планируется', 'идёт', 'завершена', 'отменена'];
}

function list_course_sessions(PDO $pdo, string $courseId): array
{
    $stmt = $pdo->prepare('SELECT * FROM course_sessions WHERE course_id = ? ORDER BY number, start_date');
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function course_session(PDO $pdo, string $sessionId): ?array
{
    $stmt = $pdo->prepare('SELECT s.*, c.code AS course_code, p.kind AS program_kind
        FROM course_sessions s
        JOIN courses c ON c.id = s.course_id
        JOIN programs p ON p.id = c.program_id
        WHERE s.id = ?');
    $stmt->execute([$sessionId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function course_session_label(array $session): string
{
    $n = (int)($session['number'] ?? 0);
    $title = trim((string)($session['title'] ?? ''));
    $base = $n > 0 ? $n . ' сессия' : 'Сессия';
    return $title !== '' && $title !== $base ? $base . ' · ' . $title : $base;
}

/** Сроки курса ПП = от начала первой сессии до окончания последней. */
function course_sync_dates_from_sessions(PDO $pdo, string $courseId): void
{
    $stmt = $pdo->prepare('SELECT MIN(start_date) AS s, MAX(end_date) AS e, COALESCE(SUM(hours), 0) AS h
        FROM course_sessions WHERE course_id = ? AND status <> \'отменена\'');
    $stmt->execute([$courseId]);
    $row = $stmt->fetch() ?: [];
    $hours = (int)$row['h'];
    $pdo->prepare('UPDATE courses SET start_date = ?, end_date = ?' . ($hours > 0 ? ', hours = ?' : '') . ' WHERE id = ?')
        ->execute($hours > 0
            ? [$row['s'] ?: null, $row['e'] ?: null, $hours, $courseId]
            : [$row['s'] ?: null, $row['e'] ?: null, $courseId]);
}

function course_session_next_number(PDO $pdo, string $courseId): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(MAX(number), 0) FROM course_sessions WHERE course_id = ?');
    $stmt->execute([$courseId]);
    return (int)$stmt->fetchColumn() + 1;
}

/** Сессия 1 из сроков курса, если сессий ещё нет. */
function course_ensure_default_session(PDO $pdo, array $course): void
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM course_sessions WHERE course_id = ?');
    $stmt->execute([(string)$course['id']]);
    if ((int)$stmt->fetchColumn() > 0) {
        return;
    }
    $pdo->prepare('INSERT INTO course_sessions (id, course_id, number, title, start_date, end_date, hours, status)
        VALUES (?,?,?,?,?,?,?,?)')->execute([
        new_id('ses_'),
        $course['id'],
        1,
        course_is_pp($course) ? '1 сессия' : 'Обучение',
        $course['start_date'] ?: null,
        $course['end_date'] ?: null,
        (int)($course['hours'] ?? 0),
        course_session_status_from_course($course),
    ]);
}

/** Для курса ПК сроки и часы единственной сессии совпадают с карточкой курса. */
function course_sync_single_session_from_course(PDO $pdo, array $course): void
{
    course_ensure_default_session($pdo, $course);
    $sessions = list_course_sessions($pdo, (string)$course['id']);
    if (count($sessions) !== 1) {
        return;
    }
    $pdo->prepare('UPDATE course_sessions SET start_date = ?, end_date = ?, hours = ? WHERE id = ?')->execute([
        $course['start_date'] ?: null,
        $course['end_date'] ?: null,
        (int)($course['hours'] ?? 0),
        $sessions[0]['id'],
    ]);
}

/** Занятия без сессии получают сессию по дате; если сессия одна — все занятия курса. */
function course_assign_schedule_sessions(PDO $pdo, ?string $courseId = null): void
{
    $sql = 'UPDATE schedule_items si
        JOIN course_sessions cs ON cs.course_id = si.course_id
          AND (cs.start_date IS NULL OR si.session_date >= cs.start_date)
          AND (cs.end_date IS NULL OR si.session_date <= cs.end_date)
        SET si.course_session_id = cs.id
        WHERE si.course_session_id IS NULL';
    $params = [];
    if ($courseId !== null) {
        $sql .= ' AND si.course_id = ?';
        $params[] = $courseId;
    }
    $pdo->prepare($sql)->execute($params);

    $only = 'UPDATE schedule_items si
        JOIN course_sessions cs ON cs.course_id = si.course_id
        SET si.course_session_id = cs.id
        WHERE si.course_session_id IS NULL
          AND (SELECT COUNT(*) FROM course_sessions x WHERE x.course_id = si.course_id) = 1';
    $params = [];
    if ($courseId !== null) {
        $only .= ' AND si.course_id = ?';
        $params[] = $courseId;
    }
    $pdo->prepare($only)->execute($params);
}

function course_sessions_period_text(array $sessions): string
{
    $parts = [];
    foreach ($sessions as $s) {
        if (($s['status'] ?? '') === 'отменена') {
            continue;
        }
        $label = course_session_label($s);
        if (!empty($s['start_date'])) {
            $label .= ' ' . format_date($s['start_date']);
            if (!empty($s['end_date']) && $s['end_date'] !== $s['start_date']) {
                $label .= ' — ' . format_date($s['end_date']);
            }
        }
        $parts[] = $label;
    }
    return implode('; ', $parts);
}

/**
 * Для курсов без сессий создаёт сессию 1 из сроков курса.
 * Для демо-курса ПП 002989, если сессия одна, разбивает его на две сессии.
 */
function sessions_backfill(PDO $pdo): void
{
    $courses = $pdo->query('SELECT c.id, c.code, c.start_date, c.end_date, c.hours, c.status, p.kind
        FROM courses c JOIN programs p ON p.id = c.program_id')->fetchAll();
    $has = $pdo->prepare('SELECT COUNT(*) FROM course_sessions WHERE course_id = ?');
    $ins = $pdo->prepare('INSERT INTO course_sessions (id, course_id, number, title, start_date, end_date, hours, status)
        VALUES (?,?,?,?,?,?,?,?)');
    foreach ($courses as $c) {
        $has->execute([$c['id']]);
        if ((int)$has->fetchColumn() > 0) {
            continue;
        }
        $status = 'планируется';
        if (($c['status'] ?? '') === 'текущий') {
            $status = 'идёт';
        } elseif (($c['status'] ?? '') === 'завершен') {
            $status = 'завершена';
        } elseif (($c['status'] ?? '') === 'отменен') {
            $status = 'отменена';
        }
        $ins->execute([
            new_id('ses_'), $c['id'], 1,
            ($c['kind'] ?? '') === 'ПП' ? '1 сессия' : 'Обучение',
            $c['start_date'] ?: null, $c['end_date'] ?: null, (int)$c['hours'], $status,
        ]);
    }
    course_assign_schedule_sessions($pdo);

    // Демо: переподготовка как единый курс из двух сессий.
    $demo = $pdo->prepare("SELECT c.id, c.hours FROM courses c JOIN programs p ON p.id = c.program_id
        WHERE c.code = '002989' AND p.kind = 'ПП'");
    $demo->execute();
    $pp = $demo->fetch();
    if ($pp) {
        $has->execute([$pp['id']]);
        if ((int)$has->fetchColumn() === 1) {
            $pdo->prepare('DELETE FROM course_sessions WHERE course_id = ?')->execute([$pp['id']]);
            $half = max(1, (int)round(((int)$pp['hours'] ?: 128) / 2));
            $ins->execute([new_id('ses_'), $pp['id'], 1, 'Установочная сессия', '2026-10-19', '2026-10-30', $half, 'планируется']);
            $ins->execute([new_id('ses_'), $pp['id'], 2, 'Итоговая сессия', '2026-11-09', '2026-11-20', ((int)$pp['hours'] ?: 128) - $half, 'планируется']);
            course_sync_dates_from_sessions($pdo, $pp['id']);
            $pdo->prepare("UPDATE programs SET title = REPLACE(title, ' (2 сессия)', '') WHERE title LIKE '%(2 сессия)%'")->execute();
            $pdo->prepare('UPDATE schedule_items SET course_session_id = NULL WHERE course_id = ?')->execute([$pp['id']]);
            course_assign_schedule_sessions($pdo, $pp['id']);
        }
    }
}

/** Сессии сразу для списка курсов план-графика: course_id => sessions. */
function sessions_for_courses(PDO $pdo, array $courseIds): array
{
    if (!$courseIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($courseIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM course_sessions WHERE course_id IN ($in) AND status <> 'отменена' ORDER BY number");
    $stmt->execute(array_values($courseIds));
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['course_id']][] = $row;
    }
    return $out;
}

/** Статус сессии по её датам. Отменённую сессию не трогаем. */
function course_session_status_from_dates(?string $start, ?string $end, ?string $today = null): string
{
    $today = $today ?: date('Y-m-d');
    if ($start && $today < $start) {
        return 'планируется';
    }
    if ($end && $today > $end) {
        return 'завершена';
    }
    if ($start && (!$end || $today <= $end)) {
        return 'идёт';
    }
    if (!$start && $end && $today > $end) {
        return 'завершена';
    }
    return 'планируется';
}

/**
 * Ход курса по датам сессий: before, running, break, after или unknown.
 * @param array<int, array> $sessions
 */
function course_phase_from_sessions(array $sessions, ?string $today = null): string
{
    $today = $today ?: date('Y-m-d');
    $dated = [];
    foreach ($sessions as $s) {
        if (($s['status'] ?? '') === 'отменена' || empty($s['start_date'])) {
            continue;
        }
        $dated[] = $s;
    }
    if (!$dated) {
        return 'unknown';
    }
    $running = false;
    $future = false;
    $past = false;
    foreach ($dated as $s) {
        $start = (string)$s['start_date'];
        $end = (string)(($s['end_date'] ?? '') ?: $start);
        if ($today >= $start && $today <= $end) {
            $running = true;
        } elseif ($today < $start) {
            $future = true;
        } else {
            $past = true;
        }
    }
    if ($running) {
        return 'running';
    }
    if ($past && $future) {
        return 'break';
    }
    if ($future) {
        return 'before';
    }
    return 'after';
}

function course_phase_label(string $phase): string
{
    return [
        'running' => 'идёт сессия',
        'break' => 'перерыв между сессиями',
        'before' => 'сессии ещё не начались',
        'after' => 'сессии завершены',
    ][$phase] ?? '';
}

/** Сессия, чьи сроки пересекаются с указанными. */
function course_session_overlap(PDO $pdo, string $courseId, string $excludeId, ?string $start, ?string $end): ?array
{
    if (!$start || !$end) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM course_sessions
        WHERE course_id = ? AND id <> ? AND status <> 'отменена'
          AND start_date IS NOT NULL AND end_date IS NOT NULL
          AND start_date <= ? AND end_date >= ?
        ORDER BY number LIMIT 1");
    $stmt->execute([$courseId, $excludeId, $end, $start]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function course_sessions_hours_sum(array $sessions): int
{
    $sum = 0;
    foreach ($sessions as $s) {
        if (($s['status'] ?? '') !== 'отменена') {
            $sum += (int)($s['hours'] ?? 0);
        }
    }
    return $sum;
}

/** Предупреждение, если часы сессий не совпали с УТП. Пустая строка — совпало или УТП нет. */
function course_sessions_hours_warning(PDO $pdo, array $course, array $sessions): string
{
    if (empty($course['utp_id'])) {
        return '';
    }
    $utp = utp_structure($pdo, (string)$course['utp_id']);
    $expected = (int)round((float)($utp['totals']['total'] ?? 0));
    if ($expected <= 0) {
        return '';
    }
    $sum = course_sessions_hours_sum($sessions);
    if ($sum === $expected) {
        return '';
    }
    return 'Сумма часов сессий — ' . $sum . ' ч., по УТП — ' . $expected . ' ч.';
}

function course_session_lessons_outside(PDO $pdo, string $sessionId, ?string $start, ?string $end): int
{
    if (!$start || !$end) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM schedule_items WHERE course_session_id = ? AND (session_date < ? OR session_date > ?)');
    $stmt->execute([$sessionId, $start, $end]);
    return (int)$stmt->fetchColumn();
}

function course_session_date_error(?array $session, string $date): string
{
    if (!$session || $date === '') {
        return '';
    }
    if (($session['status'] ?? '') === 'отменена') {
        return 'Сессия отменена, занятие к ней добавить нельзя';
    }
    $start = (string)($session['start_date'] ?? '');
    $end = (string)(($session['end_date'] ?? '') ?: $start);
    if ($start !== '' && ($date < $start || ($end !== '' && $date > $end))) {
        return 'Дата занятия вне сроков ' . course_session_label($session)
            . ' (' . format_date($start) . ' — ' . format_date($end ?: $start) . ')';
    }
    return '';
}

/** Подставляет сессии и фазу в список курсов. */
function courses_attach_sessions(PDO $pdo, array $courses): array
{
    $byCourse = sessions_for_courses($pdo, array_column($courses, 'id'));
    foreach ($courses as &$course) {
        $course['sessions'] = $byCourse[$course['id']] ?? [];
        $course['phase'] = course_phase_from_sessions($course['sessions']);
        $course['sessions_count'] = count($course['sessions']);
    }
    unset($course);
    return $courses;
}

/** Заявку можно подать, пока курс в комплектовании, приём открыт и последняя сессия ещё не закончилась. */
function course_accepts_applications(array $course, ?string $today = null): bool
{
    $today = $today ?: date('Y-m-d');
    if (($course['status'] ?? '') !== 'комплектование' || !empty($course['applications_closed'])) {
        return false;
    }
    $end = (string)($course['end_date'] ?? '');
    return $end === '' || $end >= $today;
}

/**
 * Статусы сессий и курса по датам.
 * Отменённый курс не трогаем. Курс становится текущим, когда началась первая сессия.
 * Когда последняя сессия закончилась, курс в планировании, комплектовании или текущий становится завершённым,
 * приём заявок закрывается. В перерыве между сессиями статус остаётся «текущий», а в списке видна фаза перерыва.
 */
function courses_sync_lifecycle(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo->query('SELECT 1 FROM course_sessions LIMIT 1');
    } catch (Throwable $e) {
        return;
    }
    $today = date('Y-m-d');
    $sessions = $pdo->query('SELECT id, start_date, end_date, status FROM course_sessions')->fetchAll();
    $updSession = $pdo->prepare('UPDATE course_sessions SET status = ? WHERE id = ? AND status <> ?');
    foreach ($sessions as $s) {
        if (($s['status'] ?? '') === 'отменена') {
            continue;
        }
        $status = course_session_status_from_dates($s['start_date'] ?: null, $s['end_date'] ?: null, $today);
        if ($status !== $s['status']) {
            $updSession->execute([$status, $s['id'], $status]);
        }
    }

    $courses = $pdo->query("SELECT c.id, c.status FROM courses c WHERE c.status <> 'отменен'")->fetchAll();
    $byCourse = sessions_for_courses($pdo, array_column($courses, 'id'));
    $updCourse = $pdo->prepare('UPDATE courses SET status = ? WHERE id = ? AND status <> ?');
    foreach ($courses as $course) {
        $phase = course_phase_from_sessions($byCourse[$course['id']] ?? [], $today);
        $status = (string)$course['status'];
        $next = $status;
        if (($phase === 'running' || $phase === 'break') && in_array($status, ['планирование', 'комплектование'], true)) {
            $next = 'текущий';
        } elseif ($phase === 'after' && in_array($status, ['планирование', 'комплектование', 'текущий'], true)) {
            $next = 'завершен';
        }
        if ($next !== $status) {
            $updCourse->execute([$next, $course['id'], $next]);
            if ($next === 'завершен') {
                $pdo->prepare('UPDATE courses SET applications_closed = 1 WHERE id = ?')->execute([$course['id']]);
            }
        }
    }
}

/** Ближайшая дата начала сессии сегодня или позже. */
function course_next_session_start(array $sessions, ?string $today = null): string
{
    $today = $today ?: date('Y-m-d');
    $next = '';
    foreach ($sessions as $s) {
        $start = (string)($s['start_date'] ?? '');
        if ($start === '' || $start < $today || ($s['status'] ?? '') === 'отменена') {
            continue;
        }
        if ($next === '' || $start < $next) {
            $next = $start;
        }
    }
    return $next;
}
