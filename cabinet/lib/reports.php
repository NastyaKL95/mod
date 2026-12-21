<?php
declare(strict_types=1);

require_once __DIR__ . '/docx_template.php';

/** Документы, которые формируются из шаблонов Word. */
function document_types(): array
{
    $docs = [];
    foreach (reports_list() as $id => $title) {
        $docs[$id] = ['title' => $title, 'kind' => 'report'];
    }
    $docs['certificate'] = ['title' => 'Удостоверение о повышении квалификации', 'kind' => 'print'];
    $docs['diploma'] = ['title' => 'Диплом о профессиональной переподготовке', 'kind' => 'print'];
    $docs['statement'] = ['title' => 'Заявление слушателя', 'kind' => 'listener'];
    $docs['contract'] = ['title' => 'Договор об обучении', 'kind' => 'listener'];
    return $docs;
}

/** Какие списки (строки таблиц) обычно используются в документе — для подсказки администратору. */
function document_lists(string $docId): array
{
    $map = [
        'vedomost_udst' => ['l'], 'vedomost_diplom' => ['l'],
        'ek_enroll' => ['l'], 'ek_expelled' => ['l'], 'ek_ending' => ['l'], 'ek_ending_pp' => ['l'],
        'rasp' => ['s'], 'ek_load' => ['t'], 'etp' => ['m', 'i'], 'ek_titul' => [],
        'certificate' => ['l'], 'diploma' => ['l'], 'statement' => ['l'], 'contract' => ['l'],
    ];
    return $map[$docId] ?? ['l', 's', 't', 'm', 'i'];
}

