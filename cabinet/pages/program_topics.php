<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/program_tabs.php'; ?>
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1rem">
    <span class="muted">Тем в программе: <b><?= count($topics) ?></b></span>
    <div class="search-form" style="min-width:280px"><input id="topic-filter" placeholder="Поиск по темам" oninput="var q=this.value.toLowerCase();document.querySelectorAll('[data-topic]').forEach(function(r){r.style.display=r.getAttribute('data-topic').indexOf(q)>-1?'':'none'})"></div>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Название темы</th><th>В УТП</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($topics as $t): ?>
      <tr data-topic="<?= h(mb_strtolower($t['title'])) ?>">
        <td>
          <details class="inline-edit">
            <summary style="cursor:pointer;color:var(--brand-ink);font-weight:600"><?= h($t['title']) ?></summary>
            <form method="post" action="<?= h(url_for('/actions/program_edit.php')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap">
              <input type="hidden" name="do" value="topic_save">
              <input type="hidden" name="id" value="<?= h($t['id']) ?>">
              <input class="input-sm" name="title" value="<?= h($t['title']) ?>" required style="flex:1;min-width:260px">
              <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
            </form>
          </details>
        </td>
        <td><?= (int)$t['used'] ? '<span class="badge brand">' . (int)$t['used'] . '</span>' : '<span class="muted">—</span>' ?></td>
        <td style="text-align:right">
          <form method="post" action="<?= h(url_for('/actions/program_edit.php')) ?>" onsubmit="return confirm('<?= (int)$t['used'] ? 'Тема используется в УТП и будет удалена оттуда. Удалить?' : 'Удалить тему?' ?>')">
            <input type="hidden" name="do" value="topic_delete">
            <input type="hidden" name="id" value="<?= h($t['id']) ?>">
            <button class="btn btn-danger btn-sm" type="submit" title="Удалить">✕</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$topics): ?><tr><td colspan="3" class="empty">Тем пока нет — добавьте их ниже.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <form method="post" action="<?= h(url_for('/actions/program_edit.php')) ?>" class="info-box" style="margin-top:1.25rem">
    <input type="hidden" name="do" value="topic_add">
    <input type="hidden" name="program_id" value="<?= h($program['id']) ?>">
    <div class="field"><label>Добавить тему <span class="muted" style="font-weight:400">— можно несколько, каждая с новой строки</span></label><textarea name="title" rows="3" required></textarea></div>
    <button class="btn btn-primary" type="submit">Добавить</button>
  </form>
</div>
