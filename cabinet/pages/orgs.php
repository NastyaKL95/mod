<?php
$ret = '/?' . http_build_query($_GET);
$types = ['Дошкольное образование', 'Общеобразовательная', 'Дополнительное образование детей', 'Профессиональное образование', 'Другое'];
?>
<?php $adminTab = 'orgs'; require __DIR__ . '/../views/partials/admin_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <div class="org-import">
      <div>
        <h3 style="margin:0 0 .3rem">Загрузка из «Сетевого Города»</h3>
        <p class="muted" style="margin:0">Справочник школ, детских садов и учреждений доп. образования берётся из публичной формы входа
          <a href="https://region.zabedu.ru/" target="_blank" rel="noopener">region.zabedu.ru</a> (районы → населённые пункты → организации), без логина.
          Повторная загрузка обновляет названия и добавляет новые организации; добавленные вручную не трогаются.</p>
        <p class="hint" style="margin:.4rem 0 0">Сейчас в справочнике: <b><?= (int)$orgTotal ?></b><?= $orgSample ? ' (встроенный пример — школы Читы; загрузите полный список)' : '' ?><?= $orgUpdated ? ', последнее обновление ' . h(format_date(substr((string)$orgUpdated, 0, 10))) : '' ?>.
          Из консоли: <code>php cli/import_schools.php</code></p>
      </div>
      <form id="org-import-form" method="post" action="<?= h(url_for('/actions/orgs_import.php')) ?>" data-org-import>
        <button class="btn btn-primary" type="submit">Загрузить / обновить</button>
      </form>
    </div>
    <div class="org-import-progress" hidden data-org-progress>
      <div class="stat-bar"><span class="bar-sage" style="width:0%" data-org-bar></span></div>
      <div class="hint" data-org-status></div>
      <ul class="org-import-log" data-org-log></ul>
    </div>
  </div>

  <?php if ($unmatched): ?>
  <div class="flash warn" style="margin:0">
    <b>Районы Сетевого Города без соответствия в справочнике районов:</b>
    <?php foreach ($unmatched as $u): ?>
      <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>" class="inline-form" style="margin:.4rem 0">
        <input type="hidden" name="_return" value="<?= h($ret) ?>">
        <input type="hidden" name="do" value="district"><input type="hidden" name="id" value="<?= h($u['id']) ?>">
        <span><?= h($u['sg_province']) ?> (<?= (int)$u['n'] ?>)</span>
        <?= dict_select($pdo, 'districts', 'district', '', true, '— район кабинета —') ?>
        <button class="btn btn-sm" type="submit">Назначить</button>
      </form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <details class="panel drawer">
    <summary>Добавить организацию вручную</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>">
        <input type="hidden" name="_return" value="<?= h($ret) ?>">
        <input type="hidden" name="do" value="add">
        <div class="grid-2">
          <div class="field"><label>Полное или краткое название</label><input name="name" required maxlength="500"></div>
          <div class="field"><label>Район</label><?= dict_select($pdo, 'districts', 'district', '', true, '— выберите район —') ?></div>
          <div class="field"><label>Населённый пункт</label><input name="city" maxlength="255"></div>
          <div class="field"><label>Тип</label><select name="org_type"><?php foreach ($types as $t): ?><option><?= h($t) ?></option><?php endforeach; ?></select></div>
        </div>
        <button class="btn btn-primary" type="submit">Добавить</button>
      </form>
    </div>
  </details>

  <div class="panel" style="overflow:hidden">
    <form method="get" action="<?= h(url_for('/')) ?>" class="panel-head list-toolbar">
      <input type="hidden" name="page" value="orgs">
      <input class="input" type="search" name="q" value="<?= h(list_query()) ?>" placeholder="Поиск по названию или населённому пункту">
      <?= dict_select($pdo, 'districts', 'district', $orgDistrict, false, 'Все районы') ?>
      <select name="type"><option value="">Все типы</option><?php foreach ($types as $t): ?><option <?= $orgType === $t ? 'selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select>
      <button class="btn" type="submit">Найти</button>
    </form>
    <div class="table-wrap"><table class="table dict-table">
      <thead><tr><th>Организация</th><th>Район</th><th>Населённый пункт</th><th>Тип</th><th>Источник</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $o): ?>
        <tr class="<?= $o['active'] ? '' : 'is-off' ?>">
          <td class="t-strong"><?= h($o['name']) ?></td>
          <td><?= h($o['district'] ?: '—') ?><?= $o['sg_province'] !== '' && $o['district'] === '' ? '<div class="hint">' . h($o['sg_province']) . '</div>' : '' ?></td>
          <td><?= h($o['city'] ?: '—') ?></td>
          <td><?= h($o['org_type'] ?: '—') ?></td>
          <td><span class="badge"><?= h(['zabedu' => 'Сетевой Город', 'manual' => 'вручную', 'sample' => 'пример'][$o['source']] ?? $o['source']) ?></span></td>
          <td class="num">
            <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>" class="inline-form">
              <input type="hidden" name="_return" value="<?= h($ret) ?>">
              <input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= h($o['id']) ?>">
              <button class="btn btn-sm btn-ghost" type="submit"><?= $o['active'] ? 'Скрыть' : 'Вернуть' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty">Ничего не найдено</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
