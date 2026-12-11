<?php require __DIR__ . '/../views/partials/reports_tabs.php'; ?>
<?php $pg = paginate(list_filter($courses, ['code', 'program_title', 'utp_title', 'manager_name'])); ?>
<div class="panel" style="overflow:hidden">
  <div class="list-head">
    <?php $searchHint = 'Код или программа'; require __DIR__ . '/../views/partials/list_search.php'; ?>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $c): ?>
      <tr>
        <td><span class="t-code"><?= h($c['code']) ?></span> <span class="t-strong"><?= h($c['program_title']) ?></span></td>
        <td><?= course_status_badge($c['status']) ?></td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=reports')) ?>">Документы курса</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pg['rows']): ?><tr><td colspan="3" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Курсов пока нет.' ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php require __DIR__ . '/../views/partials/pager.php'; ?>
</div>
