<div class="space-y">
<?php foreach ($courses as $c): ?>
  <div class="panel" style="padding:1.1rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:center">
    <div>
      <div class="muted"><?= h($c['code']) ?></div>
      <div class="display" style="font-size:1.35rem;font-weight:800"><?= h($c['program_title']) ?></div>
      <div class="muted"><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?> · <?= (int)$c['hours'] ?> ч.</div>
    </div>
    <?php if (in_array($c['id'], $mineIds, true)): ?>
      <span class="badge">Заявка уже подана</span>
    <?php else: ?>
      <form method="post" action="<?= h(url_for('/actions/application_create.php')) ?>">
        <input type="hidden" name="course_id" value="<?= h($c['id']) ?>">
        <button class="btn btn-primary" type="submit">Подать заявку</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$courses): ?><div class="panel muted" style="padding:1.2rem">Нет открытых курсов для записи.</div><?php endif; ?>
</div>
