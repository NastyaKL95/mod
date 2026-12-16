<?php
$docLinks = $reports;
$docLinks[$printDoc] = $printTitle;
?>
<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <p class="muted" style="margin-top:0">Документы формируются в Word (DOCX) по шаблонам: в них подставляются данные курса, слушателей и расписания.<?php if ($pdf): ?> Кнопка «PDF» открывает готовый документ прямо в браузере.<?php endif; ?><?php if (is_admin($user)): ?> Свои шаблоны и варианты можно загрузить в разделе <a class="link" href="<?= h(url_for('/?page=templates')) ?>">«Шаблоны документов»</a>.<?php endif; ?></p>
  <ul class="report-list">
    <?php foreach ($docLinks as $id => $title):
      $isPrint = $id === $printDoc;
      $href = $isPrint
        ? '/actions/certificate_download.php?course_id=' . urlencode($course['id']) . '&bg=1'
        : '/actions/report_download.php?course_id=' . urlencode($course['id']) . '&report_id=' . urlencode($id);
      $list = $variants[$id] ?? [];
    ?>
      <li class="report-item">
        <span class="doc-ico"><?= $isPrint ? '⎙' : '⤓' ?></span>
        <span class="report-title"><?= h($title) ?>
          <?php if (in_array($id, signed_docs(), true)): $sg = document_signer($pdo, signer_date_for_doc($id, $course)); ?>
            <small class="report-signer <?= $sg['acting'] ? 'is-acting' : '' ?>">Подпись: <?= h($sg['vars']['rector_position'] . ' ' . $sg['vars']['rector_initials']) ?> · на <?= h(format_date($sg['date'])) ?></small>
          <?php endif; ?>
        </span>
        <form method="get" action="<?= h(url_for($isPrint ? '/actions/certificate_download.php' : '/actions/report_download.php')) ?>" class="report-actions">
          <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
          <?php if ($isPrint): ?><input type="hidden" name="bg" value="1"><?php else: ?><input type="hidden" name="report_id" value="<?= h($id) ?>"><?php endif; ?>
          <?php if ($list): ?>
            <select name="variant" class="input-sm" aria-label="Вариант шаблона">
              <option value="">Основной шаблон</option>
              <?php foreach ($list as $vid => $v): ?><option value="<?= h($vid) ?>"><?= h($v['title']) ?></option><?php endforeach; ?>
            </select>
          <?php endif; ?>
          <button class="btn btn-ghost btn-sm" type="submit">Word</button>
          <?php if ($pdf): ?><button class="btn btn-ghost btn-sm" type="submit" name="format" value="pdf" formtarget="_blank">PDF</button><?php endif; ?>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
