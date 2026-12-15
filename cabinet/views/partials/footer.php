<footer class="site-footer">
  <svg class="wave" viewBox="0 0 1440 40" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0,24 C180,4 360,4 540,18 C720,32 900,40 1080,26 C1260,12 1350,10 1440,16 L1440,40 L0,40 Z" fill="#34504a"/>
  </svg>
  <div class="container">
    <div class="footer-cta">
      <div>
        <strong>Курсы повышения квалификации и переподготовки</strong>
        <p>Заявки, расписание и документы — в одном кабинете.</p>
      </div>
      <a class="btn btn-ghost" href="https://irozk.ru" target="_blank" rel="noopener">Сайт института</a>
    </div>
    <div class="footer-grid">
      <div>
        <h4>ГУ ДПО «Институт развития образования Забайкальского края»</h4>
        <ul>
          <li><a href="<?= h(url_for('/')) ?>">Главная</a></li>
          <?php if (empty($user)): ?>
            <li><a href="<?= h(url_for('/?page=login')) ?>">Вход</a></li>
            <li><a href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-contacts">
        <h4>Мы на связи</h4>
        <div><b>Телефон:</b> 8 (3022) 41-93-21</div>
        <div><b>Email:</b> <a href="mailto:cit@iro75.ru">cit@iro75.ru</a></div>
        <div><b>Сайт:</b> <a href="https://irozk.ru" target="_blank" rel="noopener">irozk.ru</a></div>
      </div>
    </div>
    <div class="footer-bottom">© ИРО Забайкальского края, <?= date('Y') ?></div>
  </div>
</footer>
<script src="<?= h(url_for('/assets/js/masks.js')) ?>" defer></script>
<script src="<?= h(url_for('/assets/js/dict_msel.js')) ?>" defer></script>
<script src="<?= h(url_for('/assets/js/org_combo.js')) ?>" defer></script>
<script src="<?= h(url_for('/assets/js/state_task.js')) ?>" defer></script>
