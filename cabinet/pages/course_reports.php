<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <p class="muted" style="margin-top:0">Документы формируются в формате Word (DOCX) по данным курса, слушателей и расписания.</p>
  <ul class="list-links">
    <?php foreach ($reports as $id => $title): ?>
      <li><a href="<?= h(url_for('/actions/report_download.php?course_id=' . urlencode($course['id']) . '&report_id=' . urlencode($id))) ?>"><span class="doc-ico">⤓</span><?= h($title) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>
