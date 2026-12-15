<?php
declare(strict_types=1);
// Загрузка справочника образовательных организаций из «Сетевого Города»: php cli/import_schools.php [pid ...]
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../lib/bootstrap.php';
set_time_limit(0);
$only = array_map('intval', array_slice($argv, 1));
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
        echo sprintf("%-55s → %-32s новых %d, обновлено %d\n", $p['name'], $r['district'] ?: '(район не сопоставлен)', $r['added'], $r['updated']);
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
