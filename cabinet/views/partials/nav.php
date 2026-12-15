<?php
/** @var array $user */
/** @var string $active */
$activeKey = $active ?? '';

if ($user['ws'] === 'learn') {
    $nav = [
        ['/', 'Мои заявки', ['/']],
        ['/?page=apply', 'Подать заявку', ['/?page=apply']],
    ];
} elseif ($user['ws'] === 'org') {
    $nav = [
        ['/', 'Моя организация', ['/']],
    ];
} elseif ($user['ws'] === 'teach') {
    $nav = [
        ['/', 'Мои курсы', ['/']],
        ['/?page=calendar', 'Расписание', ['/?page=my-schedule', '/?page=calendar']],
    ];
} elseif ($user['ws'] === 'print') {
    $nav = [
        ['/', 'Рабочий стол', ['/']],
        ['/?page=print', 'Печать удостоверений', ['/?page=print', '/?page=registry', '/?page=frdo']],
    ];
} else {
    $nav = [
        ['/', 'Рабочий стол', ['/']],
        ['/?page=courses', 'Курсы', ['/?page=courses', '/?page=planning']],
        ['/?page=programs', 'Программы', ['/?page=programs']],
        ['/?page=course-check', 'Заявки', ['/?page=course-check']],
        ['/?page=calendar', 'Расписание', ['/?page=schedule-check', '/?page=calendar']],
        ['/?page=reports', 'Отчёты', ['/?page=reports', '/?page=stats', '/?page=state-task']],
        ['/?page=print', 'Печать', ['/?page=print', '/?page=registry', '/?page=numbering', '/?page=frdo']],
    ];
    if (is_admin($user)) {
        $nav[] = ['/?page=users', 'Администрирование', ['/?page=users', '/?page=dicts', '/?page=signers', '/?page=templates', '/?page=audit', '/?page=mail']];
    }
}

$isActive = static function (array $prefixes) use ($activeKey): bool {
    foreach ($prefixes as $prefix) {
        if ($prefix === '/' ? $activeKey === '/' : str_starts_with($activeKey, $prefix)) {
            return true;
        }
    }
    return false;
};
?>
<header class="site-header">
  <div class="container">
    <a class="brand" href="<?= h(url_for('/')) ?>">
      <span class="brand-mark">ИРО</span>
      <span class="brand-text"><small>ИРО Забайкальского края</small><strong>Кабинет комплектования</strong></span>
    </a>
    <nav class="main-nav">
      <?php foreach ($nav as [$href, $label, $prefixes]): ?>
        <a class="<?= $isActive($prefixes) ? 'active' : '' ?>" href="<?= h(url_for($href)) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="user-box">
      <a class="user-chip" href="<?= h(url_for('/?page=profile')) ?>" title="Профиль: <?= h($user['full_name']) ?>">
        <span class="avatar"><?= h(initials($user['full_name'])) ?></span>
        <span class="u-meta min-w-0">
          <span class="u-name truncate" style="display:block;max-width:150px"><?= h(short_name($user['full_name'])) ?></span>
          <span class="u-role truncate" style="display:block"><?= h(role_label($user['role'])) ?></span>
        </span>
      </a>
      <?php if (count($user['workspaces']) > 1): ?>
        <details class="ws-switch">
          <summary title="Сменить роль"><span class="ws-ico">⇄</span><span class="ws-text">Роль</span></summary>
          <div class="ws-menu">
            <div class="ws-title">Работать как</div>
            <?php foreach ($user['workspaces'] as $ws): ?>
              <a class="<?= $ws === $user['ws'] ? 'active' : '' ?>" href="<?= h(url_for('/?ws=' . $ws)) ?>"><b><?= h(role_label(workspace_role($user, $ws))) ?></b><small><?= h(workspace_hint($user, $ws)) ?></small></a>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endif; ?>
      <form method="post" action="<?= h(url_for('/actions/logout.php')) ?>">
        <button class="btn btn-ghost btn-sm" type="submit">Выйти</button>
      </form>
    </div>
  </div>
</header>
