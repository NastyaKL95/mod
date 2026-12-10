<?php require __DIR__ . '/../views/partials/schedule_tabs.php'; ?>
<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Результат</th><th>Отметить</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td><span class="t-code"><?= h($c['code']) ?></span> <span class="t-strong"><?= h($c['program_title']) ?></span></td>
        <td><?= schedule_check_badge($c['schedule_check']) ?></td>
        <td>
          <form method="post" action="<?= h(url_for('/actions/schedule_check_set.php')) ?>" style="display:flex;gap:.4rem;flex-wrap:wrap">
            <input type="hidden" name="course_id" value="<?= h($c['id']) ?>">
            <button class="btn btn-primary btn-sm" name="schedule_check" value="проверено" type="submit">Проверено</button>
            <button class="btn btn-danger btn-sm" name="schedule_check" value="есть замечания" type="submit">Есть замечания</button>
          </form>
        </td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">Открыть расписание</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="4" class="empty"><span class="empty-ico">✓</span>Все расписания проверены.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
