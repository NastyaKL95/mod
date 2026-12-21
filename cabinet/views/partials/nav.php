<?php
/** @var array $user */
/** @var string $active */

// Пункт: [href, название, страницы (?page=…, '' — главная), иконка, счётчик]
if ($user['ws'] === 'learn') {
    $nv_navGroups = [
        '' => [
            ['/', 'Мои заявки', ['', 'application'], 'clipboard'],
            ['/?page=apply', 'Подать заявку', ['apply'], 'plus'],
            ['/?page=schedule-plan', 'План-график', ['schedule-plan'], 'calendar'],
            ['/?page=my-schedule', 'Моё расписание', ['my-schedule'], 'calendar'],
        ],
    ];
} elseif ($user['ws'] === 'org') {
    $nv_navGroups = [
        '' => [
            ['/', 'Моя организация', ['', 'org'], 'school'],
            ['/?page=org-request', 'Добавить организацию', ['org-request'], 'plus'],
            ['/?page=schedule-plan', 'План-график', ['schedule-plan'], 'calendar'],
        ],
    ];
} elseif ($user['ws'] === 'teach') {
    $nv_navGroups = [
        '' => [
            ['/', 'Мои курсы', ['', 'course'], 'courses'],
            ['/?page=calendar', 'Расписание', ['my-schedule', 'calendar'], 'calendar'],
        ],
    ];
} elseif ($user['ws'] === 'print') {
    $nv_navGroups = [
        '' => [
            ['/', 'Рабочий стол', [''], 'home'],
            ['/?page=print', 'Печать удостоверений', ['print', 'numbering', 'frdo'], 'printer'],
            ['/?page=registry', 'Реестр документов', ['registry'], 'award'],
        ],
    ];
} else {
    $nv_pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN courses c ON c.id = a.course_id
        WHERE a.status = 'pending' AND c.status <> 'отменен'" . (can_oversee($user) ? '' : ' AND c.manager_id = ?'));
    $nv_pendingStmt->execute(can_oversee($user) ? [] : [$user['id']]);
    $nv_navGroups = [
        '' => [
            ['/', 'Рабочий стол', ['', 'search'], 'home'],
        ],
        'Комплектование' => [
            ['/?page=courses', 'Курсы', ['courses', 'planning', 'course', 'course-new'], 'courses'],
            ['/?page=course-check', 'Заявки', ['course-check', 'application'], 'inbox', (int)$nv_pendingStmt->fetchColumn()],
            ['/?page=calendar', 'Расписание', ['calendar', 'schedule-check', 'my-schedule'], 'calendar'],
            ...(can_oversee($user) ? [['/?page=programs', 'Программы', ['programs', 'program', 'program-new'], 'program']] : []),
        ],
        'Документы и отчёты' => [
            ['/?page=reports', 'Отчёты и статистика', ['reports', 'stats', 'state-task'], 'chart'],
            ['/?page=schedule-plan', 'План-график', ['schedule-plan'], 'calendar'],
            ['/?page=print', 'Печать удостоверений', ['print', 'registry', 'numbering', 'frdo'], 'printer'],
        ],
    ];
    if (is_admin($user)) {
        $nv_navGroups['Администрирование'] = [
            ['/?page=users', 'Пользователи и настройки', ['users', 'user', 'dicts', 'signers', 'templates', 'audit', 'mail', 'moodle'], 'settings'],
            ['/?page=orgs', 'Организации', ['orgs', 'org', 'org-requests'], 'school', org_access_pending_count($pdo)],
        ];
    }
}

$nv_curPage = (string)($_GET['page'] ?? '');
$nv_cands = [$nv_curPage];
if (!empty($active)) {
    $nv_cands[] = preg_match('/[?&]page=([^&#]+)/', (string)$active, $nv_m) ? urldecode($nv_m[1]) : '';
}
$nv_activePage = null;
foreach ($nv_cands as $nv_cand) {
    foreach ($nv_navGroups as $nv_items) {
        foreach ($nv_items as $nv_item) {
            if (in_array($nv_cand, $nv_item[2], true)) {
                $nv_activePage = $nv_cand;
                break 3;
            }
        }
    }
}
?>
<aside class="sidebar" id="sidebar">
  <div class="sb-top">
    <a class="brand" href="<?= h(url_for('/')) ?>">
      <span class="brand-mark">ИРО</span>
      <span class="brand-text"><small>Забайкальский край</small><strong>Кабинет курсов</strong></span>
    </a>
    <button class="sb-close" type="button" data-nav-close aria-label="Закрыть меню"><?= icon('close') ?></button>
  </div>

  <?php if (count($user['workspaces']) > 1): ?>
    <details class="ws-switch">
      <summary title="Сменить роль">
        <span class="ws-ico"><?= icon('swap', 16) ?></span>
        <span class="ws-cur min-w-0"><small>Работаю как</small><b class="truncate"><?= h(role_label(workspace_role($user, $user['ws']))) ?></b></span>
      </summary>
      <div class="ws-menu">
        <div class="ws-title">Работать как</div>
        <?php foreach ($user['workspaces'] as $nv_ws): ?>
          <a class="<?= $nv_ws === $user['ws'] ? 'active' : '' ?>" href="<?= h(url_for('/?ws=' . $nv_ws)) ?>"><b><?= h(role_label(workspace_role($user, $nv_ws))) ?></b><small><?= h(workspace_hint($user, $nv_ws)) ?></small></a>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endif; ?>

  <nav class="sb-nav main-nav" aria-label="Разделы">
    <?php foreach ($nv_navGroups as $nv_group => $nv_items): ?>
      <?php if ($nv_group !== ''): ?><div class="sb-group"><?= h($nv_group) ?></div><?php endif; ?>
      <?php foreach ($nv_items as $nv_item): ?>
        <?php [$nv_href, $nv_label, $nv_pages, $nv_ico] = $nv_item; $nv_badge = (int)($nv_item[4] ?? 0); ?>
        <a class="sb-link <?= $nv_activePage !== null && in_array($nv_activePage, $nv_pages, true) ? 'active' : '' ?>" href="<?= h(url_for($nv_href)) ?>">
          <?= icon($nv_ico) ?><span><?= h($nv_label) ?></span><?php if ($nv_badge): ?><em class="sb-badge" title="Ждут рассмотрения"><?= $nv_badge > 99 ? '99+' : $nv_badge ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <?php if ($user['ws'] === 'learn' && !(int)$user['org_reps']): ?>
    <a class="sb-cta" href="<?= h(url_for('/?page=org-request')) ?>"><b>Вы ответственный от ОО?</b>Подайте заявку, чтобы видеть обучение сотрудников своей организации</a>
  <?php endif; ?>

  <div class="sb-foot">
    <a class="sb-user <?= $nv_curPage === 'profile' ? 'active' : '' ?>" href="<?= h(url_for('/?page=profile')) ?>" title="Профиль: <?= h($user['full_name']) ?>">
      <span class="avatar"><?= h(initials($user['full_name'])) ?></span>
      <span class="sb-user-meta min-w-0"><b class="truncate"><?= h(short_name($user['full_name'])) ?></b><small class="truncate u-role"><?= h(role_label($user['role'])) ?></small></span>
    </a>
    <form method="post" action="<?= h(url_for('/actions/logout.php')) ?>">
      <button class="sb-logout" type="submit" title="Выйти" aria-label="Выйти"><?= icon('logout', 18) ?></button>
    </form>
  </div>
</aside>
<div class="sb-backdrop" data-nav-close></div>
