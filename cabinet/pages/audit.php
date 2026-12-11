<?php
$adminTab = 'audit';
require __DIR__ . '/../views/partials/admin_tabs.php';
$labels = audit_action_labels();
$categories = audit_categories();
$pages = max(1, (int)ceil($total / $perPage));
$pageUrl = static function (int $p) use ($filters): string {
    $q = array_filter(array_merge($filters, ['p' => $p]), static function ($v) { return $v !== '' && $v !== 1; });
    return url_for('/?' . http_build_query(['page' => 'audit'] + $q));
};
$tone = static function (string $action): string {
    if (in_array($action, ['auth.login_failed', 'auth.login_blocked', 'user.delete', 'program.delete'], true)) {
        return 'danger';
    }
    if (strpos($action, 'auth.') === 0) {
        return '';
    }
    if (strpos($action, 'user.') === 0 || strpos($action, 'template.') === 0) {
        return 'warn';
    }
    if (strpos($action, 'print.') === 0 || strpos($action, 'report.') === 0) {
        return 'info';
    }
    return 'brand';
};
$hasFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['user_id'] !== '' || $filters['course_id'] !== '' || $filters['from'] !== '' || $filters['to'] !== '';
?>
<div class="space-y">
  <div class="panel">
    <form class="print-tools audit-filters" method="get" action="<?= h(url_for('/')) ?>">
      <input type="hidden" name="page" value="audit">
      <?php if ($filters['course_id'] !== ''): ?><input type="hidden" name="course_id" value="<?= h($filters['course_id']) ?>"><?php endif; ?>
      <div class="field"><label>Поиск</label><input name="q" value="<?= h($filters['q']) ?>" placeholder="ФИО, код курса, email, IP"></div>
      <div class="field"><label>Раздел</label>
        <select name="category"><option value="">Все</option>
          <?php foreach ($categories as $key => $title): ?><option value="<?= h($key) ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>><?= h($title) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Пользователь</label>
        <select name="user_id"><option value="">Все</option>
          <?php foreach ($auditUsers as $u): ?><option value="<?= h($u['user_id']) ?>" <?= $filters['user_id'] === $u['user_id'] ? 'selected' : '' ?>><?= h($u['user_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>С</label><input type="date" name="from" value="<?= h($filters['from']) ?>"></div>
      <div class="field"><label>По</label><input type="date" name="to" value="<?= h($filters['to']) ?>"></div>
      <button class="btn btn-primary" type="submit">Показать</button>
      <?php if ($hasFilters): ?><a class="btn btn-ghost" href="<?= h(url_for('/?page=audit')) ?>">Сбросить</a><?php endif; ?>
    </form>
    <?php if ($auditCourse): ?>
      <p class="hint" style="padding:0 1.25rem 1rem;margin:0">Показаны действия по курсу <b><?= h($auditCourse['code']) ?></b> · <?= h($auditCourse['program_title'] ?? '') ?>.</p>
    <?php endif; ?>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><strong>Записи</strong><span class="badge"><?= (int)$total ?></span></div>
    <div class="table-wrap">
    <table class="table audit-table">
      <thead><tr><th>Когда</th><th>Кто</th><th>Действие</th><th>Подробности</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($entries as $e): ?>
        <tr>
          <td style="white-space:nowrap"><?= h(date('d.m.Y', strtotime($e['created_at']))) ?><div class="muted" style="font-size:.86rem"><?= h(date('H:i:s', strtotime($e['created_at']))) ?></div></td>
          <td>
            <?php if ($e['user_id']): ?>
              <a class="t-strong link" href="<?= h(url_for('/?page=audit&user_id=' . urlencode($e['user_id']))) ?>"><?= h($e['user_name'] ?: '—') ?></a>
              <div class="muted" style="font-size:.86rem"><?= h($e['user_role'] ? role_label($e['user_role']) : '') ?></div>
            <?php else: ?>
              <span class="muted">гость</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= h($tone($e['action'])) ?>"><?= h($labels[$e['action']] ?? $e['action']) ?></span></td>
          <td class="audit-summary">
            <?= h($e['summary']) ?>
            <?php if ($e['course_id'] && $e['course_code']): ?>
              <div style="margin-top:.25rem"><a class="link" style="font-size:.86rem" href="<?= h(url_for('/?page=course&id=' . urlencode($e['course_id']))) ?>">курс <?= h($e['course_code']) ?></a></div>
            <?php endif; ?>
          </td>
          <td class="muted" style="font-size:.86rem;white-space:nowrap"><?= h($e['ip'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$entries): ?><tr><td colspan="5" class="empty"><?= $hasFilters ? 'По этим условиям записей нет.' : 'Журнал пока пуст.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php if ($pages > 1): ?>
      <div class="pager">
        <?php if ($filters['p'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= h($pageUrl($filters['p'] - 1)) ?>">← Новее</a><?php endif; ?>
        <span class="muted">Страница <?= (int)$filters['p'] ?> из <?= $pages ?></span>
        <?php if ($filters['p'] < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= h($pageUrl($filters['p'] + 1)) ?>">Старее →</a><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