function placeholder_reference(): array
{
    return [
        'common' => [
            'course_code' => 'Код курса',
            'program' => 'Название программы (полное)',
            'program_short' => 'Название программы (сокращённое)',
            'program_kind' => 'Вид программы: повышение квалификации / профессиональная переподготовка',
            'program_kind_word' => '«повышения квалификации» или «переподготовки»',
            'course_kind' => '«повышения квалификации» или «профессиональной переподготовки»',
            'department' => 'Подразделение (кафедра)',
            'utp_title' => 'Название выбранного УТП',
            'start_date' => 'Дата начала, дд.мм.гггг',
            'end_date' => 'Дата окончания, дд.мм.гггг',
            'sessions_period' => 'Сессии переподготовки: «1 сессия: …; 2 сессия: …». Пусто, если сессия одна',
            'year' => 'Учебный год курса',
            'hours' => 'Объём программы, ч.',
            'hours_done' => 'Часов в расписании',
            'funding' => 'Вид финансирования',
            'funding_text' => 'Финансирование для приказа («за счет средств субсидии…»)',
            'format' => 'Форма проведения',
            'category' => 'Категория слушателей',
            'location' => 'Место проведения',
            'manager' => 'Руководитель (куратор) курсов — ФИО полностью',
            'manager_short' => 'Руководитель курсов — Фамилия И.О.',
            'manager_initials' => 'Руководитель курсов — И.О. Фамилия (для подписи)',
            'manager_acc' => 'Руководитель курсов в винительном падеже («назначить Москвину Светлану Валерьевну»)',
            'rector_position' => 'Подписант: «Ректор» или «И.о. ректора» — на дату документа (приказа, выдачи или сегодня)',
            'rector_initials' => 'Подписант — И.О. Фамилия («Н.В. Храмцова»)',
            'rector_short' => 'Подписант — Фамилия И.О.',
            'rector' => 'Подписант — ФИО полностью',
            'rector_position_dat' => 'Кому: «Ректору» или «И.о. ректора» (шапка заявления)',
            'rector_dat_initials' => 'Кому: И.О. Фамилия в дательном падеже («Н.В. Храмцовой»)',
            'rector_gen' => 'Подписант в родительном падеже («Храмцовой Натальи Викторовны»)',
            'rector_in_person' => '«в лице …»: «ректора Храмцовой Натальи Викторовны» или «исполняющего обязанности ректора …»',
            'rector_basis' => '«действующего на основании …»: «Устава» или «приказа от 01.07.2026 № 45-к»',
            'groups_count' => 'Количество учебных групп',
            'listeners_count' => 'Количество слушателей в документе',
            'enroll_order_number' => 'Номер приказа о зачислении',
            'enroll_order_date' => 'Дата приказа о зачислении, дд.мм.гггг',
            'enroll_order_date_text' => 'Дата приказа о зачислении: «19 октября 2026 г.»',
            'enroll_order_date_long' => 'Дата приказа о зачислении: «19» октября 2026 года',
            'end_order_number' => 'Номер приказа об окончании',
            'end_order_date' => 'Дата приказа об окончании, дд.мм.гггг',
            'end_order_date_text' => 'Дата приказа об окончании: «20 ноября 2026 г.»',
            'end_order_date_long' => 'Дата приказа об окончании: «20» ноября 2026 года',
            'expel_order_number' => 'Номер приказа об отчислении',
            'expel_order_date' => 'Дата приказа об отчислении, дд.мм.гггг',
            'expel_order_date_long' => 'Дата приказа об отчислении: «05» ноября 2026 года',
            'today' => 'Сегодняшняя дата, дд.мм.гггг',
            'city' => 'Город выдачи документа',
            'issue_date' => 'Дата выдачи удостоверения/диплома (дата приказа об окончании или сегодня)',
            'issue_year' => 'Год выдачи удостоверения/диплома',
            'utp_total' => 'УТП: всего часов',
            'utp_lecture' => 'УТП: лекции, итого',
            'utp_practice' => 'УТП: практика, итого',
            'utp_self' => 'УТП: самостоятельная работа, итого',
            'load_total' => 'Нагрузка: всего часов',
            'load_lp' => 'Нагрузка: лекционно-практические, итого',
            'load_att' => 'Нагрузка: итоговая аттестация, итого',
        ],
        'lists' => [
            'l' => ['Слушатели: строка таблицы повторяется для каждого слушателя, в удостоверении и дипломе — страница на слушателя', [
                'n' => '№ по порядку', 'fio' => 'ФИО', 'lastname' => 'Фамилия', 'firstname' => 'Имя', 'patronymic' => 'Отчество',
                'fio_short' => 'Фамилия И.О.', 'workplace' => 'Место работы', 'position' => 'Должность', 'district' => 'Город / район',
                'doc_number' => 'Номер удостоверения/диплома', 'reg_number' => 'Регистрационный номер',
                'certificate_number' => 'Номер удостоверения', 'diploma_number' => 'Номер диплома',
                'snils' => 'СНИЛС', 'birthdate' => 'Дата рождения', 'email' => 'Email', 'phone' => 'Телефон', 'group' => 'Группа',
                'status' => 'Статус заявки',
                'gender' => 'Пол', 'citizenship' => 'Гражданство', 'edu_level' => 'Уровень образования',
                'edu_institution' => 'Учебное заведение', 'diploma_lastname' => 'Фамилия в дипломе об образовании',
                'edu_diploma' => 'Серия и номер диплома об образовании', 'edu_diploma_date' => 'Дата выдачи диплома об образовании',
                'qualification' => 'Квалификация', 'experience_position' => 'Стаж в должности', 'pedagogical_experience' => 'Педагогический стаж',
                'subjects' => 'Преподаваемые предметы', 'degree_title' => 'Учёная степень / звание',
            ]],
            's' => ['Занятия расписания: строка повторяется для каждого занятия', [
                'n' => '№', 'date' => 'Дата (только в первой строке дня)', 'date_full' => 'Дата в каждой строке',
                'time' => 'Время «09:00 - 12:10»', 'start' => 'Начало', 'hours' => 'Часы', 'topic' => 'Тема',
                'type' => 'Вид занятия', 'teacher' => 'Преподаватель (Фамилия И.О.)', 'teacher_full' => 'Преподаватель (ФИО)',
                'subgroup' => 'Подгруппа', 'group' => 'Группа', 'session' => 'Сессия курса',
            ]],
            't' => ['Преподаватели (аудиторная нагрузка): строка на преподавателя', [
                'n' => '№', 'fio' => 'ФИО', 'degree' => 'Учёная степень', 'hours' => 'Часов всего',
                'lecture_practice' => 'Лекционно-практические', 'attestation' => 'Итоговая аттестация', 'manager_hours' => 'Руководство курсами',
            ]],
            'm' => ['Модули УТП: строка модуля, строки тем ${i.*} — сразу под ней', [
                'n' => '№ модуля', 'title' => 'Название', 'total' => 'Всего часов', 'lecture' => 'Лекции',
                'practice' => 'Практика', 'self' => 'Самостоятельная работа', 'control' => 'Форма контроля',
            ]],
            'i' => ['Темы модуля УТП', [
                'n' => '№ «1.1»', 'title' => 'Тема', 'total' => 'Всего часов', 'lecture' => 'Лекции',
                'practice' => 'Практика', 'self' => 'Самостоятельная работа',
            ]],
        ],
    ];
}

