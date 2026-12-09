<?php
/** @var array $user */
/** @var string $active */

$managerNav = [
    ['/', 'Рабочий стол', '⌂'],
    ['/?page=programs', 'Программы', '▣'],
    ['/?page=schedule-check', 'Проверка расписания', '◷'],
    ['/?page=course-check', 'Проверка курсов', '✓'],
    ['/?page=reports', 'Отчеты', '▦'],
    ['/?page=planning', 'Планирование', '✎'],
    ['/?page=courses&status=' . urlencode('текущий'), 'Текущие курсы', '▶'],
    ['/?page=courses&status=' . urlencode('отменен'), 'Отмененные', '✕'],
    ['/?page=courses&status=' . urlencode('завершен'), 'Завершенные', '★'],
    ['/?page=print', 'Печать удостоверений', '⎙'],
];

if ($user['role'] === 'listener') {
    $nav = [
        ['/', 'Мои заявки', '☰'],
        ['/?page=apply', 'Подать заявку', '+'],
    ];
} elseif ($user['role'] === 'teacher') {
    $nav = [
        ['/', 'Мои курсы', '▣'],
        ['/?page=my-schedule', 'Расписание', '◷'],
    ];
} elseif ($user['role'] === 'printer') {
    $nav = array_values(array_filter($managerNav, static function ($i) { return str_contains($i[0], 'print') || $i[0] === '/'; }));
} else {
    $nav = $managerNav;
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-logo">ИР</div>
    <div>
      <div style="font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#bfdbfe">ИРО Забайкалья</div>
      <div class="display" style="font-size:15px;font-weight:600;color:#fff">Кабинет комплектования</div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($nav as [$href, $label, $icon]): ?>
      <?php $isActive = ($active ?? '') === $href || (($active ?? '') === '' && $href === '/'); ?>
      <a class="nav-link <?= $isActive ? 'active' : '' ?>" href="<?= h(url_for($href)) ?>">
        <span><?= h($icon) ?></span><span><?= h($label) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-user">
    <div style="display:flex;gap:.75rem;align-items:center;min-width:0">
      <div style="width:40px;height:40px;border-radius:12px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-weight:700;flex-shrink:0">
        <?= h(initials($user['full_name'])) ?>
      </div>
      <div class="min-w-0" style="flex:1;overflow:hidden">
        <div class="truncate" style="font-size:.9rem;font-weight:700;color:#fff" title="<?= h($user['full_name']) ?>"><?= h($user['full_name']) ?></div>
        <div class="truncate" style="font-size:.75rem;color:#dbeafe"><?= h(role_label($user['role'])) ?></div>
      </div>
    </div>
    <form method="post" action="<?= h(url_for('/actions/logout.php')) ?>">
      <button class="btn btn-soft" type="submit">Выйти</button>
    </form>
  </div>
</aside>
