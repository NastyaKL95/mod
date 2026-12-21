<?php
$schedTabs = ($user['ws'] ?? '') === 'learn'
    ? ['my-schedule' => 'Моё расписание']
    : (can_manage($user)
        ? ['calendar' => 'Календарь', 'schedule-check' => 'Проверка расписания']
        : ['calendar' => 'Календарь', 'my-schedule' => 'Список занятий']);
?>
<div class="segmented">
  <?php foreach ($schedTabs as $id => $label): ?>
    <a class="<?= ($active ?? '') === '/?page=' . $id ? 'active' : '' ?>" href="<?= h(url_for('/?page=' . $id)) ?>"><?= h($label) ?></a>
  <?php endforeach; ?>
</div>
