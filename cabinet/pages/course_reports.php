<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <ul style="line-height:1.9">
    <?php foreach ($reports as $id => $title): ?>
      <li><a style="color:#1d4ed8" href="<?= h(url_for('/actions/report_download.php?course_id=' . urlencode($course['id']) . '&report_id=' . urlencode($id))) ?>"><?= h($title) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <p class="muted" style="margin-top:1rem">Документы формируются по данным курса, слушателей и расписания.</p>
</div>
