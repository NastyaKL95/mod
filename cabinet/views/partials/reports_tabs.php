<div class="segmented">
  <a class="<?= ($active ?? '') === '/?page=reports' ? 'active' : '' ?>" href="<?= h(url_for('/?page=reports')) ?>">Отчёты по курсам</a>
  <a class="<?= ($active ?? '') === '/?page=stats' ? 'active' : '' ?>" href="<?= h(url_for('/?page=stats')) ?>">Статистика</a>
</div>
