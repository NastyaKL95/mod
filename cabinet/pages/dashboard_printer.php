<div class="grid-3">
  <div class="metric-card">
    <div class="muted">В очереди</div>
    <div class="display" style="font-size:2rem;font-weight:800;margin-top:.4rem"><?= (int)$waiting ?></div>
  </div>
  <div class="pending-card pending-orange" style="grid-column: span 2">
    <div class="display" style="font-size:1.4rem;font-weight:800">Печать удостоверений</div>
    <p style="margin:.5rem 0 1rem;opacity:.9"><?= (int)$waiting ?> слушателей ожидают выдачи</p>
    <a class="btn btn-soft" style="width:auto" href="<?= h(url_for('/?page=print')) ?>">Открыть очередь</a>
  </div>
</div>
