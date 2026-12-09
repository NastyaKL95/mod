<?php
declare(strict_types=1);

function build_report_docx(string $reportId, array $course, array $applications, array $schedule): string
{
    $title = reports_list()[$reportId] ?? 'Отчет';
    $enrolled = array_values(array_filter(
        $applications,
        static function ($a) { return in_array($a['status'], ['accepted', 'enrolled', 'completed'], true); }));

    $rowsHtml = '';
    if (in_array($reportId, ['vedomost_udst', 'vedomost_diplom'], true)) {
        foreach ($enrolled as $i => $a) {
            $num = $reportId === 'vedomost_udst'
                ? ($a['certificate_number'] ?: '—')
                : ($a['diploma_number'] ?: '—');
            $rowsHtml .= '<tr><td>' . ($i + 1) . '</td><td>' . h($a['full_name'] ?? '') . '</td><td>' . h($num) . '</td><td></td></tr>';
        }
        $body = '<h2>' . h($title) . '</h2>'
            . '<p>Курс ' . h($course['code']) . ': ' . h($course['program_title'] ?? $course['utp_title']) . '</p>'
            . '<table border="1" cellpadding="4" cellspacing="0"><tr><th>№</th><th>ФИО</th><th>Номер</th><th>Подпись</th></tr>'
            . $rowsHtml . '</table>';
    } elseif ($reportId === 'rasp' || $reportId === 'etp') {
        foreach ($schedule as $i => $s) {
            $rowsHtml .= '<tr><td>' . ($i + 1) . '</td><td>' . h(format_date($s['session_date'])) . '</td><td>'
                . h($s['start_time']) . '</td><td>' . h($s['topic']) . '</td><td>' . h($s['session_type'])
                . '</td><td>' . h((string)$s['hours']) . '</td></tr>';
        }
        $body = '<h2>' . h($title) . '</h2>'
            . '<p>' . h($course['program_title'] ?? $course['utp_title']) . '</p>'
            . '<table border="1" cellpadding="4" cellspacing="0"><tr><th>№</th><th>Дата</th><th>Время</th><th>Тема</th><th>Вид</th><th>Часы</th></tr>'
            . $rowsHtml . '</table>';
    } else {
        $list = '';
        foreach ($enrolled as $i => $a) {
            $list .= '<p>' . ($i + 1) . '. ' . h($a['full_name'] ?? '') . '</p>';
        }
        $body = '<h2>' . h($title) . '</h2>'
            . '<p>Программа: ' . h($course['program_title'] ?? $course['utp_title']) . '</p>'
            . '<p>Код курса: ' . h($course['code']) . '</p>'
            . '<p>Сроки: ' . h(format_date($course['start_date'] ?? null)) . ' — ' . h(format_date($course['end_date'] ?? null)) . '</p>'
            . '<p>Руководитель: ' . h($course['manager_name'] ?? '—') . '</p>'
            . '<h3>Список слушателей</h3>' . $list;
    }

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:body>' . html_to_word_paragraphs(
            'МИНИСТЕРСТВО ОБРАЗОВАНИЯ ЗАБАЙКАЛЬСКОГО КРАЯ'
            . "\nГУ ДПО «ИНСТИТУТ РАЗВИТИЯ ОБРАЗОВАНИЯ ЗАБАЙКАЛЬСКОГО КРАЯ»\n\n"
            . strip_tags(str_replace(['</p>', '</h2>', '</h3>', '<br>', '</tr>'], ["\n", "\n", "\n", "\n", "\n"], $body))
        ) . '</w:body></w:document>';

    return make_docx_from_document_xml($documentXml);
}

function html_to_word_paragraphs(string $text): string
{
    $lines = preg_split("/\r\n|\n|\r/", $text) ?: [];
    $xml = '';
    foreach ($lines as $line) {
        $line = trim(html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $xml .= '<w:p><w:r><w:t xml:space="preserve">' . xml_escape($line) . '</w:t></w:r></w:p>';
    }
    return $xml;
}

function xml_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function make_docx_from_document_xml(string $documentXml): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>');
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();
    $binary = file_get_contents($tmp) ?: '';
    @unlink($tmp);
    return $binary;
}
