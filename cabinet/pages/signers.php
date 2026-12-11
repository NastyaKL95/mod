<?php $adminTab = 'signers'; require __DIR__ . '/../views/partials/admin_tabs.php';
$stateLabels = ['now' => ['ok', 'действует сейчас'], 'planned' => ['info', 'запланировано'], 'past' => ['', 'завершено']];
$sv = $checkSigner['vars']; ?>
<div class="space-y">
  <div class="signer-now <?= $todaySigner['acting'] ? 'is-acting' : '' ?>">
    <div class="signer-ico"><?= $todaySigner['acting'] ? 'И.о.' : '✒' ?></div>
    <div>
      <div class="eyebrow">Сегодня документы подписывает</div>
      <div class="signer-name"><?= h($todaySigner['vars']['rector_position'] . ' ' . $todaySigner['vars']['rector_initials']) ?></div>
      <?php if ($todaySigner['acting']): $d = $todaySigner['deputy']; ?>
        <div class="muted">Замещает ректора <?= h(format_date($d['date_from'])) ?> — <?= h(format_date($d['date_to'])) ?><?= $d['reason'] ? ' (' . h($d['reason']) . ')' : '' ?><?= order_ref($d['order_number'], $d['order_date']) !== '' ? ', приказ ' . h(order_ref($d['order_number'], $d['order_date'])) : '' ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <h3>Ректор</h3>
      <form method="post" action="<?= h(url_for('/actions/signer_save.php')) ?>">
        <input type="hidden" name="do" value="settings">
        <div class="field"><label for="rector-name">ФИО ректора</label><input id="rector-name" name="rector_name" value="<?= h($settings['rector_name']) ?>" required></div>
        <div class="field"><label for="rector-basis">Действует на основании</label><input id="rector-basis" name="rector_basis" value="<?= h($settings['rector_basis']) ?>" required><span class="hint">В родительном падеже: «Устава» — в договоре получится «действующего на основании Устава».</span></div>
        <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
      </form>
    </div>
    <div class="panel panel-pad">
      <h3>Как будет в документах</h3>
      <form method="get" action="<?= h(url_for('/')) ?>" class="num-row" style="margin-bottom:.8rem">
        <input type="hidden" name="page" value="signers">
        <div class="field" style="margin:0"><label for="check-date">Дата документа</label><input id="check-date" type="date" name="date" value="<?= h($checkSigner['date']) ?>"></div>
        <button class="btn btn-soft" type="submit">Показать</button>
      </form>
      <div class="signer-sample">
        <div><span class="muted">Подпись:</span> <b><?= h($sv['rector_position']) ?> ________ <?= h($sv['rector_initials']) ?></b></div>
        <div><span class="muted">Заявление:</span> <?= h($sv['rector_position_dat']) ?> ГУ ДПО «ИРО Забайкальского края» <?= h($sv['rector_dat_initials']) ?></div>
        <div><span class="muted">Договор:</span> …в лице <?= h($sv['rector_in_person']) ?>, действующего на основании <?= h($sv['rector_basis']) ?>…</div>
      </div>
      <p class="hint" style="margin-top:.7rem">Дата документа: для приказов — дата приказа, для удостоверений, дипломов и ведомостей — дата приказа об окончании, для остальных документов — день формирования.</p>
    </div>
  </div>

  <details class="panel drawer" <?= $deputies ? '' : 'open' ?>>
    <summary>Назначить исполняющего обязанности ректора</summary>
    <div class="drawer-body">
      <?php $d = []; $formId = 'new'; require __DIR__ . '/../views/partials/deputy_form.php'; ?>
    </div>
  </details>

  <?php $pg = paginate(list_filter($deputies, ['full_name', 'position', 'reason', 'order_number'])); ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><strong>Замещения ректора</strong><span class="badge brand"><?= count($deputies) ?></span></div>
    <?php if (count($deputies) > min(list_page_sizes())): ?>
    <div class="list-head"><?php $searchHint = 'ФИО, причина или номер приказа'; require __DIR__ . '/../views/partials/list_search.php'; ?></div>
    <?php endif; ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Период</th><th>Исполняющий обязанности</th><th>Причина</th><th>Приказ</th><th>Статус</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($pg['rows'] as $d): [$tone, $label] = $stateLabels[rector_deputy_state($d)]; ?>
          <tr>
            <td style="white-space:nowrap"><b><?= h(format_date($d['date_from'])) ?></b> — <b><?= h(format_date($d['date_to'])) ?></b></td>
            <td><div class="t-strong"><?= h($d['full_name']) ?></div><?php if ($d['position']): ?><div class="muted" style="font-size:.86rem"><?= h($d['position']) ?></div><?php endif; ?></td>
            <td><?= h($d['reason'] ?: '—') ?></td>
            <td><?= h(order_ref($d['order_number'], $d['order_date']) ?: '—') ?></td>
            <td><span class="badge <?= $tone ?>"><?= $label ?></span></td>
            <td style="text-align:right;white-space:nowrap">
              <details class="inline-edit" style="display:inline-block;text-align:left">
                <summary class="btn btn-ghost btn-sm">Изменить</summary>
                <?php $formId = $d['id']; require __DIR__ . '/../views/partials/deputy_form.php'; ?>
              </details>
              <form method="post" action="<?= h(url_for('/actions/signer_save.php')) ?>" style="display:inline" onsubmit="return confirm('Удалить замещение?')">
                <input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= h($d['id']) ?>">
                <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--danger-ink)">Удалить</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Замещений пока нет — все документы подписывает ректор.' ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
  <p class="hint">Во встроенных шаблонах подпись подставляется сама. В своих шаблонах используйте поля <code>${rector_position}</code>, <code>${rector_initials}</code>, <code>${rector_in_person}</code>, <code>${rector_basis}</code> и другие из справки на странице «Шаблоны документов».</p>
</div>
<?= dict_datalist($pdo, 'absence_reasons', 'absence-reasons') ?>
<datalist id="staff-names"><?php foreach ($staffNames as $n): ?><option value="<?= h($n) ?>"><?php endforeach; ?></datalist>
