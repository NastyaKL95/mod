<?php
declare(strict_types=1);
// Загрузка справочника образовательных организаций из «Сетевого Города» одним запросом (код, ИНН, ОГРН, адрес): php cli/import_schools.php
// Полная сверка обходом по районам (тип организации, населённый пункт): php cli/import_schools.php --full [pid ...]
// Только реквизиты (ИНН, ОГРН, КПП) из OpenAPI для уже загруженных: php cli/import_schools.php --details
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../lib/bootstrap.php';
set_time_limit(0);
$args = array_slice($argv, 1);
if (in_array('--details', $args, true)) {
    $sum = 0;
    do {
        $r = edu_orgs_refresh_details($pdo, 200);
        $sum += $r['done'];
        echo 'Реквизиты обновлены: ' . $sum . ($r['errors'] ? '; ошибки: ' . implode('; ', $r['errors']) : '') . PHP_EOL;
    } while ($r['done'] > 0 && !$r['errors']);
    exit($r['errors'] ? 1 : 0);
}
if (!in_array('--full', $args, true)) {
    try {
        $r = edu_orgs_import_search($pdo);
    } catch (Throwable $e) {
        echo 'ОШИБКА: ' . $e->getMessage() . PHP_EOL;
        exit(1);
    }
    echo sprintf("В Сетевом Городе %d организаций (с ИНН %d): новых %d, обновлено %d, переименовано %d, пропало %d. Всего в справочнике %d\n",
        $r['total'], $r['with_inn'], $r['added'], $r['updated'], $r['renamed'], $r['missing'], edu_orgs_count($pdo));
    exit(0);
}
$only = array_map('intval', array_diff($args, ['--full']));
$total = ['added' => 0, 'updated' => 0];
$failed = [];
foreach (sg_provinces() as $p) {
    if ($only && !in_array($p['id'], $only, true)) {
        continue;
    }
    try {
        $r = edu_orgs_import_province($pdo, $p['id'], $p['name']);
        $total['added'] += $r['added'];
        $total['updated'] += $r['updated'];
        echo sprintf("%-55s → %-32s новых %d, обновлено %d, переименовано %d, пропало %d%s\n", $p['name'], $r['district'] ?: '(район не сопоставлен)',
            $r['added'], $r['updated'], $r['renamed'], $r['missing'], isset($r['openapi_error']) ? ', OpenAPI: ' . $r['openapi_error'] : '');
    } catch (Throwable $e) {
        $failed[] = $p['name'];
        echo $p['name'] . ': ОШИБКА ' . $e->getMessage() . PHP_EOL;
    }
}
echo 'Итого: новых ' . $total['added'] . ', обновлено ' . $total['updated'] . ', всего в справочнике ' . edu_orgs_count($pdo) . PHP_EOL;
if ($failed) {
    echo 'Не загружены (повторите запуск): ' . implode('; ', $failed) . PHP_EOL;
    exit(1);
}
