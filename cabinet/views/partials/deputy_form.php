<form method="post" action="<?= h(url_for('/actions/signer_save.php')) ?>">
  <input type="hidden" name="do" value="<?= $d ? 'update' : 'add' ?>">
  <?php if ($d): ?><input type="hidden" name="id" value="<?= h($d['id']) ?>"><?php endif; ?>
  <div class="grid-2">
    <div class="field"><label for="dep-name-<?= h($formId) ?>">ФИО исполняющего обязанности</label><input id="dep-name-<?= h($formId) ?>" name="full_name" value="<?= h($d['full_name'] ?? '') ?>" list="staff-names" required placeholder="Фамилия Имя Отчество"></div>
    <div class="field"><label for="dep-pos-<?= h($formId) ?>">Его должность</label><input id="dep-pos-<?= h($formId) ?>" name="position" value="<?= h($d['position'] ?? '') ?>" placeholder="например, проректор по учебной работе"></div>
    <div class="field"><label for="dep-from-<?= h($formId) ?>">С</label><input id="dep-from-<?= h($formId) ?>" type="date" name="date_from" value="<?= h($d['date_from'] ?? '') ?>" required></div>
    <div class="field"><label for="dep-to-<?= h($formId) ?>">По (включительно)</label><input id="dep-to-<?= h($formId) ?>" type="date" name="date_to" value="<?= h($d['date_to'] ?? '') ?>" required></div>
    <div class="field"><label for="dep-reason-<?= h($formId) ?>">Причина</label><input id="dep-reason-<?= h($formId) ?>" name="reason" value="<?= h($d['reason'] ?? '') ?>" list="absence-reasons" placeholder="отпуск, командировка, отгул…"></div>
    <div class="field"><label>Приказ о возложении обязанностей</label>
      <div style="display:flex;gap:.5rem"><input name="order_number" value="<?= h($d['order_number'] ?? '') ?>" placeholder="№" aria-label="Номер приказа" style="max-width:130px"><input type="date" name="order_date" value="<?= h($d['order_date'] ?? '') ?>" aria-label="Дата приказа"></div>
      <span class="hint">Попадёт в договор: «действующего на основании приказа от … № …»</span></div>
  </div>
  <button class="btn btn-primary btn-sm" type="submit"><?= $d ? 'Сохранить' : 'Назначить' ?></button>
</form>
