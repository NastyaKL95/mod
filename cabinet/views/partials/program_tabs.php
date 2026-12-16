<?php
$programTabs = ['program' => 'Программа', 'topics' => 'Темы', 'utp' => 'УТП'];
?>
<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem">
  <div class="tabs" style="margin:0">
    <?php foreach ($programTabs as $key => $label): ?>
      <a class="tab <?= $tab === $key ? 'active' : '' ?>" href="<?= h(url_for('/?page=program&id=' . urlencode($program['id']) . '&tab=' . $key)) ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
  </div>
  <a class="link" href="<?= h(url_for('/?page=programs')) ?>">← вернуться к общему списку</a>
</div>
