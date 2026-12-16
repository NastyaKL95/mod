<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Печать удостоверений</div>
      <h2>Здравствуйте, <?= h($user['full_name']) ?></h2>
      <p><?= (int)$waiting ?> <?= plural_ru((int)$waiting, 'слушатель ожидает', 'слушателя ожидают', 'слушателей ожидают') ?> печати документов<?= $printCourses ? ' по ' . count($printCourses) . ' ' . plural_ru(count($printCourses), 'курсу', 'курсам', 'курсам') : '' ?>.</p>
      <div class="form-actions" style="margin-top:1.3rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=print')) ?>">Печать по курсам</a>
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=registry')) ?>">Реестр документов</a>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>
  <?php if ($printCourses): ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Ждут печати</h3></div>
    <div class="table-wrap">
    <table class="table">
      <tbody>
      <?php foreach (array_slice($printCourses, 0, 8) as $c): ?>
        <tr>
          <td><span class="t-code"><?= h($c['code']) ?></span> <span class="t-strong"><?= h($c['program_title']) ?></span></td>
          <td class="nowrap"><span class="badge warn">ждут печати <?= (int)$c['waiting'] ?></span></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for(print_url($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endif; ?>
</div>
