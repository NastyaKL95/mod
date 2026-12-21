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
if (!empty($showSessions)) {
    $tabs = [
        'course' => 'Курс',
        'sessions' => 'Сессии',
        'groups' => 'Группы',
        'listeners' => 'Слушатели',
        'schedule' => 'Расписание',
        'reports' => 'Отчеты',
    ];
}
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
  <?php if (is_admin($user)): ?>
    <a class="tab" href="<?= h(url_for('/?page=audit&course_id=' . urlencode((string)$course['id']))) ?>">История изменений</a>
  <?php endif; ?>
</div>
