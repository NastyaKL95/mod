<?php
declare(strict_types=1);

const PASSWORD_MIN_LEN = 8;

function fail_input(string $message, string $back): void
{
    flash_set('danger', $message);
    redirect($back);
}

function digits_only(string $v): string
{
    return (string)preg_replace('/\D+/', '', $v);
}

function clean_text(string $v, int $max = 255): string
{
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v));
    $v = preg_replace('/\s+/u', ' ', $v);
    return mb_substr($v, 0, $max);
}

/** Email или пустая строка; иначе null. */
function normalize_email(string $v): ?string
{
    $v = mb_strtolower(trim($v));
    if ($v === '') {
        return '';
    }
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : null;
}

/**
 * Телефон РФ: 10 цифр номера → +7 (XXX) XXX-XX-XX.
 * Пустая строка допускается. Неполный или иностранный номер — null.
 */
function normalize_phone(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    $d = digits_only($v);
    if (strlen($d) === 11 && ($d[0] === '7' || $d[0] === '8')) {
        $d = substr($d, 1);
    }
    if (strlen($d) !== 10) {
        return null;
    }
    return '+7 (' . substr($d, 0, 3) . ') ' . substr($d, 3, 3) . '-' . substr($d, 6, 2) . '-' . substr($d, 8, 2);
}

/**
 * СНИЛС: 11 цифр с контрольным числом → 111-222-333 44.
 * Пустая строка допускается (для необязательных полей). Иначе null.
 */
function normalize_snils(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    $d = digits_only($v);
    if (strlen($d) !== 11) {
        return null;
    }
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (int)$d[$i] * (9 - $i);
    }
    if ($sum < 100) {
        $check = $sum;
    } elseif ($sum === 100 || $sum === 101) {
        $check = 0;
    } else {
        $check = $sum % 101;
        if ($check === 100) {
            $check = 0;
        }
    }
    if ((int)substr($d, 9, 2) !== $check) {
        return null;
    }
    return substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6, 3) . ' ' . substr($d, 9, 2);
}

/** ФИО: минимум фамилия и имя, кириллица, дефис и пробел. */
function normalize_fio(string $v): ?string
{
    $v = clean_text($v, 120);
    if ($v === '') {
        return '';
    }
    if (!preg_match('/^[\p{Cyrillic}][\p{Cyrillic}\-\']*(?:\s+[\p{Cyrillic}][\p{Cyrillic}\-\']*){1,4}$/u', $v)) {
        return null;
    }
    return $v;
}

/** Дата YYYY-MM-DD или пусто; иначе null. */
function normalize_date(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        return null;
    }
    $p = explode('-', $v);
    if (!checkdate((int)$p[1], (int)$p[2], (int)$p[0])) {
        return null;
    }
    return $v;
}

function normalize_time(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $v)) {
        return null;
    }
    [$h, $m] = array_map('intval', explode(':', $v));
    return ($h >= 0 && $h <= 23 && $m >= 0 && $m <= 59) ? sprintf('%02d:%02d', $h, $m) : null;
}

function normalize_password(string $v): ?string
{
    return mb_strlen($v) >= PASSWORD_MIN_LEN ? $v : null;
}

function normalize_course_code(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (!preg_match('/^[0-9A-Za-zА-Яа-яЁё\-]{2,32}$/u', $v)) {
        return null;
    }
    return $v;
}

function normalize_year(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (preg_match('/^\d{4}$/', $v)) {
        $y = (int)$v;
        return ($y >= 2000 && $y <= 2100) ? $v : null;
    }
    if (preg_match('/^(\d{4})\s*[\/\-]\s*(\d{2}|\d{4})$/', $v, $m)) {
        return $m[1] . '/' . substr($m[2], -2);
    }
    return null;
}

/** Стаж: целое число лет 0–70 или «N лет/года/год». */
function normalize_experience(string $v): ?string
{
    $v = clean_text($v, 40);
    if ($v === '') {
        return '';
    }
    if (preg_match('/^(\d{1,2})\s*(лет|года|год)?$/ui', $v, $m)) {
        $n = (int)$m[1];
        return ($n >= 0 && $n <= 70) ? (string)$n : null;
    }
    return null;
}

function normalize_doc_number(string $v, int $max = 64): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (mb_strlen($v) > $max || !preg_match('/^[0-9A-Za-zА-Яа-яЁё№\-\/\. ]+$/u', $v)) {
        return null;
    }
    return $v;
}

/**
 * Собирает и проверяет заявление. При ошибке — flash и redirect на $back.
 * @return array<string,mixed>
 */
/**
 * @param list<string> $oldPositions прежние должности заявления (для сохранения значений, убранных из справочника)
 */
