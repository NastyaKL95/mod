<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Слушатель</th><th>Курс</th><th>№ удостоверения</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($queue as $item): ?>
      <tr>
        <td><div class="t-strong"><?= h($item['full_name']) ?></div><div class="muted" style="font-size:.86rem"><?= h($item['email']) ?></div></td>
        <td><span class="t-code"><?= h($item['course_code']) ?></span><div class="muted" style="font-size:.86rem"><?= h($item['course_title']) ?></div></td>
        <td><?= h($item['certificate_number'] ?: '—') ?></td>
        <td><?= $item['printed_at'] ? '<span class="badge ok">напечатано</span>' : '<span class="badge warn">ожидает</span>' ?></td>
        <td>
          <?php if (!$item['printed_at']): ?>
          <form method="post" action="<?= h(url_for('/actions/application_print.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end">
            <input type="hidden" name="id" value="<?= h($item['id']) ?>">
            <input class="input-sm" name="certificate_number" placeholder="№ удостоверения" value="<?= h($item['certificate_number'] ?? '') ?>" required>
            <button class="btn btn-primary btn-sm" type="submit">Отметить печать</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$queue): ?><tr><td colspan="5" class="empty">Очередь пуста.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
