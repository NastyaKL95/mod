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
?>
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
      <label class="check"><input type="checkbox" name="bg" value="1" id="print-bg" checked> с фоном</label>
      <label class="check"><input type="checkbox" name="only" value="waiting"> только ожидающие печати</label>
      <button class="btn btn-primary" type="submit" <?= $courseOptions ? '' : 'disabled' ?>>Сформировать документы (Word)</button>
    </form>
    <p class="hint" style="padding:0 1.25rem 1rem;margin:0">Документ собирается из шаблона Word — каждый слушатель на отдельной странице.<?php if (is_admin($user)): ?> Шаблон и фон загружаются в разделе <a class="link" href="<?= h(url_for('/?page=templates')) ?>">«Шаблоны документов»</a>.<?php endif; ?> Без галочки «с фоном» документ удобно печатать на готовых бланках.</p>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Слушатель</th><th>Курс</th><th>Номер / рег. номер</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($queue as $item): $docWord = $item['program_kind'] === 'ПП' ? 'Диплом' : 'Удостоверение'; $docNumber = $item['program_kind'] === 'ПП' ? ($item['diploma_number'] ?: $item['certificate_number']) : $item['certificate_number']; ?>
        <tr>
          <td><div class="t-strong"><?= h($item['full_name']) ?></div><div class="muted" style="font-size:.86rem"><?= h($item['email']) ?></div></td>
          <td><span class="t-code"><?= h($item['course_code']) ?></span><div class="muted" style="font-size:.86rem"><?= h($item['course_title']) ?></div></td>
          <td><?= h($docNumber ?: '—') ?><div class="muted" style="font-size:.86rem"><?= h($item['registration_number'] ?: '') ?></div></td>
          <td><?= $item['printed_at'] ? '<span class="badge ok">напечатано</span>' : '<span class="badge warn">ожидает</span>' ?></td>
          <td>
            <div style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end;align-items:center">
              <a class="btn btn-ghost btn-sm js-doc-link" href="<?= h(url_for('/actions/certificate_download.php?app_id=' . urlencode($item['id']) . '&bg=1')) ?>"><?= h($docWord) ?> (Word)</a>
              <?php if (!$item['printed_at']): ?>
              <form method="post" action="<?= h(url_for('/actions/application_print.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem;justify-content:flex-end">
                <input type="hidden" name="id" value="<?= h($item['id']) ?>">
                <input class="input-sm" name="doc_number" placeholder="№ бланка" value="<?= h($docNumber ?? '') ?>" required>
                <input class="input-sm" name="registration_number" placeholder="Рег. номер" value="<?= h($item['registration_number'] ?? '') ?>">
                <button class="btn btn-ghost btn-sm" type="submit" name="save_only" value="1">Сохранить</button>
                <button class="btn btn-primary btn-sm" type="submit">Отметить печать</button>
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
  if (!bg) return;
  var sync = function () {
    document.querySelectorAll('.js-doc-link').forEach(function (a) {
      a.href = a.href.replace(/([?&])bg=\d/, '$1bg=' + (bg.checked ? '1' : '0'));
    });
  };
  bg.addEventListener('change', sync);
  document.getElementById('print-form').addEventListener('submit', function () {
    if (!bg.checked) {
      var h = document.createElement('input'); h.type = 'hidden'; h.name = 'bg'; h.value = '0'; this.appendChild(h);
    }
  });
})();
</script>
