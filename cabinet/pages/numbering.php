<?php
$docs = ['certificate' => 'Удостоверение (повышение квалификации)', 'diploma' => 'Диплом (профессиональная переподготовка)'];
$fields = ['blank' => 'Номер бланка', 'reg' => 'Регистрационный номер'];
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <form method="post" action="<?= h(url_for('/actions/numbering_save.php')) ?>" class="space-y">
    <div class="grid-2" style="align-items:start">
      <?php foreach ($docs as $doc => $docTitle): ?>
      <div class="panel panel-pad">
        <h3 style="margin:0 0 .8rem"><?= h($docTitle) ?></h3>
        <?php foreach ($fields as $field => $label): $next = $preview[$doc][$field]; ?>
          <div class="num-row">
            <div class="field" style="margin:0;flex:1;min-width:200px">
              <label><?= h($label) ?> — маска</label>
              <input name="<?= h($doc . '_' . $field) ?>" value="<?= h($settings[$doc][$field]) ?>" maxlength="64" placeholder="пусто — вводить вручную" class="mono">
            </div>
            <div class="field" style="margin:0;width:110px">
              <label>Начать с</label>
              <input type="number" min="1" name="<?= h($doc . '_' . $field . '_start') ?>" value="<?= (int)$settings[$doc][$field . '_start'] ?>">
            </div>
          </div>
          <p class="hint" style="margin:.3rem 0 1rem">Следующий номер: <?= $next !== null ? '<strong class="mono">' . h($next) . '</strong>' : '<span class="muted">автонумерация выключена</span>' ?></p>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="panel panel-pad">
      <button class="btn btn-primary" type="submit">Сохранить</button>
      <div class="hint" style="margin-top:.8rem">
        <p style="margin:0 0 .4rem"><b>Как устроена маска.</b> <code>#</code> — порядковый номер, количество решёток задаёт число цифр (недостающие заполняются нулями: <code>###</code> → 001, 002…, после 999 будет 1000). <code>{ГГГГ}</code> — текущий год, <code>{ГГ}</code> — две последние цифры года. Остальные символы переносятся как есть.</p>
        <p style="margin:0 0 .4rem">Примеры: <code>ПК-{ГГГГ}/###</code> → ПК-<?= date('Y') ?>/001; <code>7524{ГГГГ}###</code> → 7524<?= date('Y') ?>001; <code>{ГГ}-####</code> → <?= date('y') ?>-0001.</p>
        <p style="margin:0">Следующий номер — на единицу больше самого большого уже занятого номера по этой маске (с учётом года), но не меньше значения «Начать с». Занятые номера пропускаются. Номера бланков удостоверений и дипломов проверяются на повтор вместе, регистрационные номера — отдельно. С новым годом счёт по маске с <code>{ГГГГ}</code> начинается заново.</p>
      </div>
    </div>
  </form>
</div>
