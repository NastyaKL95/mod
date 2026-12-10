<?php
$params = array_filter(['q' => $filters['q'], 'year' => $filters['year'], 'kind' => $filters['kind'], 'status' => $filters['status']], static function ($v) { return $v !== ''; });
$pages = max(1, (int)ceil($total / $perPage));
$mark = static function (string $text) use ($filters): string {
    $safe = h($text);
    if ($filters['q'] === '' || $text === '') {
        return $safe;
    }
    return preg_replace('/(' . preg_quote(h($filters['q']), '/') . ')/iu', '<mark>$1</mark>', $safe) ?? $safe;
};
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <?php if ($duplicates): ?>
    <div class="flash danger" style="margin:0">
      Найдены повторяющиеся номера (внесены до включения проверки):
      <?php foreach ($duplicates as $i => $d): ?><?= $i ? ', ' : ' ' ?><a class="link" href="<?= h(url_for('/?page=registry&q=' . urlencode($d['number']))) ?>"><?= h($d['label']) ?> <?= h($d['number']) ?></a> (<?= (int)$d['count'] ?>)<?php endforeach; ?>.
      Исправьте номер у одной из заявок — новые повторы сайт не допустит.
    </div>
  <?php endif; ?>
  <div class="panel panel-pad">
    <form method="get" action="<?= h(url_for('/')) ?>" class="registry-filters">
      <input type="hidden" name="page" value="registry">
      <div class="field" style="margin:0;flex:1;min-width:260px"><label>Номер бланка, рег. номер, ФИО или код курса</label>
        <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="например, 75242026 или Иванова" autofocus>
      </div>
      <div class="field" style="margin:0"><label>Год печати</label>
        <select name="year"><option value="">Все</option><?php foreach ($years as $y): ?><option <?= $filters['year'] === (string)$y ? 'selected' : '' ?>><?= h((string)$y) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field" style="margin:0"><label>Документ</label>
        <select name="kind"><option value="">Все</option><option value="ПК" <?= $filters['kind'] === 'ПК' ? 'selected' : '' ?>>Удостоверения</option><option value="ПП" <?= $filters['kind'] === 'ПП' ? 'selected' : '' ?>>Дипломы</option></select>
      </div>
      <div class="field" style="margin:0"><label>Выдача</label>
        <select name="status"><option value="">Все</option><option value="issued" <?= $filters['status'] === 'issued' ? 'selected' : '' ?>>Выданы</option><option value="waiting" <?= $filters['status'] === 'waiting' ? 'selected' : '' ?>>Ждут выдачи</option></select>
      </div>
      <button class="btn btn-primary" type="submit">Найти</button>
      <?php if ($params): ?><a class="btn btn-ghost" href="<?= h(url_for('/?page=registry')) ?>">Сбросить</a><?php endif; ?>
      <a class="btn btn-ghost" href="<?= h(url_for('/actions/registry_export.php' . ($params ? '?' . http_build_query($params) : ''))) ?>">Выгрузить в Excel</a>
    </form>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Найдено документов: <?= (int)$total ?></h3></div>
    <div class="table-wrap">
    <table class="table registry-table">
      <thead><tr><th>№ бланка</th><th>Рег. номер</th><th>ФИО</th><th>Программа</th><th>Обучение</th><th>Напечатан</th><th>Выдача</th></tr></thead>
      <tbody>
      <?php foreach ($entries as $r): ?>
        <tr>
          <td class="t-strong" style="white-space:nowrap"><?= $mark(app_doc_number($r)) ?: '—' ?><div class="muted" style="font-size:.8rem;font-weight:400"><?= $r['program_kind'] === 'ПП' ? 'диплом' : 'удостоверение' ?></div></td>
          <td style="white-space:nowrap"><?= $mark((string)$r['registration_number']) ?: '—' ?></td>
          <td><?= $mark($r['full_name']) ?><div class="muted" style="font-size:.84rem"><?= h($r['email']) ?></div></td>
          <td><span class="t-code"><?= $mark($r['course_code']) ?></span> <?= h($r['program_title']) ?><div class="muted" style="font-size:.84rem"><?= (int)$r['hours'] ?> ч.</div></td>
          <td style="white-space:nowrap"><?= h(format_date($r['start_date'])) ?> —<br><?= h(format_date($r['end_date'])) ?></td>
          <td style="white-space:nowrap"><?= h(format_date($r['printed_at'])) ?><div class="muted" style="font-size:.8rem"><?= h($r['printed_by_name'] ? short_name($r['printed_by_name']) : '') ?></div></td>
          <td style="white-space:nowrap">
            <?php if ($r['issued_at']): ?><span class="badge ok">выдан <?= h(format_date($r['issued_at'])) ?></span><div class="muted" style="font-size:.8rem"><?= h($r['issued_by_name'] ? short_name($r['issued_by_name']) : '') ?></div>
            <?php else: ?><span class="badge info">ждёт выдачи</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$entries): ?><tr><td colspan="7" class="empty"><?= $params ? 'Ничего не найдено. Проверьте номер или ФИО.' : 'Напечатанных документов пока нет.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php if ($pages > 1): $pageUrl = static function (int $n) use ($params): string { return url_for('/?' . http_build_query(['page' => 'registry'] + $params + ['p' => $n])); }; ?>
    <div class="pager">
      <?php if ($filters['page'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= h($pageUrl($filters['page'] - 1)) ?>">← Назад</a><?php endif; ?>
      <span class="muted">Страница <?= (int)$filters['page'] ?> из <?= $pages ?></span>
      <?php if ($filters['page'] < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= h($pageUrl($filters['page'] + 1)) ?>">Дальше →</a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>
