<?php
$courseOptions = [];
foreach ($queue as $item) {
    $key = $item['course_id'];
    if (!isset($courseOptions[$key])) {
        $courseOptions[$key] = ['label' => $item['course_code'] . ' · ' . $item['course_title'], 'total' => 0, 'waiting' => 0, 'kind' => $item['program_kind']];
    }
    $courseOptions[$key]['total']++;
    if (!$item['printed_at']) {
        $courseOptions[$key]['waiting']++;
    }
}
$docTitles = ['certificate' => 'Удостоверение', 'diploma' => 'Диплом'];
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <div class="panel">
    <form class="print-tools" method="get" action="<?= h(url_for('/actions/certificate_download.php')) ?>" id="print-form">
      <div class="field" style="margin:0;min-width:280px;flex:1">
        <label>Курс</label>
        <select name="course_id" required>
          <?php foreach ($courseOptions as $id => $o): ?>
            <option value="<?= h($id) ?>"><?= h($o['label']) ?> — <?= $o['kind'] === 'ПП' ? 'дипломы' : 'удостоверения' ?>: <?= (int)$o['total'] ?> (ожидают <?= (int)$o['waiting'] ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($variants): ?>
      <div class="field" style="margin:0;min-width:220px">
        <label>Вариант шаблона</label>
        <select name="variant" id="print-variant">
          <option value="">Основной шаблон</option>
          <?php foreach ($variants as $docId => $list): ?>
            <optgroup label="<?= h($docTitles[$docId]) ?>">
              <?php foreach ($list as $vid => $v): ?><option value="<?= h($vid) ?>"><?= h($v['title']) ?></option><?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="bg" value="1" id="print-bg" checked> с фоном</label>
      <label class="check"><input type="checkbox" name="only" value="waiting"> только ожидающие печати</label>
      <button class="btn btn-primary" type="submit" <?= $courseOptions ? '' : 'disabled' ?>>Сформировать (Word)</button>
      <?php if ($pdf): ?><button class="btn btn-ghost" type="submit" name="format" value="pdf" formtarget="_blank" <?= $courseOptions ? '' : 'disabled' ?>>Просмотр PDF</button><?php endif; ?>
      <button class="btn btn-ghost" type="submit" form="number-form" title="Присвоить следующие свободные номера по маске всем ожидающим печати слушателям выбранного курса" <?= $courseOptions ? '' : 'disabled' ?>>Присвоить номера</button>
    </form>
    <form method="post" action="<?= h(url_for('/actions/print_number.php')) ?>" id="number-form"><input type="hidden" name="course_id" id="number-course"></form>
    <p class="hint" style="padding:0 1.25rem 1rem;margin:0">Документ собирается из шаблона Word — каждый слушатель на отдельной странице. Вариант шаблона подходит только к своему документу: вариант диплома не применится к курсу повышения квалификации.<?php if (is_admin($user)): ?> Шаблоны, варианты и фон загружаются в разделе <a class="link" href="<?= h(url_for('/?page=templates')) ?>">«Шаблоны документов»</a>.<?php endif; ?> Без галочки «с фоном» документ удобно печатать на готовых бланках.</p>
    <p class="hint" style="padding:0 1.25rem 1rem;margin:-.5rem 0 0">Номера, выделенные пунктиром, предложены автоматически по маске<?= can_oversee($user) ? ' (настраивается во вкладке «Нумерация»)' : '' ?>. Чтобы номера попали в документ Word, сначала нажмите «Присвоить номера», затем «Сформировать». Если поле оставить пустым, номер подставится сам при отметке печати. Номер бланка и регистрационный номер не могут повторяться.</p>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Слушатель</th><th>Курс</th><th>Номер / рег. номер</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($queue as $item): $docWord = $item['program_kind'] === 'ПП' ? 'Диплом' : 'Удостоверение'; $docNumber = $item['program_kind'] === 'ПП' ? ($item['diploma_number'] ?: $item['certificate_number']) : $item['certificate_number']; $base = '/actions/certificate_download.php?app_id=' . urlencode($item['id']) . '&bg=1&variant='; ?>
        <tr>
          <td><div class="t-strong"><?= h($item['full_name']) ?></div><div class="muted" style="font-size:.86rem"><?= h($item['email']) ?></div></td>
          <td><span class="t-code"><?= h($item['course_code']) ?></span><div class="muted" style="font-size:.86rem"><?= h($item['course_title']) ?></div></td>
          <td><?= h($docNumber ?: '—') ?><div class="muted" style="font-size:.86rem"><?= h($item['registration_number'] ?: '') ?></div></td>
          <td>
            <?php if ($item['issued_at']): ?><span class="badge ok">выдано <?= h(format_date($item['issued_at'])) ?></span>
            <?php elseif ($item['printed_at']): ?><span class="badge info">напечатано, ждёт выдачи</span>
            <?php else: ?><span class="badge warn">ожидает печати</span><?php endif; ?>
          </td>
          <td>
            <div style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end;align-items:center">
              <a class="btn btn-ghost btn-sm js-doc-link" href="<?= h(url_for($base)) ?>"><?= h($docWord) ?> (Word)</a>
              <?php if ($pdf): ?><a class="btn btn-ghost btn-sm js-doc-link" target="_blank" href="<?= h(url_for($base . '&format=pdf')) ?>">PDF</a><?php endif; ?>
              <?php if (!$item['printed_at']): ?>
              <form method="post" action="<?= h(url_for('/actions/application_print.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end">
                <input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <?php $sg = $suggest[$item['id']] ?? []; ?>
                <input class="input-sm <?= !empty($sg['blank']) ? 'auto-num' : '' ?>" name="doc_number" placeholder="№ бланка" value="<?= h(($docNumber ?: ($sg['blank'] ?? '')) ?? '') ?>" <?= !empty($sg['blank']) ? 'title="Предложен автоматически"' : '' ?>>
                <input class="input-sm <?= !empty($sg['reg']) ? 'auto-num' : '' ?>" name="registration_number" placeholder="Рег. номер" value="<?= h(($item['registration_number'] ?: ($sg['reg'] ?? '')) ?? '') ?>" <?= !empty($sg['reg']) ? 'title="Предложен автоматически"' : '' ?>>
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
      <?php if (!$queue): ?><tr><td colspan="5" class="empty">Очередь пуста.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<script>
(function () {
  var bg = document.getElementById('print-bg');
  var variant = document.getElementById('print-variant');
  if (!bg) return;
  var sync = function () {
    document.querySelectorAll('.js-doc-link').forEach(function (a) {
      a.href = a.href.replace(/([?&])bg=\d/, '$1bg=' + (bg.checked ? '1' : '0'))
        .replace(/([?&])variant=[^&]*/, '$1variant=' + encodeURIComponent(variant ? variant.value : ''));
    });
  };
  bg.addEventListener('change', sync);
  var courseSel = document.querySelector('#print-form select[name=course_id]');
  document.getElementById('number-form').addEventListener('submit', function () {
    document.getElementById('number-course').value = courseSel ? courseSel.value : '';
  });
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
