<?php
$docs = array_values(array_filter($apps, static function ($a) { return !empty($a['printed_at']); }));
?>
<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Кабинет слушателя</div>
      <h2>Здравствуйте, <?= h($user['full_name']) ?></h2>
      <p>Выберите курс, подайте заявку, заполните заявление и примите договор — руководитель курса увидит всё сразу.</p>
      <div class="form-actions" style="margin-top:1.3rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку на курс</a>
      </div>
      <?php if (!empty($openCount)): ?><p class="hero-note">Сейчас идёт набор на <?= (int)$openCount ?> <?= plural_ru((int)$openCount, 'курс', 'курса', 'курсов') ?>.</p><?php endif; ?>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>

  <?php if ($docs): ?>
  <div>
    <h2 class="section-title">Мои документы об обучении</h2>
    <div class="space-y" style="margin-top:.9rem">
    <?php foreach ($docs as $a):
        $isPp = ($a['program_kind'] ?? 'ПК') === 'ПП';
        $docWord = $isPp ? 'Диплом' : 'Удостоверение';
        $num = $isPp ? ($a['diploma_number'] ?: $a['certificate_number']) : $a['certificate_number'];
        $dl = '/actions/my_certificate.php?app_id=' . urlencode($a['id']); ?>
      <div class="ready-box <?= !empty($a['issued_at']) ? 'issued' : '' ?>">
        <div class="ready-ico"><?= !empty($a['issued_at']) ? '✓' : '★' ?></div>
        <div style="flex:1;min-width:240px">
          <strong><?= h($docWord) ?> <?= !empty($a['issued_at']) ? 'выдан ' . h(format_date($a['issued_at'])) : 'готов — можно забрать' ?></strong>
          <p>Курс «<?= h($a['course_title']) ?>».<?= empty($a['issued_at']) ? ' Получить документ можно ' . h(issue_place()) . '.' : '' ?></p>
          <div class="muted" style="font-size:.9rem">№ <?= h($num ?: '—') ?><?= $a['registration_number'] ? ' · рег. № ' . h($a['registration_number']) : '' ?></div>
        </div>
        <div class="doc-actions">
          <?php if ($pdf): ?><a class="btn btn-primary btn-sm" target="_blank" href="<?= h(url_for($dl . '&format=pdf')) ?>">Скачать PDF</a><?php endif; ?>
          <a class="btn <?= $pdf ? 'btn-ghost' : 'btn-primary' ?> btn-sm" href="<?= h(url_for($dl)) ?>">Скачать <?= $pdf ? 'Word' : 'электронную копию' ?></a>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <h2 class="section-title">Мои заявки</h2>
  <?php foreach ($apps as $a): $steps = listener_steps($a, application_files($pdo, $a['id'])); ?>
    <div class="panel panel-pad app-card">
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.8rem;align-items:flex-start">
        <div>
          <div class="eyebrow">Курс <?= h($a['course_code']) ?> · <?= (int)$a['hours'] ?> ч.</div>
          <div class="t-strong" style="font-size:1.12rem;margin-top:.2rem"><?= h($a['course_title']) ?></div>
          <?php if (!empty($a['sessions']) && count($a['sessions']) > 1): ?>
            <div class="hint" style="margin-top:.35rem">Обучение сессиями: <?= h(course_sessions_period_text($a['sessions'])) ?></div>
          <?php endif; ?>
        </div>
        <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap"><?= app_status_badge($a['status']) ?>
          <?php if ((int)($a['moodle_course_id'] ?? 0) > 0 && moodle_app_wants_access((string)$a['status']) && moodle_configured()): ?>
            <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="<?= h(url_for('/actions/moodle_go.php?app_id=' . urlencode($a['id']))) ?>">Перейти к обучению ↗</a>
          <?php endif; ?>
          <?php if (!empty($a['printed_at'])):
            $docWord = ($a['program_kind'] ?? 'ПК') === 'ПП' ? 'диплом' : 'удостоверение';
            $dl = '/actions/my_certificate.php?app_id=' . urlencode($a['id']); ?>
            <?php if ($pdf): ?><a class="btn btn-primary btn-sm" target="_blank" href="<?= h(url_for($dl . '&format=pdf')) ?>">PDF <?= h($docWord) ?></a><?php endif; ?>
            <a class="btn <?= $pdf ? 'btn-ghost' : 'btn-primary' ?> btn-sm" href="<?= h(url_for($dl)) ?>"><?= $pdf ? 'Word' : 'Скачать ' . $docWord ?></a>
          <?php endif; ?>
          <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Открыть</a></div>
      </div>
      <?php require __DIR__ . '/../views/partials/listener_steps.php'; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$apps): ?>
    <div class="panel"><div class="empty"><span class="empty-ico">☰</span>Заявок пока нет. <a class="link" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку</a></div></div>
  <?php endif; ?>
</div>
