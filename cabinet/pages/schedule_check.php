<?php require __DIR__ . '/../views/partials/schedule_tabs.php'; ?>
<?php $pg = paginate(list_filter($courses, ['code', 'program_title', 'utp_title', 'manager_name'])); ?>
<div class="panel" style="overflow:hidden">
  <div class="list-head">
    <?php $searchHint = 'Код или программа'; require __DIR__ . '/../views/partials/list_search.php'; ?>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Результат</th><th>Отметить</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $c): ?>
      <tr>
        <td><span class="t-code"><?= h($c['code']) ?></span> <span class="t-strong"><?= h($c['program_title']) ?></span></td>
        <td><?= schedule_check_badge($c['schedule_check']) ?><?php if (($c['schedule_check'] ?? '') === 'есть замечания' && trim((string)($c['schedule_check_reason'] ?? '')) !== ''): ?><div class="hint"><?= h($c['schedule_check_reason']) ?></div><?php endif; ?></td>
        <td>
          <form method="post" action="<?= h(url_for('/actions/schedule_check_set.php')) ?>" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center">
            <input type="hidden" name="course_id" value="<?= h($c['id']) ?>">
            <input name="schedule_check_reason" maxlength="500" value="<?= h($c['schedule_check_reason'] ?? '') ?>" placeholder="причина замечания" style="min-width:180px">
            <button class="btn btn-primary btn-sm" name="schedule_check" value="проверено" type="submit">Проверено</button>
            <button class="btn btn-danger btn-sm" name="schedule_check" value="есть замечания" type="submit">Есть замечания</button>
          </form>
        </td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">Открыть расписание</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pg['rows']): ?><tr><td colspan="4" class="empty"><span class="empty-ico">✓</span><?= list_query() !== '' ? 'Ничего не найдено.' : 'Все расписания проверены.' ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php require __DIR__ . '/../views/partials/pager.php'; ?>
</div>
