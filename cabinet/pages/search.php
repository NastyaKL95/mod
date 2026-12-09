<div class="space-y">
  <div class="panel" style="overflow:hidden">
    <div style="padding:.9rem 1rem;border-bottom:1px solid var(--line)"><strong>Курсы</strong> <span class="muted">(<?= count($foundCourses) ?>)</span></div>
    <table class="table"><tbody>
      <?php foreach ($foundCourses as $c): ?>
        <tr>
          <td style="font-weight:700"><?= h($c['code']) ?></td>
          <td><?= h($c['program_title']) ?><div class="muted"><?= h($c['utp_title']) ?></div></td>
          <td><span class="badge"><?= h($c['status']) ?></span></td>
          <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$foundCourses): ?><tr><td class="muted">Ничего не найдено.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
  <div class="panel" style="overflow:hidden">
    <div style="padding:.9rem 1rem;border-bottom:1px solid var(--line)"><strong>Слушатели</strong> <span class="muted">(<?= count($foundApps) ?>)</span></div>
    <table class="table"><tbody>
      <?php foreach ($foundApps as $a): ?>
        <tr>
          <td><div style="font-weight:700"><?= h($a['full_name']) ?></div><div class="muted"><?= h($a['email']) ?></div></td>
          <td><?= h($a['course_code']) ?> — <?= h($a['course_title']) ?></td>
          <td><span class="badge"><?= h(app_status_label($a['status'])) ?></span></td>
          <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Заявка</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$foundApps): ?><tr><td class="muted">Ничего не найдено.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</div>
