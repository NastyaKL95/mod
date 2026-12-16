<div class="segmented">
  <a class="<?= ($active ?? '') === '/?page=reports' ? 'active' : '' ?>" href="<?= h(url_for('/?page=reports')) ?>">Отчёты по курсам</a>
  <a class="<?= ($active ?? '') === '/?page=stats' ? 'active' : '' ?>" href="<?= h(url_for('/?page=stats')) ?>">Статистика</a>
  <?php if (can_oversee($user)): ?><a class="<?= ($active ?? '') === '/?page=state-task' ? 'active' : '' ?>" href="<?= h(url_for('/?page=state-task')) ?>">Госзадание</a><?php endif; ?>
</div>
