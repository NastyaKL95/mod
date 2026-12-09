<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Слушатель</th><th>Курс</th><th>№ удостоверения</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($queue as $item): ?>
      <tr>
        <td><div style="font-weight:700"><?= h($item['full_name']) ?></div><div class="muted"><?= h($item['email']) ?></div></td>
        <td><div><?= h($item['course_code']) ?></div><div class="muted"><?= h($item['course_title']) ?></div></td>
        <td><?= h($item['certificate_number'] ?: '—') ?></td>
        <td><?php if ($item['printed_at']): ?><span class="badge ok">напечатано</span><?php else: ?><span class="badge warn">ожидает</span><?php endif; ?></td>
        <td>
          <?php if (!$item['printed_at']): ?>
          <form method="post" action="<?= h(url_for('/actions/application_print.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem">
            <input type="hidden" name="id" value="<?= h($item['id']) ?>">
            <input name="certificate_number" placeholder="№ удостоверения" value="<?= h($item['certificate_number'] ?? '') ?>" required style="border:1px solid var(--line);border-radius:10px;padding:.4rem .6rem">
            <button class="btn btn-primary" type="submit">Отметить печать</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
