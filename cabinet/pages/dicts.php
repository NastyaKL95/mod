<?php $adminTab = 'dicts'; require __DIR__ . '/../views/partials/admin_tabs.php'; $meta = $catalog[$dict]; $tones = ['sage', 'sky', 'sand', 'violet', 'rose']; ?>
<div class="dicts-layout">
  <nav class="panel dict-list" aria-label="Справочники">
    <?php $i = 0; foreach ($catalog as $key => $m): [$n, $a] = $counts[$key] ?? [0, 0]; ?>
      <a class="dict-link accent-<?= $tones[$i++ % 5] ?> <?= $key === $dict ? 'active' : '' ?>" href="<?= h(url_for('/?page=dicts&dict=' . $key)) ?>">
        <span><?= h($m['title']) ?></span><b><?= $a ?></b>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="space-y">
    <div class="panel panel-pad">
      <div style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;justify-content:space-between">
        <h2 style="margin:0"><?= h($meta['title']) ?></h2>
        <span class="badge <?= $meta['strict'] ? 'info' : 'violet' ?>"><?= $meta['strict'] ? 'только выбор из списка' : 'подсказки, можно ввести своё' ?></span>
      </div>
      <p class="muted" style="margin:.4rem 0 1rem"><?= h($meta['hint']) ?></p>
      <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>" class="dict-add">
        <input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="add">
        <div class="field" style="margin:0;flex:1"><label for="dict-values">Добавить значения</label>
          <textarea id="dict-values" name="values" rows="2" placeholder="Каждое значение с новой строки" required></textarea></div>
        <button class="btn btn-primary" type="submit">Добавить</button>
      </form>
      <?php if ($unlisted): ?>
        <div class="info-box" style="margin-top:1rem">
          <strong>Встречаются в данных, но нет в справочнике:</strong>
          <div class="role-badges" style="margin:.5rem 0"><?php foreach ($unlisted as $v): ?><span class="badge warn"><?= h($v) ?></span><?php endforeach; ?></div>
          <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>"><input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="add"><input type="hidden" name="values" value="<?= h(implode("\n", $unlisted)) ?>"><button class="btn btn-soft btn-sm" type="submit">Добавить все в справочник</button></form>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel" style="overflow:hidden">
      <div class="table-wrap">
        <table class="table dict-table">
          <thead><tr><th style="width:52px">№</th><th>Значение</th><th>Используется</th><th>В формах</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($items as $n => $it): ?>
            <tr class="<?= (int)$it['active'] ? '' : 'is-off' ?>">
              <td class="muted"><?= $n + 1 ?></td>
              <td>
                <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>" class="dict-rename">
                  <input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="rename"><input type="hidden" name="id" value="<?= h($it['id']) ?>">
                  <input class="input-sm" name="value" value="<?= h($it['value']) ?>" aria-label="Значение" required maxlength="255">
                  <button class="btn btn-ghost btn-sm" type="submit" title="<?= (int)$it['used'] ? 'Значение поменяется и во всех записях, где оно используется' : 'Сохранить' ?>">Сохранить</button>
                </form>
              </td>
              <td><?= (int)$it['used'] ? '<span class="badge brand">' . (int)$it['used'] . ' ' . plural_ru((int)$it['used'], 'запись', 'записи', 'записей') . '</span>' : '<span class="muted">—</span>' ?></td>
              <td>
                <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>">
                  <input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= h($it['id']) ?>">
                  <button class="badge <?= (int)$it['active'] ? 'ok' : '' ?> badge-btn" type="submit" title="Нажмите, чтобы <?= (int)$it['active'] ? 'скрыть из выбора' : 'вернуть в выбор' ?>"><?= (int)$it['active'] ? 'показывается' : 'скрыто' ?></button>
                </form>
              </td>
              <td style="text-align:right;white-space:nowrap">
                <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>" style="display:inline">
                  <input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="move"><input type="hidden" name="id" value="<?= h($it['id']) ?>">
                  <button class="btn btn-ghost btn-sm" name="dir" value="up" type="submit" title="Выше" <?= $n === 0 ? 'disabled' : '' ?>>↑</button>
                  <button class="btn btn-ghost btn-sm" name="dir" value="down" type="submit" title="Ниже" <?= $n === count($items) - 1 ? 'disabled' : '' ?>>↓</button>
                </form>
                <?php if (!(int)$it['used']): ?>
                <form method="post" action="<?= h(url_for('/actions/dict_save.php')) ?>" style="display:inline" onsubmit="return confirm('Удалить значение из справочника?')">
                  <input type="hidden" name="dict" value="<?= h($dict) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= h($it['id']) ?>">
                  <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--danger-ink)">Удалить</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$items): ?><tr><td colspan="5" class="empty">Справочник пуст — добавьте значения.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="hint">Используемое значение удалить нельзя — его можно скрыть: оно пропадёт из выбора в новых записях, но останется в уже заполненных. При переименовании значение меняется и в записях, где оно уже указано.</p>
  </div>
</div>
