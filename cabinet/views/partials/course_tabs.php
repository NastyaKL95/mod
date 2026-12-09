<?php
/** @var string $courseId */
/** @var string $tab */
$tabs = [
    'course' => 'Курс',
    'groups' => 'Группы',
    'listeners' => 'Слушатели',
    'schedule' => 'Расписание',
    'reports' => 'Отчеты',
];
?>
<div class="tabs">
  <?php foreach ($tabs as $id => $label): ?>
    <a class="tab <?= ($tab ?? '') === $id ? 'active' : '' ?>"
       href="<?= h(url_for('/?page=course&id=' . urlencode($courseId) . '&tab=' . $id)) ?>">
      <?= h($label) ?>
    </a>
  <?php endforeach; ?>
</div>
