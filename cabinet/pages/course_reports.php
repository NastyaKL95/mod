<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <p class="muted" style="margin-top:0">Документы формируются в Word (DOCX) по шаблонам: в них подставляются данные курса, слушателей и расписания.<?php if (is_admin($user)): ?> Свои шаблоны можно загрузить в разделе <a class="link" href="<?= h(url_for('/?page=templates')) ?>">«Шаблоны документов»</a>.<?php endif; ?></p>
  <ul class="list-links">
    <?php foreach ($reports as $id => $title): ?>
      <li><a href="<?= h(url_for('/actions/report_download.php?course_id=' . urlencode($course['id']) . '&report_id=' . urlencode($id))) ?>"><span class="doc-ico">⤓</span><?= h($title) ?></a></li>
    <?php endforeach; ?>
    <li><a href="<?= h(url_for('/actions/certificate_download.php?course_id=' . urlencode($course['id']) . '&bg=1')) ?>"><span class="doc-ico">⎙</span><?= h($printTitle) ?></a></li>
  </ul>
</div>