/** Все известные метки: «key» и «prefix.key». */
function known_placeholders(): array
{
    $ref = placeholder_reference();
    $keys = array_keys($ref['common']);
    foreach ($ref['lists'] as $prefix => [, $fields]) {
        foreach (array_keys($fields) as $field) {
            $keys[] = $prefix . '.' . $field;
        }
    }
    return $keys;
}

function documents_storage_dir(): string
{
    global $config;
    $dir = (string)($config['storage_dir'] ?? (__DIR__ . '/../storage'));
    return rtrim($dir, '/\\') . '/templates';
}

function default_template_path(string $docId): string
{
    return __DIR__ . '/../templates/docx/' . $docId . '.docx';
}

function uploaded_template_path(string $docId): string
{
    return documents_storage_dir() . '/' . $docId . '.docx';
}

function template_path(string $docId): string
{
    $uploaded = uploaded_template_path($docId);
    return is_file($uploaded) ? $uploaded : default_template_path($docId);
}

function background_path(string $docId): ?string
{
    foreach (['png', 'jpg'] as $ext) {
        $path = documents_storage_dir() . '/' . $docId . '_bg.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

function valid_variant_id(string $id): bool
{
    return (bool)preg_match('/^var_[a-z0-9]{6,40}$/', $id);
}

function variant_template_path(string $docId, string $variantId): string
{
    return documents_storage_dir() . '/' . $docId . '__' . $variantId . '.docx';
}

function variant_background_path(string $docId, string $variantId): ?string
{
    foreach (['png', 'jpg'] as $ext) {
        $path = documents_storage_dir() . '/' . $docId . '__' . $variantId . '_bg.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }
    return null;
}

/** Варианты шаблонов по документам: [docId => [variantId => row]]. */
function doc_variants(PDO $pdo): array
{
    $out = [];
    foreach ($pdo->query('SELECT v.*, u.full_name AS uploaded_by_name FROM doc_variants v LEFT JOIN users u ON u.id = v.uploaded_by ORDER BY v.doc_id, v.title') as $row) {
        $out[$row['doc_id']][$row['id']] = $row;
    }
    return $out;
}

/** Шаблон и фон для документа с учётом выбранного варианта: [templatePath, backgroundPath|null, variantTitle]. */
function resolve_template(PDO $pdo, string $docId, string $variantId = ''): array
{
    if ($variantId !== '' && valid_variant_id($variantId)) {
        $stmt = $pdo->prepare('SELECT title FROM doc_variants WHERE id = ? AND doc_id = ?');
        $stmt->execute([$variantId, $docId]);
        $title = $stmt->fetchColumn();
        $path = variant_template_path($docId, $variantId);
        if ($title !== false && is_file($path)) {
            return [$path, variant_background_path($docId, $variantId) ?? background_path($docId), (string)$title];
        }
    }
    return [template_path($docId), background_path($docId), ''];
}

function sample_background_path(string $docId): string
{
    return __DIR__ . '/../templates/backgrounds/' . $docId . '_sample.png';
}

function doc_template_records(PDO $pdo): array
{
    $rows = [];
    foreach ($pdo->query('SELECT t.*, u.full_name AS uploaded_by_name FROM doc_templates t LEFT JOIN users u ON u.id = t.uploaded_by') as $row) {
        $rows[$row['id']] = $row;
    }
    return $rows;
}

function date_parts(?string $date): ?array
{
    if (!$date) {
        return null;
    }
    $ts = strtotime($date);
    if (!$ts) {
        return null;
    }
    $months = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
    return [date('d', $ts), $months[(int)date('n', $ts)], date('Y', $ts)];
}

function date_text(?string $date): string
{
    $p = date_parts($date);
    return $p ? ((int)$p[0]) . ' ' . $p[1] . ' ' . $p[2] . ' г.' : '«___» ____________ 20__ г.';
}

function date_long(?string $date): string
{
    $p = date_parts($date);
    return $p ? '«' . $p[0] . '» ' . $p[1] . ' ' . $p[2] . ' года' : '«___» ____________ 20__ года';
}

function split_fio(string $fio): array
{
    $parts = preg_split('/\s+/u', trim($fio)) ?: [];
    return [$parts[0] ?? '', $parts[1] ?? '', implode(' ', array_slice($parts, 2))];
}

function fio_short(?string $fio): string
{
    if (!$fio) {
        return '';
    }
    [$last, $first, $middle] = split_fio($fio);
    $initials = ($first !== '' ? mb_substr($first, 0, 1) . '.' : '') . ($middle !== '' ? mb_substr($middle, 0, 1) . '.' : '');
    return trim($last . ' ' . $initials);
}

/** «Петрова Анна Геннадьевна» → «А.Г. Петрова», как в подписи. */
function fio_initials_first(?string $fio): string
{
    if (!$fio) {
        return '';
    }
    [$last, $first, $middle] = split_fio($fio);
    $initials = ($first !== '' ? mb_substr($first, 0, 1) . '.' : '') . ($middle !== '' ? mb_substr($middle, 0, 1) . '.' : '');
    return trim($initials . ' ' . $last);
}

/** ФИО в винительном падеже (кого?) — упрощённые правила для русских имён. */
function fio_accusative(?string $fio): string
{
    if (!$fio) {
        return '';
    }
    [$last, $first, $middle] = split_fio($fio);
    $female = (bool)preg_match('/(вна|чна|кызы)$/u', $middle) || ($middle === '' && preg_match('/[ая]$/u', $first));
    $ends = static function (string $w, string $suffix): bool {
        return mb_substr($w, -mb_strlen($suffix)) === $suffix;
    };
    $cut = static function (string $w, int $n): string {
        return mb_substr($w, 0, mb_strlen($w) - $n);
    };
    $vowelEnd = static function (string $w): bool {
        return (bool)preg_match('/[аеёиоуыэюяь]$/u', $w);
    };

    if ($female) {
        if ($ends($last, 'ая')) {
            $last = $cut($last, 2) . 'ую';
        } elseif ($ends($last, 'а')) {
            $last = $cut($last, 1) . 'у';
        } elseif ($ends($last, 'я')) {
            $last = $cut($last, 1) . 'ю';
        }
        if ($ends($first, 'а')) {
            $first = $cut($first, 1) . 'у';
        } elseif ($ends($first, 'я')) {
            $first = $cut($first, 1) . 'ю';
        }
        if ($ends($middle, 'на')) {
            $middle = $cut($middle, 1) . 'у';
        }
    } else {
        if ($ends($last, 'ий') || $ends($last, 'ой')) {
            $last = $cut($last, 2) . 'ого';
        } elseif ($ends($last, 'а')) {
            $last = $cut($last, 1) . 'у';
        } elseif ($ends($last, 'ь')) {
            $last = $cut($last, 1) . 'я';
        } elseif ($last !== '' && !$vowelEnd($last)) {
            $last .= 'а';
        }
        if ($ends($first, 'й') || $ends($first, 'ь')) {
            $first = $cut($first, 1) . 'я';
        } elseif ($ends($first, 'а')) {
            $first = $cut($first, 1) . 'у';
        } elseif ($ends($first, 'я')) {
            $first = $cut($first, 1) . 'ю';
        } elseif ($first !== '' && !$vowelEnd($first)) {
            $first .= 'а';
        }
        if ($middle !== '' && $ends($middle, 'ич')) {
            $middle .= 'а';
        }
    }
    return trim($last . ' ' . $first . ' ' . $middle);
}

/** «09:00 - 12:10»: академический час 45 минут, перерыв 10 минут между парами. */
function session_time_range(?string $start, $hours): string
{
    if (!$start) {
        return '';
    }
    $ts = strtotime('2000-01-01 ' . $start);
    if (!$ts) {
        return (string)$start;
    }
    $h = (float)$hours;
    if ($h <= 0) {
        return date('H:i', $ts);
    }
    $pairs = (int)ceil($h / 2);
    $minutes = (int)round($h * 45 + max(0, $pairs - 1) * 10);
    return date('H:i', $ts) . ' - ' . date('H:i', $ts + $minutes * 60);
}

function course_program(PDO $pdo, string $programId): array
{
    $stmt = $pdo->prepare('SELECT * FROM programs WHERE id = ?');
    $stmt->execute([$programId]);
    return $stmt->fetch() ?: [];
}

function course_template_vars(PDO $pdo, array $course): array
{
    global $config;
    $program = course_program($pdo, (string)$course['program_id']);
    $isPp = ($program['kind'] ?? 'ПК') === 'ПП';
    $funding = (string)($course['funding_type'] ?? '');
    $fundingText = $funding;
    if (mb_stripos($funding, 'гос') !== false) {
        $fundingText = 'за счет средств субсидии на выполнение государственного задания';
    } elseif (mb_stripos($funding, 'плат') !== false || mb_stripos($funding, 'внебюдж') !== false) {
        $fundingText = 'на платной основе';
    }
    $hoursDone = 0.0;
    foreach (list_schedule($pdo, (string)$course['id']) as $s) {
        $hoursDone += (float)$s['hours'];
    }
    $num = static function ($v): string {
        $v = trim(preg_replace('/^№\s*/u', '', (string)$v));
        return $v === '' ? '______' : $v;
    };
    $date = static function ($v): string {
        return $v ? format_date($v) : '__.__.____';
    };

    return [
        'course_code' => (string)$course['code'],
        'program' => (string)($program['title'] ?? $course['program_title'] ?? ''),
        'program_short' => (string)(($program['short_title'] ?? '') ?: ($program['title'] ?? '')),
        'program_kind' => $isPp ? 'профессиональная переподготовка' : 'повышение квалификации',
        'program_kind_word' => $isPp ? 'переподготовки' : 'повышения квалификации',
        'course_kind' => $isPp ? 'профессиональной переподготовки' : 'повышения квалификации',
        'department' => (string)($program['department'] ?? ''),
        'utp_title' => (string)(($course['utp_name'] ?? '') ?: ($course['utp_title'] ?? '')),
        'start_date' => format_date($course['start_date'] ?? null),
        'end_date' => format_date($course['end_date'] ?? null),
        'sessions_period' => (static function () use ($pdo, $course): string {
            $sessions = list_course_sessions($pdo, (string)$course['id']);
            $active = array_values(array_filter($sessions, static function ($s) { return ($s['status'] ?? '') !== 'отменена'; }));
            return count($active) > 1 ? course_sessions_period_text($active) : '';
        })(),
        'year' => (string)(($course['academic_year'] ?? '') ?: date('Y')),
        'hours' => (string)(int)($course['hours'] ?? 0),
        'hours_done' => hours_fmt($hoursDone),
        'funding' => $funding,
        'funding_text' => $fundingText,
        'format' => (string)($course['format'] ?? ''),
        'category' => (string)($course['listener_category'] ?? ''),
        'location' => (string)($course['location'] ?? ''),
        'manager' => (string)($course['manager_name'] ?? ''),
        'manager_short' => fio_short($course['manager_name'] ?? ''),
        'manager_initials' => fio_initials_first($course['manager_name'] ?? ''),
        'manager_acc' => fio_accusative($course['manager_name'] ?? ''),
        'groups_count' => (string)count(list_groups($pdo, (string)$course['id'])),
        'enroll_order_number' => $num($course['enroll_order_number'] ?? null),
        'enroll_order_date' => $date($course['enroll_order_date'] ?? null),
        'enroll_order_date_text' => date_text($course['enroll_order_date'] ?? null),
        'enroll_order_date_long' => date_long($course['enroll_order_date'] ?? null),
        'end_order_number' => $num($course['end_order_number'] ?? null),
        'end_order_date' => $date($course['end_order_date'] ?? null),
        'end_order_date_text' => date_text($course['end_order_date'] ?? null),
        'end_order_date_long' => date_long($course['end_order_date'] ?? null),
        'expel_order_number' => $num($course['expel_order_number'] ?? null),
        'expel_order_date' => $date($course['expel_order_date'] ?? null),
        'expel_order_date_long' => date_long($course['expel_order_date'] ?? null),
        'today' => date('d.m.Y'),
        'city' => (string)($config['org']['city'] ?? 'Чита'),
        'issue_date' => format_date(($course['end_order_date'] ?? null) ?: date('Y-m-d')),
        'issue_year' => date('Y', strtotime(($course['end_order_date'] ?? null) ?: date('Y-m-d')) ?: time()),
        'utp_total' => '', 'utp_lecture' => '', 'utp_practice' => '', 'utp_self' => '',
    ];
}

function listener_template_row(array $app, int $n, bool $isPp): array
{
    $st = json_decode((string)($app['statement_data'] ?? ''), true) ?: [];
    [$last, $first, $middle] = split_fio((string)($app['full_name'] ?? ''));
    $certificate = (string)($app['certificate_number'] ?? '');
    $diploma = (string)($app['diploma_number'] ?? '');
    return [
        'n' => (string)$n,
        'fio' => (string)($app['full_name'] ?? ''),
        'lastname' => $last,
        'firstname' => $first,
        'patronymic' => $middle,
        'fio_short' => fio_short($app['full_name'] ?? ''),
        'workplace' => (string)($st['workplace'] ?? ''),
        'position' => (string)($st['position'] ?? ''),
        'district' => (string)($st['district'] ?? ''),
        'doc_number' => $isPp ? ($diploma ?: $certificate) : ($certificate ?: $diploma),
        'reg_number' => (string)($app['registration_number'] ?? ''),
        'certificate_number' => $certificate,
        'diploma_number' => $diploma,
        'snils' => (string)($st['snils'] ?? ''),
        'birthdate' => format_date($st['birthdate'] ?? null),
        'email' => (string)($app['email'] ?? ''),
        'phone' => (string)($st['phone'] ?? ''),
        'group' => (string)($app['group_name'] ?? ''),
        'status' => app_status_label((string)($app['status'] ?? '')),
        'gender' => ($st['gender'] ?? '') === 'male' ? 'мужской' : (($st['gender'] ?? '') === 'female' ? 'женский' : ''),
        'citizenship' => (string)($st['citizenship'] ?? ''),
        'edu_level' => (string)($st['edu_level'] ?? ''),
        'edu_institution' => (string)($st['edu_institution'] ?? ''),
        'diploma_lastname' => (string)($st['diploma_lastname'] ?? ''),
        'edu_diploma' => trim((string)($st['diploma_series'] ?? '') . ' ' . (string)($st['diploma_number'] ?? '')),
        'edu_diploma_date' => format_date($st['diploma_date'] ?? null),
        'qualification' => (string)($st['qualification'] ?? ''),
        'experience_position' => (string)($st['experience_position'] ?? ''),
        'pedagogical_experience' => (string)($st['pedagogical_experience'] ?? ''),
        'subjects' => (string)($st['subjects'] ?? ''),
        'degree_title' => (string)($st['degree_title'] ?? ''),
    ];
}

function report_listener_statuses(string $docId): array
{
    switch ($docId) {
        case 'ek_enroll':
            return ['accepted', 'enrolled', 'completed', 'expelled'];
        case 'ek_expelled':
            return ['expelled'];
        case 'ek_ending':
        case 'ek_ending_pp':
        case 'vedomost_udst':
        case 'vedomost_diplom':
        case 'certificate':
        case 'diploma':
            return ['enrolled', 'completed'];
        default:
            return ['accepted', 'enrolled', 'completed'];
    }
}

/** Значения меток и списки для документа по курсу. */
function report_template_data(PDO $pdo, string $docId, array $course): array
{
    $vars = course_template_vars($pdo, $course);
    $isPp = $vars['course_kind'] === 'профессиональной переподготовки' || $docId === 'vedomost_diplom';
    $statuses = report_listener_statuses($docId);
    $listeners = [];
    foreach (list_applications($pdo, (string)$course['id']) as $app) {
        if (in_array($app['status'], $statuses, true)) {
            $listeners[] = listener_template_row($app, count($listeners) + 1, $isPp);
        }
    }
    $vars['listeners_count'] = (string)count($listeners);

    $sessions = [];
    $prevDate = null;
    $load = [];
    foreach (list_schedule($pdo, (string)$course['id']) as $i => $s) {
        $date = format_date($s['session_date']);
        $sessions[] = [
            'n' => (string)($i + 1),
            'date' => $date !== $prevDate ? $date : '',
            'date_full' => $date,
            'time' => session_time_range($s['start_time'] ?? null, $s['hours']),
            'start' => (string)($s['start_time'] ?? ''),
            'hours' => hours_fmt($s['hours']),
            'topic' => (string)$s['topic'],
            'type' => (string)$s['session_type'],
            'teacher' => fio_short($s['teacher_name'] ?? ''),
            'teacher_full' => (string)($s['teacher_name'] ?? ''),
            'subgroup' => ($s['subgroup'] ?? '') === 'нет' ? '' : (string)($s['subgroup'] ?? ''),
            'group' => (string)($s['group_name'] ?? ''),
            'session' => !empty($s['session_number']) ? course_session_label(['number' => $s['session_number'], 'title' => $s['session_title'] ?? '']) : '',
        ];
        $prevDate = $date;
        $teacher = (string)($s['teacher_name'] ?? '');
        if ($teacher === '') {
            continue;
        }
        if (!isset($load[$teacher])) {
            $load[$teacher] = ['lp' => 0.0, 'att' => 0.0];
        }
        if (mb_stripos((string)$s['session_type'], 'аттестац') !== false) {
            $load[$teacher]['att'] += (float)$s['hours'];
        } else {
            $load[$teacher]['lp'] += (float)$s['hours'];
        }
    }
    $teachers = [];
    $tot = ['all' => 0.0, 'lp' => 0.0, 'att' => 0.0];
    foreach ($load as $name => $h) {
        $teachers[] = [
            'n' => (string)(count($teachers) + 1),
            'fio' => $name,
            'degree' => '',
            'hours' => hours_fmt($h['lp'] + $h['att']),
            'lecture_practice' => hours_fmt($h['lp']),
            'attestation' => hours_fmt($h['att']),
            'manager_hours' => '',
        ];
        $tot['all'] += $h['lp'] + $h['att'];
        $tot['lp'] += $h['lp'];
        $tot['att'] += $h['att'];
    }
    $vars['load_total'] = hours_fmt($tot['all']);
    $vars['load_lp'] = hours_fmt($tot['lp']);
    $vars['load_att'] = hours_fmt($tot['att']);

    $modules = [];
    $utp = !empty($course['utp_id']) ? utp_structure($pdo, (string)$course['utp_id']) : null;
    if ($utp) {
        foreach ($utp['modules'] as $mi => $m) {
            $items = [];
            foreach ($m['items'] as $ii => $it) {
                $items[] = [
                    'n' => ($mi + 1) . '.' . ($ii + 1),
                    'title' => (string)$it['topic_title'],
                    'total' => hours_fmt((float)$it['lecture'] + (float)$it['practice'] + (float)$it['self_work']),
                    'lecture' => hours_fmt($it['lecture']),
                    'practice' => hours_fmt($it['practice']),
                    'self' => hours_fmt($it['self_work']),
                ];
            }
            $modules[] = [
                'n' => (string)($mi + 1),
                'title' => (string)$m['title'],
                'total' => hours_fmt($m['totals']['total']),
                'lecture' => hours_fmt($m['totals']['lecture']),
                'practice' => hours_fmt($m['totals']['practice']),
                'self' => hours_fmt($m['totals']['self_work']),
                'control' => (string)($m['control_form'] ?? ''),
                '_children' => ['i' => $items],
            ];
        }
        $vars['utp_total'] = hours_fmt($utp['totals']['total']);
        $vars['utp_lecture'] = hours_fmt($utp['totals']['lecture']);
        $vars['utp_practice'] = hours_fmt($utp['totals']['practice']);
        $vars['utp_self'] = hours_fmt($utp['totals']['self_work']);
    }

    return [$vars, ['l' => $listeners, 's' => $sessions, 't' => $teachers, 'm' => $modules]];
}

function build_report_docx(PDO $pdo, string $reportId, array $course, string $variantId = ''): string
{
    [$vars, $lists] = report_template_data($pdo, $reportId, $course);
    $vars = array_merge($vars, signer_template_vars($pdo, $reportId, $course));
    [$path] = resolve_template($pdo, $reportId, $variantId);
    return docx_render_template($path, $vars, $lists);
}

/** Удостоверения/дипломы: по странице на каждого слушателя. */
function build_print_docx(PDO $pdo, string $docId, array $course, array $apps, bool $withBackground, string $variantId = ''): string
{
    $vars = array_merge(course_template_vars($pdo, $course), signer_template_vars($pdo, $docId, $course));
    $isPp = $docId === 'diploma';
    $pages = [];
    foreach (array_values($apps) as $i => $app) {
        $page = [];
        foreach (listener_template_row($app, $i + 1, $isPp) as $key => $value) {
            $page['l.' . $key] = $value;
        }
        $pages[] = $page;
    }
    $vars['listeners_count'] = (string)count($pages);
    $options = ['pages' => $pages ?: [[]]];
    [$path, $bg] = resolve_template($pdo, $docId, $variantId);
    if ($withBackground && $bg) {
        $options['background'] = $bg;
    }
    return docx_render_template($path, $vars, [], $options);
}

/** Заявление или договор конкретного слушателя для печати и подписи. */
function build_listener_docx(PDO $pdo, string $docId, array $app): string
{
    $course = get_course($pdo, (string)$app['course_id']);
    if (!$course) {
        throw new RuntimeException('Курс не найден');
    }
    $vars = array_merge(course_template_vars($pdo, $course), signer_template_vars($pdo, $docId, $course));
    $isPp = print_doc_for_course($pdo, $course) === 'diploma';
    $page = [];
    foreach (listener_template_row($app, 1, $isPp) as $key => $value) {
        $page['l.' . $key] = $value;
    }
    return docx_render_template(template_path($docId), $vars, [], ['pages' => [$page]]);
}

function print_doc_for_course(PDO $pdo, array $course): string
{
    $program = course_program($pdo, (string)$course['program_id']);
    return ($program['kind'] ?? 'ПК') === 'ПП' ? 'diploma' : 'certificate';
}

function send_docx(string $binary, string $filename): void
{
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header("Content-Disposition: attachment; filename=\"document.docx\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Content-Length: ' . strlen($binary));
    echo $binary;
    exit;
}
