<?php
/** @var array $course */
/** @var array $user */
/** @var string $tab */
$tabs = [
    'course' => 'Курс',
    'groups' => 'Группы',
    'listeners' => 'Слушатели',
    'schedule' => 'Расписание',
    'reports' => 'Отчеты',
];
if (!($canEdit ?? can_manage($user))) {
    $tabs = ['schedule' => 'Расписание'];
}
?>
<div class="tabs">
  <?php foreach ($tabs as $id => $label): ?>
    <a class="tab <?= ($tab ?? '') === $id ? 'active' : '' ?>"
       href="<?= h(url_for('/?page=course&id=' . urlencode((string)$course['id']) . '&tab=' . $id)) ?>">
      <?= h($label) ?>
    </a>
  <?php endforeach; ?>
</div>
