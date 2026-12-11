<?php
$action = url_for('/actions/program_edit.php');
$usedTopicIds = [];
foreach ($structure['modules'] as $m) {
    foreach ($m['items'] as $it) {
        $usedTopicIds[$it['topic_id']] = true;
    }
}
$totals = $structure['totals'];
$matches = (float)$totals['total'] === (float)$program['hours'];
?>
<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/program_tabs.php'; ?>

  <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:flex-end;justify-content:space-between">
    <form method="post" action="<?= h($action) ?>" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:flex-end;flex:1;min-width:300px">
      <input type="hidden" name="do" value="utp_save">
      <input type="hidden" name="id" value="<?= h($utp['id']) ?>">
      <div class="field" style="margin:0;flex:1;min-width:260px"><label>Название УТП</label><input name="title" value="<?= h($utp['title']) ?>" required></div>
      <button class="btn btn-primary" type="submit">Сохранить</button>
      <button class="btn btn-ghost" type="reset">Отменить</button>
    </form>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
      <span class="badge <?= $matches ? 'ok' : 'warn' ?>" title="Объём программы: <?= (int)$program['hours'] ?> ч.">Итого <?= h(hours_fmt($totals['total'])) ?> из <?= (int)$program['hours'] ?> ч.</span>
      <form method="post" action="<?= h($action) ?>" style="display:inline">
        <input type="hidden" name="do" value="utp_copy">
        <input type="hidden" name="id" value="<?= h($utp['id']) ?>">
        <button class="btn btn-soft btn-sm" type="submit">Копировать</button>
      </form>
      <form method="post" action="<?= h($action) ?>" style="display:inline" onsubmit="return confirm('Удалить УТП?')">
        <input type="hidden" name="do" value="utp_delete">
        <input type="hidden" name="id" value="<?= h($utp['id']) ?>">
        <button class="btn btn-danger btn-sm" type="submit">Удалить</button>
      </form>
    </div>
  </div>
  <p style="margin:.9rem 0 1.25rem"><a class="link" href="<?= h(url_for('/?page=program&id=' . urlencode($program['id']) . '&tab=utp')) ?>">← все УТП программы</a></p>

  <?php if (!$topics): ?>
    <div class="note-box" style="margin-bottom:1.25rem">В программе ещё нет тем. <a class="link" href="<?= h(url_for('/?page=program&id=' . urlencode($program['id']) . '&tab=topics')) ?>">Добавьте темы</a>, чтобы собрать из них УТП.</div>
  <?php endif; ?>

  <div class="table-wrap">
  <table class="table utp-table">
    <thead>
      <tr>
        <th style="min-width:280px">Наименование модуля или темы</th>
        <th class="num">Лекции, ч.</th>
        <th class="num">Практика, ч.</th>
        <th class="num">Самост. работа, ч.</th>
        <th class="num">Всего</th>
        <th>Форма контроля</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($structure['modules'] as $m): ?>
      <tr class="utp-module">
        <td>
          <details class="inline-edit">
            <summary style="cursor:pointer"><b><?= h($m['title']) ?></b></summary>
            <form method="post" action="<?= h($action) ?>">
              <input type="hidden" name="do" value="module_save">
              <input type="hidden" name="id" value="<?= h($m['id']) ?>">
              <div class="field"><label>Название модуля</label><input name="title" value="<?= h($m['title']) ?>" required></div>
              <div class="field"><label>Форма контроля (аттестации)</label><input name="control_form" value="<?= h($m['control_form'] ?? '') ?>" list="control-forms"></div>
              <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
            </form>
          </details>
        </td>
        <td class="num"><b><?= h(hours_fmt($m['totals']['lecture'])) ?></b></td>
        <td class="num"><b><?= h(hours_fmt($m['totals']['practice'])) ?></b></td>
        <td class="num"><b><?= h(hours_fmt($m['totals']['self_work'])) ?></b></td>
        <td class="num"><b><?= h(hours_fmt($m['totals']['total'])) ?></b></td>
        <td><?= h($m['control_form'] ?: '—') ?></td>
        <td style="text-align:right">
          <form method="post" action="<?= h($action) ?>" onsubmit="return confirm('Удалить модуль вместе с темами?')">
            <input type="hidden" name="do" value="module_delete">
            <input type="hidden" name="id" value="<?= h($m['id']) ?>">
            <button class="btn btn-danger btn-sm" type="submit" title="Удалить модуль">✕</button>
          </form>
        </td>
      </tr>
      <?php foreach ($m['items'] as $it): $fid = 'item-' . $it['id']; ?>
        <tr>
          <td style="padding-left:2.2rem"><?= h($it['topic_title']) ?></td>
          <td class="num"><input form="<?= h($fid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="lecture" value="<?= h(hours_fmt($it['lecture']) ?: '0') ?>"></td>
          <td class="num"><input form="<?= h($fid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="practice" value="<?= h(hours_fmt($it['practice']) ?: '0') ?>"></td>
          <td class="num"><input form="<?= h($fid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="self_work" value="<?= h(hours_fmt($it['self_work']) ?: '0') ?>"></td>
          <td class="num"><?= h(hours_fmt((float)$it['lecture'] + (float)$it['practice'] + (float)$it['self_work'])) ?></td>
          <td></td>
          <td style="text-align:right;white-space:nowrap">
            <form id="<?= h($fid) ?>" method="post" action="<?= h($action) ?>" style="display:inline">
              <input type="hidden" name="do" value="item_save">
              <input type="hidden" name="id" value="<?= h($it['id']) ?>">
              <button class="btn btn-ghost btn-sm" type="submit" title="Сохранить часы">✓</button>
            </form>
            <form method="post" action="<?= h($action) ?>" style="display:inline">
              <input type="hidden" name="do" value="item_delete">
              <input type="hidden" name="id" value="<?= h($it['id']) ?>">
              <button class="btn btn-danger btn-sm" type="submit" title="Убрать тему из модуля">✕</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($topics): $aid = 'add-' . $m['id']; ?>
        <tr class="utp-add">
          <td style="padding-left:2.2rem">
            <select form="<?= h($aid) ?>" name="topic_id" class="input-sm" style="width:100%" required>
              <option value="">+ Добавить тему…</option>
              <?php foreach ($topics as $t): ?>
                <option value="<?= h($t['id']) ?>"><?= h($t['title']) ?><?= isset($usedTopicIds[$t['id']]) ? ' ✓' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td class="num"><input form="<?= h($aid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="lecture" value="0"></td>
          <td class="num"><input form="<?= h($aid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="practice" value="0"></td>
          <td class="num"><input form="<?= h($aid) ?>" class="input-sm hours-input" type="number" step="0.5" min="0" name="self_work" value="0"></td>
          <td></td>
          <td></td>
          <td style="text-align:right">
            <form id="<?= h($aid) ?>" method="post" action="<?= h($action) ?>">
              <input type="hidden" name="do" value="item_add">
              <input type="hidden" name="module_id" value="<?= h($m['id']) ?>">
              <button class="btn btn-primary btn-sm" type="submit">Добавить</button>
            </form>
          </td>
        </tr>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$structure['modules']): ?>
      <tr><td colspan="7" class="empty">Модулей пока нет — добавьте первый модуль ниже.</td></tr>
    <?php else: ?>
      <tr class="utp-total">
        <td>Итого</td>
        <td class="num"><?= h(hours_fmt($totals['lecture'])) ?></td>
        <td class="num"><?= h(hours_fmt($totals['practice'])) ?></td>
        <td class="num"><?= h(hours_fmt($totals['self_work'])) ?></td>
        <td class="num"><?= h(hours_fmt($totals['total'])) ?></td>
        <td colspan="2"><?= $matches ? '<span class="badge ok">совпадает с объёмом программы</span>' : '<span class="badge warn">объём программы ' . (int)$program['hours'] . ' ч.</span>' ?></td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>

  <form method="post" action="<?= h($action) ?>" class="info-box" style="margin-top:1.25rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-end">
    <input type="hidden" name="do" value="module_add">
    <input type="hidden" name="utp_id" value="<?= h($utp['id']) ?>">
    <div class="field" style="margin:0;flex:2;min-width:260px"><label>Добавить модуль</label><input name="title" placeholder="Модуль <?= count($structure['modules']) + 1 ?>. …" required></div>
    <div class="field" style="margin:0;flex:1;min-width:180px"><label>Форма контроля (аттестации)</label><input name="control_form" placeholder="выберите или введите" list="control-forms"></div>
    <button class="btn btn-primary" type="submit">Добавить модуль</button>
  </form>
  <?= dict_datalist($pdo, 'control_forms', 'control-forms') ?>
</div>
