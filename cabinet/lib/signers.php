<?php
declare(strict_types=1);

/**
 * Подписант документов: ректор или исполняющий обязанности ректора на дату документа
 * (отпуск, командировка, отгул и т. п.).
 */

function rector_settings(PDO $pdo): array
{
    $defaults = [
        'rector_name' => 'Храмцова Наталья Викторовна',
        'rector_basis' => 'Устава',
    ];
    $stmt = $pdo->query("SELECT k, v FROM app_meta WHERE k IN ('rector_name', 'rector_basis')");
    foreach ($stmt->fetchAll() as $row) {
        if (trim((string)$row['v']) !== '') {
            $defaults[$row['k']] = (string)$row['v'];
        }
    }
    return $defaults;
}

function rector_settings_save(PDO $pdo, string $name, string $basis): void
{
    $stmt = $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)');
    $stmt->execute(['rector_name', $name]);
    $stmt->execute(['rector_basis', $basis]);
}

function list_rector_deputies(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM rector_deputies ORDER BY date_from DESC, date_to DESC')->fetchAll();
}

/** Кто исполняет обязанности ректора на дату; null — подписывает сам ректор. */
function rector_deputy_on(PDO $pdo, string $date): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM rector_deputies WHERE ? BETWEEN date_from AND date_to ORDER BY date_from DESC, created_at DESC LIMIT 1');
    $stmt->execute([$date]);
    return $stmt->fetch() ?: null;
}

/** Пересекающиеся периоды замещения (кроме записи $exceptId). */
function rector_deputy_overlaps(PDO $pdo, string $from, string $to, string $exceptId = ''): array
{
    $stmt = $pdo->prepare('SELECT * FROM rector_deputies WHERE date_from <= ? AND date_to >= ? AND id <> ? ORDER BY date_from');
    $stmt->execute([$to, $from, $exceptId]);
    return $stmt->fetchAll();
}

function rector_deputy_state(array $d, ?string $today = null): string
{
    $today = $today ?? date('Y-m-d');
    if ($today < $d['date_from']) {
        return 'planned';
    }
    return $today > $d['date_to'] ? 'past' : 'now';
}

function order_ref(?string $number, ?string $date): string
{
    $number = trim(preg_replace('/^№\s*/u', '', (string)$number));
    $parts = [];
    if ($date) {
        $parts[] = 'от ' . format_date($date);
    }
    if ($number !== '') {
        $parts[] = '№ ' . $number;
    }
    return implode(' ', $parts);
}

/** Склонение ФИО в родительный (gen) или дательный (dat) падеж. */
function fio_case(?string $fio, string $case): string
{
    if (!$fio) {
        return '';
    }
    [$last, $first, $middle] = split_fio($fio);
    $female = (bool)preg_match('/(вна|чна|кызы)$/u', $middle) || ($middle === '' && preg_match('/[ая]$/u', $first));
    $gen = $case === 'gen';
    $ends = static function (string $w, string $s): bool {
        return $w !== '' && mb_substr($w, -mb_strlen($s)) === $s;
    };
    $cut = static function (string $w, int $n): string {
        return mb_substr($w, 0, mb_strlen($w) - $n);
    };
    $aNoun = static function (string $w) use ($gen, $cut): string {
        $prev = mb_substr($w, -2, 1);
        return $cut($w, 1) . ($gen ? (preg_match('/[гкхжшщч]/u', $prev) ? 'и' : 'ы') : 'е');
    };
    $yaNoun = static function (string $w) use ($gen, $cut, $ends): string {
        if ($ends($w, 'ия')) {
            return $cut($w, 1) . 'и';
        }
        return $cut($w, 1) . ($gen ? 'и' : 'е');
    };

    if ($female) {
        if ($ends($last, 'ая')) {
            $last = $cut($last, 2) . 'ой';
        } elseif (preg_match('/(ова|ева|ёва|ина|ына)$/u', $last)) {
            $last = $cut($last, 1) . 'ой';
        } elseif ($ends($last, 'а')) {
            $last = $aNoun($last);
        } elseif ($ends($last, 'я')) {
            $last = $yaNoun($last);
        }
        if ($ends($first, 'а')) {
            $first = $aNoun($first);
        } elseif ($ends($first, 'я')) {
            $first = $yaNoun($first);
        }
        if ($ends($middle, 'на')) {
            $middle = $cut($middle, 1) . ($gen ? 'ы' : 'е');
        }
    } else {
        if ($ends($last, 'ий') || $ends($last, 'ой') || $ends($last, 'ый')) {
            $last = $cut($last, 2) . ($gen ? 'ого' : 'ому');
        } elseif ($ends($last, 'а')) {
            $last = $aNoun($last);
        } elseif ($ends($last, 'ь') || $ends($last, 'й')) {
            $last = $cut($last, 1) . ($gen ? 'я' : 'ю');
        } elseif ($last !== '' && !preg_match('/[аеёиоуыэюя]$/u', $last)) {
            $last .= $gen ? 'а' : 'у';
        }
        $stems = ['Лев' => 'Льв', 'Пётр' => 'Петр', 'Петр' => 'Петр', 'Павел' => 'Павл'];
        if (isset($stems[$first])) {
            $first = $stems[$first] . ($gen ? 'а' : 'у');
        } elseif ($ends($first, 'й') || $ends($first, 'ь')) {
            $first = $cut($first, 1) . ($gen ? 'я' : 'ю');
        } elseif ($ends($first, 'а')) {
            $first = $aNoun($first);
        } elseif ($ends($first, 'я')) {
            $first = $yaNoun($first);
        } elseif ($first !== '' && !preg_match('/[аеёиоуыэюя]$/u', $first)) {
            $first .= $gen ? 'а' : 'у';
        }
        if ($ends($middle, 'ич')) {
            $middle .= $gen ? 'а' : 'у';
        }
    }
    return trim($last . ' ' . $first . ' ' . $middle);
}

