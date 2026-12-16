<?php
$isPp = $docKind === 'diploma';
$docWord = $isPp ? 'Диплом' : 'Удостоверение';
$cnt = ['waiting' => 0, 'printed' => 0, 'issued' => 0];
foreach ($queue as $item) {
    $cnt[$item['issued_at'] ? 'issued' : ($item['printed_at'] ? 'printed' : 'waiting')]++;
}
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <div class="print-course-head">
      <div>
        <div class="eyebrow">Курс <?= h($course['code']) ?> · <?= (int)$course['hours'] ?> ч. · <?= $isPp ? 'дипломы о переподготовке' : 'удостоверения о повышении квалификации' ?></div>
        <div class="muted" style="margin-top:.35rem"><?= h(format_date($course['start_date'])) ?> — <?= h(format_date($course['end_date'])) ?><?= $course['manager_name'] ? ' · руководитель ' . h(fio_short($course['manager_name'])) : '' ?></div>
      </div>
      <div class="stack-legend">
        <span class="badge warn">ждут печати <?= $cnt['waiting'] ?></span>
        <span class="badge info">ждут выдачи <?= $cnt['printed'] ?></span>
        <span class="badge ok">выдано <?= $cnt['issued'] ?></span>
      </div>
    </div>

    <form class="print-tools" method="get" action="<?= h(url_for('/actions/certificate_download.php')) ?>" id="print-form">
      <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
      <?php if ($variants): ?>
      <div class="field" style="margin:0;min-width:220px">
        <label for="print-variant">Вариант шаблона</label>
        <select name="variant" id="print-variant">
          <option value="">Основной шаблон</option>
          <?php foreach ($variants as $vid => $v): ?><option value="<?= h($vid) ?>"><?= h($v['title']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="bg" value="1" id="print-bg" checked> с фоном</label>
      <label class="check"><input type="checkbox" name="only" value="waiting" <?= $cnt['waiting'] ? 'checked' : '' ?>> только ожидающие печати</label>
      <button class="btn btn-primary" type="submit" <?= $queue ? '' : 'disabled' ?>>Сформировать все (Word)</button>
      <?php if ($pdf): ?><button class="btn btn-ghost" type="submit" name="format" value="pdf" formtarget="_blank" <?= $queue ? '' : 'disabled' ?>>Просмотр PDF</button><?php endif; ?>
      <button class="btn btn-ghost" type="submit" form="number-form" title="Присвоить следующие свободные номера по маске всем ожидающим печати слушателям курса" <?= $cnt['waiting'] ? '' : 'disabled' ?>>Присвоить номера</button>
    </form>
    <form method="post" action="<?= h(url_for('/actions/print_number.php')) ?>" id="number-form"><input type="hidden" name="course_id" value="<?= h($course['id']) ?>"></form>
    <p class="hint" style="margin:.2rem 0 0">Каждый слушатель — на отдельной странице документа. Номера, выделенные пунктиром, предложены автоматически по маске<?= can_oversee($user) ? ' (вкладка «Нумерация»)' : '' ?>: чтобы они попали в документ Word, нажмите «Присвоить номера», затем «Сформировать». Если поле оставить пустым, номер подставится сам при отметке печати. Без галочки «с фоном» документ удобно печатать на готовых бланках.<?php if (is_admin($user)): ?> Шаблоны и фон — в разделе <a class="link" href="<?= h(url_for('/?page=templates')) ?>">«Шаблоны документов»</a>.<?php endif; ?></p>
  </div>

  <?php $pg = paginate(list_filter($queue, ['full_name', 'email', 'certificate_number', 'diploma_number', 'registration_number']), 50); ?>
  <div class="panel" style="overflow:hidden">
    <div class="list-head">
      <?php $searchHint = 'ФИО или номер документа'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table print-list">
      <thead><tr><th class="num">№</th><th>Слушатель</th><th>Номер бланка</th><th>Рег. номер</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $i => $item):
          $docNumber = $isPp ? ($item['diploma_number'] ?: $item['certificate_number']) : $item['certificate_number'];
          $base = '/actions/certificate_download.php?app_id=' . urlencode($item['id']) . '&bg=1&variant=';
          $sg = $suggest[$item['id']] ?? [];
          $fid = 'pf-' . $item['id']; ?>
        <tr>
          <td class="num muted"><?= $i + $pg['from'] ?></td>
          <td><div class="t-strong"><?= h($item['full_name']) ?></div><div class="muted" style="font-size:.84rem"><?= h($item['email']) ?></div></td>
          <?php if (!$item['printed_at']): ?>
            <td><input form="<?= h($fid) ?>" class="input-sm <?= !empty($sg['blank']) ? 'auto-num' : '' ?>" name="doc_number" maxlength="64" placeholder="№ бланка" aria-label="Номер бланка" value="<?= h($docNumber ?: ($sg['blank'] ?? '')) ?>" <?= !empty($sg['blank']) ? 'title="Предложен автоматически"' : '' ?>></td>
            <td><input form="<?= h($fid) ?>" class="input-sm <?= !empty($sg['reg']) ? 'auto-num' : '' ?>" name="registration_number" maxlength="64" placeholder="Рег. номер" aria-label="Регистрационный номер" value="<?= h($item['registration_number'] ?: ($sg['reg'] ?? '')) ?>" <?= !empty($sg['reg']) ? 'title="Предложен автоматически"' : '' ?>></td>
          <?php else: ?>
            <td class="mono"><?= h($docNumber ?: '—') ?></td>
            <td class="mono"><?= h($item['registration_number'] ?: '—') ?></td>
          <?php endif; ?>
          <td>
            <?php if ($item['issued_at']): ?><span class="badge ok">выдано <?= h(format_date($item['issued_at'])) ?></span>
            <?php elseif ($item['printed_at']): ?><span class="badge info">напечатано, ждёт выдачи</span>
            <?php else: ?><span class="badge warn">ожидает печати</span><?php endif; ?>
          </td>
          <td>
            <div class="row-actions">
              <a class="btn btn-ghost btn-sm js-doc-link" href="<?= h(url_for($base)) ?>" title="<?= h($docWord) ?> этого слушателя в Word">Word</a>
              <?php if ($pdf): ?><a class="btn btn-ghost btn-sm js-doc-link" target="_blank" href="<?= h(url_for($base . '&format=pdf')) ?>">PDF</a><?php endif; ?>
              <?php if (!$item['printed_at']): ?>
              <form method="post" action="<?= h(url_for('/actions/application_print.php')) ?>" id="<?= h($fid) ?>" class="row-actions">
                <input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <button class="btn btn-ghost btn-sm" type="submit" name="save_only" value="1">Сохранить</button>
                <button class="btn btn-primary btn-sm" type="submit">Отметить печать</button>
              </form>
              <?php elseif (!$item['issued_at']): ?>
              <form method="post" action="<?= h(url_for('/actions/application_issue.php')) ?>">
                <input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <button class="btn btn-primary btn-sm" type="submit">Выдано на руки</button>
              </form>
              <?php else: ?>
              <form method="post" action="<?= h(url_for('/actions/application_issue.php')) ?>" onsubmit="return confirm('Снять отметку о выдаче?')">
                <input type="hidden" name="id" value="<?= h($item['id']) ?>"><input type="hidden" name="undo" value="1">
                <button class="btn btn-ghost btn-sm" type="submit">Снять отметку</button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'На курсе нет зачисленных слушателей.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
  <a class="btn btn-ghost" href="<?= h(url_for(print_url())) ?>">← Ко всем курсам</a>
</div>
<script>
(function () {
  var bg = document.getElementById('print-bg');
  var variant = document.getElementById('print-variant');
  var sync = function () {
    document.querySelectorAll('.js-doc-link').forEach(function (a) {
      a.href = a.href.replace(/([?&])bg=\d/, '$1bg=' + (bg.checked ? '1' : '0'))
        .replace(/([?&])variant=[^&]*/, '$1variant=' + encodeURIComponent(variant ? variant.value : ''));
    });
  };
  bg.addEventListener('change', sync);
  if (variant) variant.addEventListener('change', sync);
  document.getElementById('print-form').addEventListener('submit', function () {
    var old = this.querySelector('input[data-bg-off]');
    if (old) old.remove();
    if (!bg.checked) {
      var h = document.createElement('input'); h.type = 'hidden'; h.name = 'bg'; h.value = '0'; h.setAttribute('data-bg-off', '1'); this.appendChild(h);
    }
  });
})();
</script>
