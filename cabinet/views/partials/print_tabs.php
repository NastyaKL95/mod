<?php
$printTabs = ['print' => 'Печать по курсам', 'registry' => 'Реестр документов', 'frdo' => 'ФРДО'];
if (can_oversee($user)) {
    $printTabs['numbering'] = 'Нумерация';
}
?>
<div class="segmented">
  <?php foreach ($printTabs as $id => $label): ?>
    <a class="<?= ($active ?? '') === '/?page=' . $id ? 'active' : '' ?>" href="<?= h(url_for('/?page=' . $id)) ?>"><?= h($label) ?></a>
  <?php endforeach; ?>
</div>
