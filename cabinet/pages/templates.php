<?php
$adminTab = 'templates';
require __DIR__ . '/../views/partials/admin_tabs.php';
$ref = placeholder_reference();
$known = known_placeholders();
$renderStatus = static function (string $docId) use ($records): string {
    if (isset($records[$docId])) {
        $r = $records[$docId];
        return '<span class="badge info">загружен</span> <span class="muted" style="font-size:.86rem">' . h($r['original_name']) . ' · '
            . h(format_date($r['uploaded_at'])) . ($r['uploaded_by_name'] ? ' · ' . h(short_name($r['uploaded_by_name'])) : '') . '</span>';
    }
    return '<span class="badge brand">стандартный</span>';
};
$renderTags = static function (string $docId) use ($placeholders, $known): string {
    $found = $placeholders[$docId] ?? null;
    if ($found === null) {
        return '<span class="badge danger">шаблон не читается</span>';
    }
    $unknown = array_diff($found, $known);
    $html = '<details class="tags"><summary>' . count($found) . ' ' . h(plural_ru(count($found), 'метка', 'метки', 'меток'))
        . ($unknown ? ' · <span style="color:var(--danger-ink)">неизвестных: ' . count($unknown) . '</span>' : '') . '</summary><div class="tag-list">';
    foreach ($found as $tag) {
        $html .= '<code class="' . (in_array($tag, $known, true) ? '' : 'tag-bad') . '">${' . h($tag) . '}</code>';
    }
    return $html . ($found ? '' : '<span class="muted">меток нет — документ выгрузится без изменений</span>') . '</div></details>';
};
$uploadForm = static function (string $docId): string {
    return '<form method="post" enctype="multipart/form-data" action="' . h(url_for('/actions/template_save.php')) . '" class="upload-form">'
        . '<input type="hidden" name="op" value="upload"><input type="hidden" name="doc_id" value="' . h($docId) . '">'
        . '<label class="file-pick"><input type="file" name="template" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required onchange="this.closest(\'form\').querySelector(\'.file-name\').textContent=this.files[0]?this.files[0].name:\'\'"><span>Выбрать .docx</span></label>'
        . '<span class="file-name muted"></span>'
        . '<button class="btn btn-primary btn-sm" type="submit">Загрузить</button></form>';
};
$previewForm = static function (string $docId, array $extra = []) use ($pdf): string {
    $hidden = '';
    foreach ($extra as $k => $v) {
        $hidden .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    }
    return '<form method="get" action="' . h(url_for('/actions/template_preview.php')) . '" class="preview-form"><input type="hidden" name="doc" value="' . h($docId) . '"><input type="hidden" name="course_id">' . $hidden
        . '<button class="btn btn-ghost btn-sm" type="submit">Проверить</button>'
        . ($pdf ? '<button class="btn btn-ghost btn-sm" type="submit" name="format" value="pdf" formtarget="_blank">PDF</button>' : '')
        . '</form>';
};
$renderVariants = static function (string $docId, bool $withBg) use ($variants, $previewForm): string {
    $list = $variants[$docId] ?? [];
    $action = h(url_for('/actions/template_save.php'));
    $html = '<details class="variants"' . ($list ? ' open' : '') . '><summary>Варианты шаблона' . ($list ? ' <span class="badge brand">' . count($list) . '</span>' : '') . '</summary>';
    $html .= '<p class="hint" style="margin:.3rem 0 .6rem">Дополнительные шаблоны для этого же документа — например, бланк другого года. Вариант выбирается при формировании документа' . ($withBg ? '; свой фон необязателен — без него берётся основной' : '') . '.</p>';
    foreach ($list as $vid => $v) {
        $bg = $withBg ? variant_background_path($docId, $vid) : null;
        $html .= '<div class="variant-row"><div class="variant-main"><strong>' . h($v['title']) . '</strong><div class="muted" style="font-size:.84rem">' . h($v['original_name']) . ' · ' . h(format_date($v['uploaded_at']))
            . ($withBg ? ' · ' . ($bg ? 'свой фон' : 'основной фон') : '') . '</div></div><div class="doc-actions">'
            . '<a class="btn btn-ghost btn-sm" href="' . h(url_for('/actions/template_file.php?doc=' . urlencode($docId) . '&kind=variant&variant=' . urlencode($vid))) . '">Скачать</a>'
            . $previewForm($docId, ['variant' => $vid] + ($withBg ? ['bg' => '1'] : []))
            . '<form method="post" action="' . $action . '" onsubmit="return confirm(\'Удалить вариант?\')"><input type="hidden" name="op" value="variant_delete"><input type="hidden" name="doc_id" value="' . h($docId) . '"><input type="hidden" name="variant_id" value="' . h($vid) . '"><button class="btn btn-ghost btn-sm" type="submit">Удалить</button></form>'
            . '</div>';
        if ($withBg) {
            $html .= '<div class="variant-bg">'
                . ($bg ? '<img src="' . h(url_for('/actions/template_file.php?doc=' . urlencode($docId) . '&kind=variant_bg&variant=' . urlencode($vid) . '&v=' . filemtime($bg))) . '" alt="Фон варианта">' : '')
                . '<form method="post" enctype="multipart/form-data" action="' . $action . '" class="upload-form"><input type="hidden" name="op" value="variant_bg"><input type="hidden" name="doc_id" value="' . h($docId) . '"><input type="hidden" name="variant_id" value="' . h($vid) . '">'
                . '<label class="file-pick"><input type="file" name="background" accept="image/png,image/jpeg" required onchange="this.closest(\'form\').querySelector(\'.file-name\').textContent=this.files[0]?this.files[0].name:\'\'"><span>' . ($bg ? 'Заменить фон' : 'Свой фон') . '</span></label><span class="file-name muted"></span><button class="btn btn-ghost btn-sm" type="submit">Загрузить</button></form>'
                . ($bg ? '<form method="post" action="' . $action . '"><input type="hidden" name="op" value="variant_bg_delete"><input type="hidden" name="doc_id" value="' . h($docId) . '"><input type="hidden" name="variant_id" value="' . h($vid) . '"><button class="btn btn-ghost btn-sm" type="submit">Убрать фон</button></form>' : '')
                . '</div>';
        }
        $html .= '</div>';
    }
    $html .= '<form method="post" enctype="multipart/form-data" action="' . $action . '" class="variant-add"><input type="hidden" name="op" value="variant_add"><input type="hidden" name="doc_id" value="' . h($docId) . '">'
        . '<input class="input-sm" name="title" placeholder="Название варианта" required>'
        . '<label class="file-pick"><input type="file" name="template" accept=".docx" required onchange="this.nextElementSibling.textContent=this.files[0]?this.files[0].name:\'Шаблон .docx\'"><span>Шаблон .docx</span></label>'
        . ($withBg ? '<label class="file-pick"><input type="file" name="background" accept="image/png,image/jpeg" onchange="this.nextElementSibling.textContent=this.files[0]?this.files[0].name:\'Фон (необязательно)\'"><span>Фон (необязательно)</span></label>' : '')
        . '<button class="btn btn-primary btn-sm" type="submit">Добавить вариант</button></form>';
    return $html . '</details>';
};
?>
<div class="space-y">
  <?php if (!$pdf): ?>
    <div class="flash warn" style="margin:0">Предпросмотр в PDF недоступен: на сервере не найден LibreOffice. Установите LibreOffice (бесплатно, libreoffice.org) или укажите путь к <code>soffice</code> в <code>config/config.local.php</code> → <code>'soffice_path'</code>. Документы Word формируются как обычно.</div>
  <?php endif; ?>
  <?php if (!$storageWritable): ?>
    <div class="flash danger">Папка <code><?= h($storageDir) ?></code> недоступна для записи — загрузка шаблонов не сработает. Дайте веб-серверу права на запись в папку <code>cabinet/storage</code>.</div>
  <?php endif; ?>

  <div class="panel panel-pad">
    <div class="tpl-steps">
      <div><span class="step-n">1</span><b>Скачайте шаблон</b><p>Откройте его в Word: это обычный документ с метками вида <code>${program}</code>.</p></div>
      <div><span class="step-n">2</span><b>Оформите как нужно</b><p>Шрифты, поля, таблицы, логотип — любые. Где должны быть данные, впишите метку из справочника ниже.</p></div>
      <div><span class="step-n">3</span><b>Списки — одной строкой</b><p>В таблице оставьте одну строку с метками <code>${l.n}</code>, <code>${l.fio}</code>… — она повторится для каждого слушателя.</p></div>
      <div><span class="step-n">4</span><b>Загрузите .docx</b><p>Документы сразу начнут формироваться по новому шаблону. Стандартный всегда можно вернуть.</p></div>
    </div>
    <div class="tpl-course">
      <label for="preview-course">Курс для проверки шаблонов</label>
      <select id="preview-course">
        <?php foreach ($courses as $c): ?><option value="<?= h($c['id']) ?>"><?= h($c['code'] . ' · ' . $c['program_title']) ?></option><?php endforeach; ?>
      </select>
      <span class="hint">Кнопка «Проверить» заполнит шаблон данными этого курса.</span>
    </div>
  </div>

  <h2 class="section-title">Удостоверения и дипломы</h2>
  <div class="grid-2" style="align-items:start">
    <?php foreach ($docs as $docId => $doc): if ($doc['kind'] !== 'print') continue; $bg = background_path($docId); ?>
    <div class="panel panel-pad doc-card" id="doc-<?= h($docId) ?>">
      <div class="doc-card-head">
        <div><div class="eyebrow">Печать</div><strong class="doc-title"><?= h($doc['title']) ?></strong></div>
        <?= $renderStatus($docId) ?>
      </div>
      <div class="bg-preview">
        <?php if ($bg): ?>
          <img src="<?= h(url_for('/actions/template_file.php?doc=' . urlencode($docId) . '&kind=bg&v=' . filemtime($bg))) ?>" alt="Фон">
        <?php else: ?>
          <div class="bg-empty"><span>Фон не загружен</span><small>документ печатается на белом листе или на готовом бланке</small></div>
        <?php endif; ?>
      </div>
      <div class="doc-row"><span class="muted">Шаблон:</span> <?= $renderTags($docId) ?></div>
      <div class="doc-actions">
        <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/template_file.php?doc=' . urlencode($docId))) ?>">Скачать шаблон</a>
        <?php if (isset($records[$docId])): ?>
          <form method="post" action="<?= h(url_for('/actions/template_save.php')) ?>" onsubmit="return confirm('Вернуть стандартный шаблон?')"><input type="hidden" name="op" value="reset"><input type="hidden" name="doc_id" value="<?= h($docId) ?>"><button class="btn btn-ghost btn-sm" type="submit">Вернуть стандартный</button></form>
        <?php endif; ?>
        <?= $previewForm($docId, ['bg' => '1']) ?>
      </div>
      <?= $uploadForm($docId) ?>
      <div class="form-section" style="font-size:1rem;margin:1.2rem 0 .6rem">Фон под каждой страницей</div>
      <form method="post" enctype="multipart/form-data" action="<?= h(url_for('/actions/template_save.php')) ?>" class="upload-form">
        <input type="hidden" name="op" value="bg_upload"><input type="hidden" name="doc_id" value="<?= h($docId) ?>">
        <label class="file-pick"><input type="file" name="background" accept="image/png,image/jpeg" required onchange="this.closest('form').querySelector('.file-name').textContent=this.files[0]?this.files[0].name:''"><span>Выбрать PNG / JPG</span></label>
        <span class="file-name muted"></span>
        <button class="btn btn-primary btn-sm" type="submit"><?= $bg ? 'Заменить фон' : 'Загрузить фон' ?></button>
      </form>
      <div class="doc-actions" style="margin-top:.6rem">
        <?php if ($bg): ?>
          <form method="post" action="<?= h(url_for('/actions/template_save.php')) ?>" onsubmit="return confirm('Удалить фон?')"><input type="hidden" name="op" value="bg_delete"><input type="hidden" name="doc_id" value="<?= h($docId) ?>"><button class="btn btn-ghost btn-sm" type="submit">Удалить фон</button></form>
        <?php endif; ?>
        <?php if (is_file(sample_background_path($docId))): ?>
          <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/template_file.php?doc=' . urlencode($docId) . '&kind=sample')) ?>">Пример фона</a>
        <?php endif; ?>
      </div>
      <p class="hint">Картинка растягивается на всю страницу (размер страницы задаётся в шаблоне: Макет → Размер). Делайте фон в тех же пропорциях, например А4 альбомный — 297×210 мм. При печати можно выбрать «без фона», чтобы печатать на готовых бланках.</p>
      <?= $renderVariants($docId, true) ?>
    </div>
    <?php endforeach; ?>
  </div>

  <h2 class="section-title">Документы слушателя</h2>
  <p class="muted" style="margin:.2rem 0 .8rem">Слушатель скачивает их на странице заявки с уже подставленными данными, подписывает и загружает скан.</p>
  <div class="grid-2" style="align-items:start">
    <?php foreach ($docs as $docId => $doc): if ($doc['kind'] !== 'listener') continue; ?>
    <div class="panel panel-pad doc-card" id="doc-<?= h($docId) ?>">
      <div class="doc-card-head">
        <div><div class="eyebrow">Для подписи</div><strong class="doc-title"><?= h($doc['title']) ?></strong></div>
        <?= $renderStatus($docId) ?>
      </div>
      <div class="doc-row"><span class="muted">Шаблон:</span> <?= $renderTags($docId) ?></div>
      <div class="doc-actions">
        <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/template_file.php?doc=' . urlencode($docId))) ?>">Скачать шаблон</a>
        <?php if (isset($records[$docId])): ?>
          <form method="post" action="<?= h(url_for('/actions/template_save.php')) ?>" onsubmit="return confirm('Вернуть стандартный шаблон?')"><input type="hidden" name="op" value="reset"><input type="hidden" name="doc_id" value="<?= h($docId) ?>"><button class="btn btn-ghost btn-sm" type="submit">Вернуть стандартный</button></form>
        <?php endif; ?>
        <?= $previewForm($docId) ?>
      </div>
      <?= $uploadForm($docId) ?>
    </div>
    <?php endforeach; ?>
  </div>

  <h2 class="section-title">Отчёты и приказы курса</h2>
  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Документ</th><th>Шаблон</th><th>Метки</th><th style="text-align:right">Действия</th></tr></thead>
      <tbody>
      <?php foreach ($docs as $docId => $doc): if ($doc['kind'] !== 'report') continue; ?>
        <tr id="doc-<?= h($docId) ?>">
          <td class="t-strong"><?= h($doc['title']) ?></td>
          <td><?= $renderStatus($docId) ?></td>
          <td><?= $renderTags($docId) ?></td>
          <td>
            <div class="doc-actions" style="justify-content:flex-end">
              <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/template_file.php?doc=' . urlencode($docId))) ?>">Скачать</a>
              <?= $previewForm($docId) ?>
              <?php if (isset($records[$docId])): ?>
                <form method="post" action="<?= h(url_for('/actions/template_save.php')) ?>" onsubmit="return confirm('Вернуть стандартный шаблон?')"><input type="hidden" name="op" value="reset"><input type="hidden" name="doc_id" value="<?= h($docId) ?>"><button class="btn btn-ghost btn-sm" type="submit">Стандартный</button></form>
              <?php endif; ?>
            </div>
            <div style="margin-top:.5rem"><?= $uploadForm($docId) ?></div>
            <div style="margin-top:.5rem;text-align:left"><?= $renderVariants($docId, false) ?></div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <details class="panel drawer" id="reference">
    <summary>Справочник меток</summary>
    <div class="drawer-body">
      <p class="muted" style="margin-top:0">Метку можно вставить в любом месте документа, в том числе в колонтитулы. Регистр важен: <code>${program}</code>, а не <code>${Program}</code>. Если метки нет в справочнике, на её месте будет пусто.</p>
      <div class="ref-grid">
        <div>
          <div class="ref-head">Данные курса — в любом документе</div>
          <table class="table ref-table"><tbody>
          <?php foreach ($ref['common'] as $key => $desc): ?>
            <tr><td><code>${<?= h($key) ?>}</code></td><td><?= h($desc) ?></td></tr>
          <?php endforeach; ?>
          </tbody></table>
        </div>
        <div>
          <?php foreach ($ref['lists'] as $prefix => [$title, $fields]): ?>
            <div class="ref-head"><?= h($title) ?></div>
            <table class="table ref-table"><tbody>
            <?php foreach ($fields as $key => $desc): ?>
              <tr><td><code>${<?= h($prefix . '.' . $key) ?>}</code></td><td><?= h($desc) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </details>
</div>
<script>
document.querySelectorAll('.preview-form').forEach(function (f) {
  f.addEventListener('submit', function () {
    f.querySelector('[name=course_id]').value = document.getElementById('preview-course').value;
  });
});
</script>
