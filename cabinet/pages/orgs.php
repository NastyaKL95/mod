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
        <p class="muted" style="margin:0">Школы, детские сады и учреждения доп. образования с кодом, ИНН, ОГРН и адресом берутся одним запросом из публичного поиска
          <a href="https://region.zabedu.ru/" target="_blank" rel="noopener">region.zabedu.ru</a>, без логина. «Полная сверка» дополнительно обходит районы и населённые пункты формы входа и уточняет тип организации (дольше, до часа).
          Повторная загрузка ничего не удаляет: обновляет названия (прежние сохраняются), добавляет новые, а исчезнувшие из Сетевого Города помечает и оставляет в справочнике. Скрытые вами организации и введённые вручную ИНН не затираются.</p>
        <p class="hint" style="margin:.4rem 0 0">Сейчас в справочнике: <b><?= (int)$orgTotal ?></b><?= $orgSample ? ' (встроенный пример — школы Читы; загрузите полный список)' : '' ?><?= $orgSearchAt ? ', загружено ' . h(format_date(substr((string)$orgSearchAt, 0, 10))) : ($orgUpdated ? ', последнее обновление ' . h(format_date(substr((string)$orgUpdated, 0, 10))) : '') ?>.
          Из консоли: <code>php cli/import_schools.php</code> (полная сверка — <code>--full</code>)</p>
      </div>
      <div class="org-import-btns">
        <form method="post" action="<?= h(url_for('/actions/orgs_import.php')) ?>" data-org-quick>
          <button class="btn btn-primary" type="submit">Загрузить / обновить</button>
        </form>
        <form id="org-import-form" method="post" action="<?= h(url_for('/actions/orgs_import.php')) ?>" data-org-import>
          <button class="btn btn-ghost btn-sm" type="submit">Полная сверка по районам</button>
        </form>
      </div>
    </div>
    <div class="org-openapi">
      <div>
        <b>Дополнительные реквизиты (OpenAPI Сетевого Города):</b>
        <?php if ($openapiOn): ?>
          <span class="badge ok">подключено</span> без ИНН: <?= (int)$orgNoInn ?>. Реквизиты подтягиваются при загрузке и раз в 30 дней обновляются.
        <?php else: ?>
          <span class="badge warn">нет токена</span> Список, ИНН, ОГРН и адрес грузятся и без него, а КПП, полное название и статус (ликвидирована, закрыта) отдаёт только OpenAPI
          (<code>/api/openapi/educorgs/{id}</code>) по токену от оператора Сетевого Города. Токен укажите в <code>config/config.local.php</code>:
          <code>'zabedu_openapi' => ['token' => '…']</code>. Без ИНН сейчас: <?= (int)$orgNoInn ?> — его можно вписать вручную в таблице.
        <?php endif; ?>
      </div>
      <?php if ($openapiOn): ?>
        <form method="post" action="<?= h(url_for('/actions/orgs_import.php')) ?>" data-org-details>
          <button class="btn btn-soft" type="submit">Обновить ИНН</button>
        </form>
      <?php endif; ?>
      <div class="hint" data-org-details-status style="flex-basis:100%"></div>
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

  <div class="panel panel-pad" style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:center">
    <div>
      <h3 style="margin:0 0 .3rem">Проверка названий</h3>
      <p class="muted" style="margin:0;max-width:44rem">Ищет латинские буквы вместо кириллицы, слипшееся «№», опечатки вроде «детскаий», незакрытые кавычки.
        Короткое или «Реорганизация…» автоматом не трогает — такие остаются в фильтре «Ошибки в названии» для правки вручную.</p>
    </div>
    <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>">
      <input type="hidden" name="_return" value="<?= h($ret) ?>">
      <input type="hidden" name="do" value="fix_names">
      <button class="btn btn-soft" type="submit">Исправить очевидные</button>
    </form>
  </div>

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
      <input class="input" type="search" name="q" value="<?= h(list_query()) ?>" placeholder="Название, прежнее название, ИНН или населённый пункт">
      <?= dict_select($pdo, 'districts', 'district', $orgDistrict, false, 'Все районы') ?>
      <select name="flag">
        <option value="">Все записи</option>
        <option value="noinn" <?= $orgFlag === 'noinn' ? 'selected' : '' ?>>Без ИНН</option>
        <option value="missing" <?= $orgFlag === 'missing' ? 'selected' : '' ?>>Нет в Сетевом Городе (<?= (int)$orgMissing ?>)</option>
        <option value="reps" <?= $orgFlag === 'reps' ? 'selected' : '' ?>>С ответственными (<?= (int)$orgWithReps ?>)</option>
        <option value="names" <?= $orgFlag === 'names' ? 'selected' : '' ?>>Ошибки в названии (<?= (int)$orgNameReview ?>)</option>
      </select>
      <select name="type"><option value="">Все типы</option><?php foreach ($types as $t): ?><option <?= $orgType === $t ? 'selected' : '' ?>><?= h($t) ?></option><?php endforeach; ?></select>
      <button class="btn" type="submit">Найти</button>
    </form>
    <div class="table-wrap"><table class="table dict-table">
      <thead><tr><th>Организация</th><th>Район</th><th>Населённый пункт</th><th>Тип</th><th>ИНН</th><th>Источник</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $o): ?>
        <tr class="<?= $o['active'] ? '' : 'is-off' ?>">
          <td>
            <a class="t-strong link" href="<?= h(url_for('/?page=org&id=' . urlencode($o['id']))) ?>"><?= h($o['name']) ?></a>
            <?php if ((int)$o['reps']): ?><span class="badge info" title="Ответственные от организации">ответственных: <?= (int)$o['reps'] ?></span><?php endif; ?>
            <?php
            $issueLabels = edu_org_name_issue_labels();
            foreach ($o['name_issues'] ?? [] as $code):
                if (isset($issueLabels[$code])): ?>
              <span class="badge warn" title="Замечание по названию"><?= h($issueLabels[$code]) ?></span>
            <?php endif; endforeach; ?>
            <?php if ($o['full_name'] !== '' && $o['full_name'] !== $o['name']): ?><div class="hint"><?= h($o['full_name']) ?></div><?php endif; ?>
            <?php if ($o['missing_since']): ?><div><span class="badge warn">нет в Сетевом Городе с <?= h(format_date($o['missing_since'])) ?></span></div><?php endif; ?>
            <?php if ($o['sg_status'] !== '' && $o['sg_status'] !== 'Functions'): ?><div><span class="badge <?= sg_org_status_closed($o['sg_status']) ? 'danger' : 'warn' ?>"><?= h(sg_org_status_label($o['sg_status'])) ?></span></div><?php endif; ?>
            <?php if ((string)$o['old_names'] !== ''): ?><details class="org-old"><summary>прежние названия</summary><?= nl2br(h($o['old_names'])) ?></details><?php endif; ?>
            <?php if (!empty($o['name_issues'])): ?>
              <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>" class="inline-form" style="margin-top:.45rem;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center">
                <input type="hidden" name="_return" value="<?= h($ret) ?>">
                <input type="hidden" name="do" value="rename"><input type="hidden" name="id" value="<?= h($o['id']) ?>">
                <input class="input input-sm" name="name" value="<?= h($o['name']) ?>" maxlength="500" style="min-width:min(100%,22rem);flex:1">
                <button class="btn btn-sm" type="submit">Сохранить название</button>
              </form>
            <?php endif; ?>
          </td>
          <td><?= h($o['district'] ?: '—') ?><?= $o['sg_province'] !== '' && $o['district'] === '' ? '<div class="hint">' . h($o['sg_province']) . '</div>' : '' ?></td>
          <td><?= h($o['city'] ?: '—') ?><?php if ($o['address'] !== '' && $o['address'] !== $o['city']): ?><div class="hint"><?= h($o['address']) ?></div><?php endif; ?></td>
          <td><?= h($o['org_type'] ?: '—') ?></td>
          <td>
            <form method="post" action="<?= h(url_for('/actions/orgs_save.php')) ?>" class="inline-form org-inn">
              <input type="hidden" name="_return" value="<?= h($ret) ?>">
              <input type="hidden" name="do" value="inn"><input type="hidden" name="id" value="<?= h($o['id']) ?>">
              <input class="input input-sm" name="inn" value="<?= h($o['inn']) ?>" inputmode="numeric" maxlength="12" pattern="\d{10}|\d{12}" placeholder="—" title="10 или 12 цифр">
              <button class="btn btn-sm btn-ghost" type="submit" title="Сохранить ИНН">✓</button>
            </form>
            <?php if ($o['ogrn'] !== ''): ?><div class="hint">ОГРН <?= h($o['ogrn']) ?><?= $o['kpp'] !== '' ? ', КПП ' . h($o['kpp']) : '' ?></div><?php endif; ?>
          </td>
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
      <?php if (!$pg['rows']): ?><tr><td colspan="7" class="empty">Ничего не найдено</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