/** «Храмцовой Н.В.» → «Н.В. Храмцовой». */
function fio_case_initials_first(string $fio, string $case): string
{
    [$last] = split_fio(fio_case($fio, $case));
    [, $first, $middle] = split_fio($fio);
    $ini = ($first !== '' ? mb_substr($first, 0, 1) . '.' : '') . ($middle !== '' ? mb_substr($middle, 0, 1) . '.' : '');
    return trim($ini . ' ' . $last);
}

/** Подписант на дату и подстановки для шаблонов ${rector...}. */
function document_signer(PDO $pdo, ?string $date): array
{
    $date = $date && strtotime($date) ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
    $settings = rector_settings($pdo);
    $deputy = rector_deputy_on($pdo, $date);
    $name = $deputy ? (string)$deputy['full_name'] : $settings['rector_name'];
    $acting = $deputy !== null;
    return [
        'date' => $date,
        'acting' => $acting,
        'deputy' => $deputy,
        'vars' => [
            'rector_position' => $acting ? 'И.о. ректора' : 'Ректор',
            'rector_position_dat' => $acting ? 'И.о. ректора' : 'Ректору',
            'rector' => $name,
            'rector_short' => fio_short($name),
            'rector_initials' => fio_initials_first($name),
            'rector_dat_initials' => fio_case_initials_first($name, 'dat'),
            'rector_gen' => fio_case($name, 'gen'),
            'rector_in_person' => ($acting ? 'исполняющего обязанности ректора ' : 'ректора ') . fio_case($name, 'gen'),
            'rector_basis' => $acting
                ? 'приказа ' . (order_ref($deputy['order_number'] ?? null, $deputy['order_date'] ?? null) ?: 'о возложении обязанностей')
                : $settings['rector_basis'],
        ],
    ];
}

/** Дата, на которую подписывается документ: дата приказа, дата выдачи или сегодня. */
function signer_date_for_doc(string $docId, array $course): string
{
    $map = [
        'ek_enroll' => 'enroll_order_date',
        'ek_ending' => 'end_order_date',
        'ek_ending_pp' => 'end_order_date',
        'ek_expelled' => 'expel_order_date',
        'certificate' => 'end_order_date',
        'diploma' => 'end_order_date',
        'vedomost_udst' => 'end_order_date',
        'vedomost_diplom' => 'end_order_date',
    ];
    $field = $map[$docId] ?? '';
    return ($field !== '' ? (string)($course[$field] ?? '') : '') ?: date('Y-m-d');
}

/** Документы, где во встроенном шаблоне есть подпись или обращение к ректору. */
function signed_docs(): array
{
    return ['certificate', 'diploma', 'ek_enroll', 'ek_ending', 'ek_ending_pp', 'ek_expelled', 'ek_load', 'contract', 'statement'];
}

function signer_template_vars(PDO $pdo, string $docId, array $course): array
{
    return document_signer($pdo, signer_date_for_doc($docId, $course))['vars'];
}
