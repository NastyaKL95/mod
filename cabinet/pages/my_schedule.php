<?php require __DIR__ . '/../views/partials/schedule_tabs.php'; ?>
<?php $listenerSchedule = !empty($listenerSchedule); ?>
<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Дата</th><th>Время</th><th>Курс</th><th>Сессия</th><th>Тема</th><?php if ($listenerSchedule): ?><th>Преподаватель</th><?php endif; ?><th>Аудитория</th><th>Часы</th></tr></thead>
    <tbody>
    <?php foreach ($items as $s): ?>
      <tr>
        <td class="t-strong" style="white-space:nowrap"><?= h(format_date($s['session_date'])) ?></td>
        <td><?= h($s['start_time']) ?></td>
        <td><span class="t-code"><?= h($s['course_code']) ?></span> <span class="muted"><?= h($s['program_title']) ?></span></td>
        <td><?= !empty($s['session_number']) ? h(course_session_label(['number' => $s['session_number'], 'title' => $s['session_title'] ?? ''])) : '—' ?></td>
        <td><?= h($s['topic']) ?></td>
        <?php if ($listenerSchedule): ?><td><?= h($s['teacher_name'] ?: '—') ?></td><?php endif; ?>
        <td><?= h(trim((string)($s['room'] ?? '')) ?: '—') ?></td>
        <td><?= h((string)$s['hours']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="<?= $listenerSchedule ? 8 : 7 ?>" class="empty">Занятий пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
