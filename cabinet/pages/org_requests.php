<?php $adminTab = 'org-requests'; require __DIR__ . '/../views/partials/admin_tabs.php'; ?>
<div class="space-y">
  <div class="segmented">
    <a class="<?= $oarTab === 'pending' ? 'active' : '' ?>" href="<?= h(url_for('/?page=org-requests')) ?>">На рассмотрении</a>
    <a class="<?= $oarTab === 'done' ? 'active' : '' ?>" href="<?= h(url_for('/?page=org-requests&tab=done')) ?>">Рассмотренные</a>
  </div>
  <p class="muted" style="margin:0">Форма заявки для школ: <a class="link" href="<?= h(site_url('/?page=org-access')) ?>" target="_blank" rel="noopener"><?= h(site_url('/?page=org-access')) ?></a> (ссылка есть и на странице входа).
    Назначить ответственного без заявки можно в карточке организации (Администрирование → Организации → название).</p>
  <div class="panel" style="overflow:hidden">
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Заявитель</th><th>Организация</th><th>Почта</th><th><?= $oarTab === 'pending' ? 'Решение' : 'Итог' ?></th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <tr>
          <td>
            <span class="t-strong"><?= h($r['full_name']) ?></span>
            <div class="hint"><?= h($r['position']) ?></div>
            <div class="oar-meta"><?= h(format_datetime($r['created_at'])) ?><?= $r['phone'] ? ' · ' . h($r['phone']) : '' ?></div>
            <?php if ($r['existing_user_id']): ?><div><span class="badge">уже в кабинете: <?= h((string)$r['user_name']) ?></span></div><?php endif; ?>
            <?php if ($r['comment']): ?><div class="hint">«<?= h($r['comment']) ?>»</div><?php endif; ?>
          </td>
          <td>
            <a class="link" href="<?= h(url_for('/?page=org&id=' . urlencode($r['org_id']))) ?>"><?= h($r['org_name']) ?></a>
            <div class="hint"><?= h($r['org_district']) ?><?= $r['org_inn'] ? ' · ИНН ' . h($r['org_inn']) : '' ?></div>
            <?php if ((int)$r['org_reps_count']): ?><div class="oar-meta">ответственных уже: <?= (int)$r['org_reps_count'] ?></div><?php endif; ?>
          </td>
          <td>
            <?= h($r['email']) ?>
            <div><?= $r['email_verified_at'] ? '<span class="badge ok">подтверждена</span>' : '<span class="badge warn">не подтверждена</span>' ?></div>
          </td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <form method="post" action="<?= h(url_for('/actions/org_access_decide.php')) ?>" class="oar-actions">
                <input type="hidden" name="id" value="<?= h($r['id']) ?>">
                <input class="input input-sm" name="note" maxlength="1000" placeholder="Комментарий (для отказа обязателен)">
                <button class="btn btn-sm btn-primary" name="decision" value="approve" type="submit"
                  <?= $r['email_verified_at'] ? '' : 'onclick="return confirm(\'Почта не подтверждена. Всё равно выдать доступ?\')"' ?>>Выдать доступ</button>
                <button class="btn btn-sm btn-ghost" name="decision" value="reject" type="submit">Отклонить</button>
              </form>
            <?php else: ?>
              <span class="badge <?= $r['status'] === 'approved' ? 'ok' : 'danger' ?>"><?= h(org_access_statuses()[$r['status']] ?? $r['status']) ?></span>
              <div class="oar-meta"><?= h(format_datetime((string)$r['decided_at'])) ?><?= $r['decided_by_name'] ? ', ' . h(short_name((string)$r['decided_by_name'])) : '' ?></div>
              <?php if ($r['decision_note']): ?><div class="hint"><?= h($r['decision_note']) ?></div><?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="4" class="empty"><?= $oarTab === 'pending' ? 'Новых заявок нет' : 'Рассмотренных заявок пока нет' ?></td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
