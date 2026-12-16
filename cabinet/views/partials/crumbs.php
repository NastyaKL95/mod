<nav class="crumbs" aria-label="Навигация">
  <a href="<?= h(url_for('/')) ?>" aria-label="Главная">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3 2 11h3v9h6v-6h2v6h6v-9h3z"/></svg>
  </a>
  <?php foreach (($crumbs ?? []) as [$href, $label]): ?>
    <span class="sep">›</span>
    <?php if ($href): ?><a href="<?= h(url_for($href)) ?>" style="font-weight:600"><?= h($label) ?></a><?php else: ?><span class="current"><?= h($label) ?></span><?php endif; ?>
  <?php endforeach; ?>
</nav>
