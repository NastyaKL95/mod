<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Курс</th><th>Результат проверки</th><th>Отметить</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td style="font-weight:700"><?= h($c['code']) ?> — <?= h($c['program_title']) ?></td>
        <td><span class="badge warn"><?= h($c['schedule_check']) ?></span></td>
        <td>
          <form method="post" action="<?= h(url_for('/actions/schedule_check_set.php')) ?>" style="display:flex;gap:.4rem;flex-wrap:wrap">
            <input type="hidden" name="course_id" value="<?= h($c['id']) ?>">
            <button class="btn btn-primary" name="schedule_check" value="проверено" type="submit">Проверено</button>
            <button class="btn btn-danger" name="schedule_check" value="есть замечания" type="submit">Есть замечания</button>
          </form>
        </td>
        <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">Открыть расписание</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="4" class="muted">Все расписания проверены.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
