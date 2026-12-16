<?php /** @var array $steps */ ?>
<ol class="steps">
  <?php foreach ($steps as [$label, $state, $hint]): ?>
    <li class="step <?= h($state) ?>">
      <span class="step-dot"><?= $state === 'done' ? '✓' : ($state === 'fail' ? '!' : '') ?></span>
      <span class="step-label"><?= h($label) ?></span>
      <?php if ($hint !== ''): ?><span class="step-hint"><?= h($hint) ?></span><?php endif; ?>
    </li>
  <?php endforeach; ?>
</ol>
