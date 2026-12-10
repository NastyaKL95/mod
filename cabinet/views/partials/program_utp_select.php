<?php
/** @var array $programs */
/** @var array $utps */
$selProgram = (string)($selectedProgram ?? ($programs[0]['id'] ?? ''));
$selUtp = (string)($selectedUtp ?? '');
$uid = 'pu' . substr(md5(uniqid('', true)), 0, 6);
$utpData = array_map(static function ($u) {
    return ['id' => $u['id'], 'program' => $u['program_id'], 'title' => $u['title'], 'hours' => (float)$u['total_hours']];
}, $utps);
$programHours = [];
foreach ($programs as $p) {
    $programHours[$p['id']] = (int)$p['hours'];
}
?>
<div class="field">
  <label>Образовательная программа</label>
  <select name="program_id" id="<?= $uid ?>-program" required>
    <?php foreach ($programs as $p): ?>
      <option value="<?= h($p['id']) ?>" <?= $p['id'] === $selProgram ? 'selected' : '' ?>><?= h(program_name($p)) ?> (<?= (int)$p['hours'] ?> ч.)</option>
    <?php endforeach; ?>
  </select>
</div>
<div class="field">
  <label>УТП программы</label>
  <select name="utp_id" id="<?= $uid ?>-utp">
    <option value="">— не выбран —</option>
    <?php foreach ($utps as $u): if ($u['program_id'] !== $selProgram) continue; ?>
      <option value="<?= h($u['id']) ?>" <?= $u['id'] === $selUtp ? 'selected' : '' ?>><?= h($u['title']) ?> · <?= h(hours_fmt($u['total_hours'])) ?> ч.</option>
    <?php endforeach; ?>
  </select>
  <span class="muted" id="<?= $uid ?>-hint" style="font-size:.85rem"></span>
</div>
<script>
(function () {
  var utps = <?= json_encode($utpData, JSON_UNESCAPED_UNICODE) ?>;
  var programHours = <?= json_encode($programHours) ?>;
  var program = document.getElementById('<?= $uid ?>-program');
  var utp = document.getElementById('<?= $uid ?>-utp');
  var hint = document.getElementById('<?= $uid ?>-hint');
  var hours = program.form ? program.form.querySelector('input[name=hours]') : null;
  function fmt(h) { return String(h).replace('.', ','); }
  function fillUtps(keep) {
    var current = keep ? utp.value : '';
    utp.innerHTML = '<option value="">— не выбран —</option>';
    var count = 0;
    utps.forEach(function (u) {
      if (u.program !== program.value) return;
      var o = document.createElement('option');
      o.value = u.id; o.textContent = u.title + ' · ' + fmt(u.hours) + ' ч.';
      if (u.id === current) o.selected = true;
      utp.appendChild(o); count++;
    });
    hint.textContent = count ? '' : 'У этой программы пока нет УТП — их можно создать в разделе «Программы».';
  }
  function syncHours() {
    if (!hours) return;
    var chosen = utps.filter(function (u) { return u.id === utp.value; })[0];
    if (chosen) hours.value = chosen.hours;
    else if (program.value in programHours) hours.value = programHours[program.value];
  }
  program.addEventListener('change', function () { fillUtps(false); syncHours(); });
  utp.addEventListener('change', syncHours);
  fillUtps(true);
})();
</script>
