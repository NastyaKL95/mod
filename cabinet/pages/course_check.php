<?php $pg = paginate(list_filter(array_map(static function ($r) { return $r + ['code' => $r['course']['code'], 'program_title' => $r['course']['program_title']]; }, $rows), ['code', 'program_title'])); ?>
<div class="panel" style="overflow:hidden">
  <div class="list-head">
    <?php $searchHint = 'Код или программа'; require __DIR__ . '/../views/partials/list_search.php'; ?>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Заявки на рассмотрении</th><th>Непроверенные заявления</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $row): ?>
      <tr>
        <td><span class="t-code"><?= h($row['course']['code']) ?></span> <span class="t-strong"><?= h($row['course']['program_title']) ?></span></td>
        <td><span class="badge <?= $row['pending'] ? 'warn' : 'ok' ?>"><?= (int)$row['pending'] ?></span></td>
        <td><span class="badge <?= $row['unverified'] ? 'info' : 'ok' ?>"><?= (int)$row['unverified'] ?></span></td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($row['course']['id']) . '&tab=listeners')) ?>">Открыть слушателей</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pg['rows']): ?><tr><td colspan="4" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Нет курсов в комплектовании.' ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php require __DIR__ . '/../views/partials/pager.php'; ?>
</div>
