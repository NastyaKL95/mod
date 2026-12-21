<?php
declare(strict_types=1);

/**
 * Минимальная книга Excel без сторонних библиотек.
 * $sheets: [['title' => 'Лист', 'rows' => [[...], ...], 'widths' => [30, 12], 'header_rows' => 1], ...]
 * Строки-заголовки выделяются жирным, числа пишутся числами.
 */
function xlsx_build(array $sheets): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Не удалось создать файл Excel');
    }
    $esc = static function ($v): string {
        return htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $sheetEntries = '';
    $rels = '';
    $overrides = '';
    $usedNames = [];
    foreach (array_values($sheets) as $i => $sheet) {
        $n = $i + 1;
        $name = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', (string)($sheet['title'] ?? 'Лист' . $n)), 0, 31);
        while (isset($usedNames[$name])) {
            $name = mb_substr($name, 0, 28) . ' ' . $n;
        }
        $usedNames[$name] = true;
        $sheetEntries .= '<sheet name="' . $esc($name) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        $overrides .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';

        $headerRows = (int)($sheet['header_rows'] ?? 1);
        $boldRows = array_flip($sheet['bold_rows'] ?? []);
        $xmlRows = '';
        foreach (array_values($sheet['rows'] ?? []) as $r => $row) {
            $cells = '';
            foreach (array_values($row) as $c => $value) {
                $ref = xlsx_col($c) . ($r + 1);
                $style = ($r < $headerRows || isset($boldRows[$r])) ? ' s="1"' : '';
                if ($value === null || $value === '') {
                    $cells .= $style ? '<c r="' . $ref . '"' . $style . '/>' : '';
                } elseif ($value instanceof DateTimeInterface) {
                    $cells .= '<c r="' . $ref . '" s="2"><v>' . xlsx_date_serial($value) . '</v></c>';
                } elseif (is_int($value) || is_float($value)) {
                    $cells .= '<c r="' . $ref . '"' . $style . '><v>' . $value . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">' . $esc($value) . '</t></is></c>';
                }
            }
            $xmlRows .= '<row r="' . ($r + 1) . '">' . $cells . '</row>';
        }
        $cols = '';
        foreach (array_values($sheet['widths'] ?? []) as $c => $w) {
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . (float)$w . '" customWidth="1"/>';
        }
        $zip->addFromString('xl/worksheets/sheet' . $n . '.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . ($headerRows ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRows . '" topLeftCell="A' . ($headerRows + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' : '')
            . ($cols ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $xmlRows . '</sheetData></worksheet>');
    }
    $zip->addFromString('[Content_Types].xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . $overrides . '</Types>');
    $zip->addFromString('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $sheetEntries . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels
        . '<Relationship Id="rId' . (count($sheets) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/styles.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment wrapText="1" vertical="top"/></xf>'
        . '<xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>');
    $zip->close();
    $binary = (string)file_get_contents($tmp);
    @unlink($tmp);
    return $binary;
}

/** Дата как число дней от 30.12.1899 — так Excel хранит даты. */
function xlsx_date_serial(DateTimeInterface $d): int
{
    return (int)(new DateTimeImmutable('1899-12-30'))->diff(new DateTimeImmutable($d->format('Y-m-d')))->format('%r%a');
}

function xlsx_col(int $index): string
{
    $s = '';
    $index++;
    while ($index > 0) {
        $m = ($index - 1) % 26;
        $s = chr(65 + $m) . $s;
        $index = intdiv($index - 1, 26);
    }
    return $s;
}

function send_xlsx(string $binary, string $filename): void
{
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"report.xlsx\"; filename*=UTF-8''" . rawurlencode($filename));
    header('Content-Length: ' . strlen($binary));
    echo $binary;
    exit;
}

/** Excel по отфильтрованному списку курсов. */
function courses_xlsx(array $courses): string
{
    $rows = [['Код', 'Программа', 'УТП', 'Начало', 'Окончание', 'Учебный год', 'Часы', 'Форма', 'Место', 'Финансирование', 'Руководитель', 'Статус']];
    foreach ($courses as $c) {
        $rows[] = [
            $c['code'] ?? '',
            $c['program_title'] ?? '',
            $c['utp_title'] ?? ($c['utp_name'] ?? ''),
            $c['start_date'] ?? '',
            $c['end_date'] ?? '',
            $c['academic_year'] ?? '',
            (int)($c['hours'] ?? 0),
            $c['format'] ?? '',
            $c['location'] ?? '',
            $c['funding_type'] ?? '',
            $c['manager_name'] ?? '',
            $c['status'] ?? '',
        ];
    }
    return xlsx_build([['title' => 'Курсы', 'rows' => $rows, 'widths' => [12, 40, 28, 12, 12, 12, 8, 14, 20, 16, 22, 14], 'header_rows' => 1]]);
}

/**
 * Полная выгрузка курсов в формате таблицы dep_courses прежней системы zabedu.ru:
 * те же 37 колонок и их порядок, флаги — 0/1, даты — датами Excel.
 */
function courses_full_xlsx(PDO $pdo, array $courses): string
{
    $head = ['ОО', 'ФИО_менеджера', 'Название_программы', 'Объем', 'Название_курса', 'Дата_начала_курсов', 'Ориентировочные_сроки', 'Закомплектован',
        'Отправить_на_проверку', 'Выездные', 'Дистанционные', 'Внешние', 'Вид_финансирования', 'Категория_слушателей', 'Учебный_год', 'Количество_групп',
        'Слушателей_на_группу', 'Расписание', 'Статус', 'Номер_приказа', 'Приказ_от', 'Дата_окончания', 'Сведения_по_оплате', 'Комплектование_закрыто',
        'Заполненная_ведомость', 'Форма_проведения', 'УТП', 'Место_проведения', 'Планируемое_количество_слушателей', 'Номер_приказа_об_окончании',
        'Дата_приказа_об_окончании', 'Расписание_на_проверку', 'Статус_расписания', 'Причина_по_которой_расписание_не_согласованно',
        'Номер_приказа_об_отчислении', 'Дата_приказа_об_отчислении', 'Количество_принятых_заявок'];
    usort($courses, static function ($a, $b) {
        return [(string)($a['start_date'] ?? '9999'), (string)$a['code']] <=> [(string)($b['start_date'] ?? '9999'), (string)$b['code']];
    });
    $ids = array_column($courses, 'id');
    $agg = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $queries = [
            'accepted' => "SELECT course_id, COUNT(*) FROM applications WHERE status IN ('accepted','enrolled','completed','expelled') AND course_id IN ($in) GROUP BY course_id",
            'unverified' => "SELECT course_id, COUNT(*) FROM applications WHERE status <> 'rejected' AND statement_data IS NOT NULL AND statement_data <> '' AND statement_verified = 0 AND course_id IN ($in) GROUP BY course_id",
            'groups' => "SELECT course_id, COUNT(*) FROM course_groups WHERE course_id IN ($in) GROUP BY course_id",
            'lessons' => "SELECT course_id, COUNT(*) FROM schedule_items WHERE course_id IN ($in) GROUP BY course_id",
        ];
        foreach ($queries as $key => $sql) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);
            $agg[$key] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        }
    }
    $date = static function ($v) {
        if (!$v || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$v) || strpos((string)$v, '0000') === 0) {
            return null;
        }
        return new DateTimeImmutable(substr((string)$v, 0, 10));
    };
    $num = static function ($v) {
        $v = trim((string)$v);
        return preg_match('/^[1-9]\d{0,9}$/', $v) ? (int)$v : $v;
    };
    $rows = [$head];
    foreach ($courses as $c) {
        $id = $c['id'];
        $accepted = (int)($agg['accepted'][$id] ?? 0);
        $planned = (int)$c['listeners_planned'];
        $groups = max((int)$c['groups_planned'], (int)($agg['groups'][$id] ?? 0));
        $lessons = (int)($agg['lessons'][$id] ?? 0);
        $rows[] = [
            (string)($c['department'] ?? ''),
            (string)($c['manager_name'] ?? ''),
            trim((string)$c['utp_title']) !== '' ? (string)$c['utp_title'] : (string)($c['program_title'] ?? ''),
            (int)$c['hours'],
            $num($c['code']),
            $date($c['start_date']),
            (string)($c['estimated_period'] ?? ''),
            $planned > 0 && $accepted >= $planned ? 1 : 0,
            (int)($agg['unverified'][$id] ?? 0) > 0 ? 1 : 0,
            (int)$c['offsite'],
            (int)$c['distance'],
            (int)$c['external_flag'],
            (string)$c['funding_type'],
            (string)($c['listener_category'] ?? ''),
            $num($c['academic_year']),
            $groups,
            $groups > 0 ? (int)ceil($planned / $groups) : 0,
            $lessons ?: null,
            (string)$c['status'],
            (string)($c['enroll_order_number'] ?? ''),
            $date($c['enroll_order_date']),
            $date($c['end_date']),
            null,
            (int)$c['applications_closed'],
            null,
            (string)$c['format'],
            $num($c['utp_id'] ?? ''),
            (string)($c['location'] ?? ''),
            $planned,
            (string)($c['end_order_number'] ?? ''),
            $date($c['end_order_date']),
            $lessons > 0 && $c['schedule_check'] !== 'проверено' ? 1 : 0,
            (string)$c['schedule_check'],
            ($c['schedule_check'] ?? '') === 'есть замечания' ? (string)($c['schedule_check_reason'] ?? '') : '',
            (string)($c['expel_order_number'] ?? ''),
            $date($c['expel_order_date']),
            $accepted,
        ];
    }
    $widths = [34, 26, 50, 8, 12, 12, 12, 8, 8, 8, 8, 8, 14, 30, 8, 8, 8, 8, 14, 14, 12, 12, 10, 8, 8, 20, 10, 24, 10, 14, 12, 8, 14, 20, 14, 12, 10];
    return xlsx_build([['title' => 'dep_courses', 'rows' => $rows, 'widths' => $widths, 'header_rows' => 1]]);
}

/** Excel по заявкам курса (с учётом текстового фильтра). */
function listeners_xlsx(array $apps, string $courseCode = ''): string
{
    $rows = [['ФИО', 'Email', 'Статус', 'Группа', 'Заявление', 'СНИЛС', 'Телефон', 'Район', 'Дата заявки']];
    foreach ($apps as $a) {
        $st = json_decode_array($a['statement_data'] ?? null);
        $statement = (int)($a['statement_verified'] ?? 0) ? 'проверено' : (!empty($a['statement_data']) ? 'заполнено' : 'нет');
        $rows[] = [
            $a['full_name'] ?? '',
            $a['email'] ?? '',
            app_status_label((string)($a['status'] ?? '')),
            $a['group_name'] ?? '',
            $statement,
            $st['snils'] ?? '',
            $st['phone'] ?? '',
            $st['district'] ?? '',
            isset($a['created_at']) ? format_date($a['created_at']) : '',
        ];
    }
    $title = $courseCode !== '' ? 'Слушатели ' . $courseCode : 'Слушатели';
    return xlsx_build([['title' => mb_substr($title, 0, 31), 'rows' => $rows, 'widths' => [28, 28, 14, 14, 12, 16, 18, 20, 12], 'header_rows' => 1]]);
}