function statement_from_post(PDO $pdo, string $back, string $oldDistrict = '', array $oldPositions = []): array
{
    $fioPart = static function (string $v, string $label) use ($back): string {
        $v = clean_text($v, 80);
        if ($v === '' || !preg_match('/^[\p{Cyrillic}][\p{Cyrillic}\-\']*$/u', $v)) {
            fail_input('Проверьте поле «' . $label . '»', $back);
        }
        return $v;
    };
    $birth = normalize_date((string)post('birthdate'));
    if ($birth === null || $birth === '') {
        fail_input('Укажите дату рождения', $back);
    }
    $minBirth = date('Y-m-d', strtotime('-80 years'));
    $maxBirth = date('Y-m-d', strtotime('-16 years'));
    if ($birth < $minBirth || $birth > $maxBirth) {
        fail_input('Дата рождения выглядит неверно (ожидается возраст от 16 до 80 лет)', $back);
    }
    $snils = normalize_snils((string)post('snils'));
    if ($snils === null || $snils === '') {
        fail_input('Укажите СНИЛС в виде 111-222-333 44 (с верным контрольным числом)', $back);
    }
    $gender = (string)post('gender');
    if (!in_array($gender, ['female', 'male'], true)) {
        fail_input('Выберите пол', $back);
    }
    $citizenship = clean_text((string)post('citizenship'), 120);
    if ($citizenship === '') {
        fail_input('Укажите гражданство', $back);
    }
    $edu = (string)post('edu_level');
    if (!in_array($edu, frdo_edu_levels(), true) && frdo_edu_level($edu) === '') {
        fail_input('Выберите уровень образования из списка', $back);
    }
    $edu = frdo_edu_level($edu) ?: $edu;
    $diplomaDate = normalize_date((string)post('diploma_date'));
    if ($diplomaDate === null || $diplomaDate === '') {
        fail_input('Укажите дату выдачи диплома', $back);
    }
    if ($diplomaDate > date('Y-m-d') || $diplomaDate < $birth) {
        fail_input('Дата выдачи диплома должна быть не раньше даты рождения и не позже сегодня', $back);
    }
    $series = clean_text((string)post('diploma_series'), 20);
    $number = clean_text((string)post('diploma_number'), 30);
    if ($series === '' || !preg_match('/^[0-9A-Za-zА-Яа-яЁё\-]+$/u', $series)) {
        fail_input('Серия диплома: только буквы и цифры', $back);
    }
    if ($number === '' || !preg_match('/^[0-9A-Za-zА-Яа-яЁё\-]+$/u', $number)) {
        fail_input('Номер диплома: только буквы и цифры', $back);
    }
    $phone = normalize_phone((string)post('phone'));
    if ($phone === null || $phone === '') {
        fail_input('Укажите телефон в формате +7 (XXX) XXX-XX-XX', $back);
    }
    $expPos = normalize_experience((string)post('experience_position'));
    $expPed = normalize_experience((string)post('pedagogical_experience'));
    if ($expPos === null || $expPos === '' || $expPed === null || $expPed === '') {
        fail_input('Стаж укажите числом лет (от 0 до 70)', $back);
    }
    $district = dict_require($pdo, 'districts', (string)post('district'), $oldDistrict, $back);
    $rawPositions = $_POST['position'] ?? [];
    if (!is_array($rawPositions)) {
        $rawPositions = ($rawPositions !== null && $rawPositions !== '') ? [(string)$rawPositions] : [];
    }
    $cleanPositions = [];
    foreach ($rawPositions as $p) {
        $p = clean_text((string)$p, 120);
        if ($p !== '' && !in_array($p, $cleanPositions, true)) {
            $cleanPositions[] = $p;
        }
    }
    $positions = dict_require_many($pdo, 'positions', $cleanPositions, $oldPositions, $back);
    $fields = [
        'edu_institution' => ['Учебное заведение', 255],
        'diploma_lastname' => ['Фамилия в дипломе', 80],
        'qualification' => ['Квалификация', 255],
        'workplace' => ['Место работы', 255],
        'subjects' => ['Преподаваемые предметы', 255],
        'degree_title' => ['Ученая степень / звание', 120],
    ];
    $data = [
        'birthdate' => $birth,
        'snils' => $snils,
        'gender' => $gender,
        'citizenship' => $citizenship,
        'edu_level' => $edu,
        'diploma_series' => $series,
        'diploma_number' => $number,
        'diploma_date' => $diplomaDate,
        'district' => $district,
        'positions' => $positions,
        'position' => implode(', ', $positions),
        'experience_position' => $expPos,
        'pedagogical_experience' => $expPed,
        'phone' => $phone,
        'confirmaccuracy' => true,
    ];
    $confirm = $_POST['confirmaccuracy'] ?? null;
    if ($confirm === null || $confirm === '' || $confirm === '0' || $confirm === false) {
        fail_input('Подтвердите достоверность сведений', $back);
    }
    foreach ($fields as $key => [$label, $max]) {
        $val = clean_text((string)post($key), $max);
        if ($val === '') {
            fail_input('Заполните поле «' . $label . '»', $back);
        }
        if ($key === 'diploma_lastname') {
            $val = $fioPart($val, $label);
        }
        $data[$key] = $val;
    }
    $data['org_id'] = '';
    $orgId = clean_text((string)post('org_id'), 40);
    if ($orgId !== '') {
        $org = edu_org_get($pdo, $orgId);
        if ($org && $org['active'] && $org['name'] === $data['workplace'] && ($org['district'] === '' || $org['district'] === $district)) {
            $data['org_id'] = $org['id'];
        }
    }
    return $data;
}
