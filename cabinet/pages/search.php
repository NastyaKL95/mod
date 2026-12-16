<div class="space-y">
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><strong>Курсы</strong><span class="badge"><?= count($foundCourses) ?></span></div>
    <div class="table-wrap"><table class="table"><tbody>
      <?php foreach ($foundCourses as $c): ?>
        <tr>
          <td class="t-code"><?= h($c['code']) ?></td>
          <td><div class="t-strong"><?= h($c['program_title']) ?></div><div class="muted" style="font-size:.86rem"><?= h($c['utp_title']) ?></div></td>
          <td><?= course_status_badge($c['status']) ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$foundCourses): ?><tr><td class="empty">Ничего не найдено.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if (count($foundCourses) >= SEARCH_LIMIT): ?><div class="list-pager"><span class="muted">Показаны первые <?= SEARCH_LIMIT ?> совпадений — уточните запрос.</span></div><?php endif; ?>
  </div>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><strong>Слушатели</strong><span class="badge"><?= count($foundApps) ?></span></div>
    <div class="table-wrap"><table class="table"><tbody>
      <?php foreach ($foundApps as $a): ?>
        <tr>
          <td><div class="t-strong"><?= h($a['full_name']) ?></div><div class="muted" style="font-size:.86rem"><?= h($a['email']) ?></div></td>
          <td><span class="t-code"><?= h($a['course_code']) ?></span> <?= h($a['course_title']) ?></td>
          <td><?= app_status_badge($a['status']) ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Заявка</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$foundApps): ?><tr><td class="empty">Ничего не найдено.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php if (count($foundApps) >= SEARCH_LIMIT): ?><div class="list-pager"><span class="muted">Показаны первые <?= SEARCH_LIMIT ?> совпадений — уточните запрос.</span></div><?php endif; ?>
  </div>
</div>
