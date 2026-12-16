<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <a class="brand" href="<?= h(url_for('/')) ?>">
          <span class="brand-mark">ИРО</span>
          <span class="brand-text"><small>Забайкальский край</small><strong>Кабинет курсов</strong></span>
        </a>
        <p>Курсы повышения квалификации и профессиональной переподготовки ГУ ДПО «Институт развития образования Забайкальского края»: заявки, расписание и документы — в одном кабинете.</p>
      </div>
      <div>
        <h4>Разделы</h4>
        <ul>
          <li><a href="<?= h(url_for('/?page=open-courses')) ?>">Поиск курсов</a></li>
          <li><a href="<?= h(url_for('/?page=schedule-plan')) ?>">План-график на год</a></li>
          <?php if (empty($user)): ?>
            <li><a href="<?= h(url_for('/?page=login')) ?>">Вход</a></li>
            <li><a href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a></li>
            <li><a href="<?= h(url_for('/?page=org-access')) ?>">Доступ для школ и детских садов</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="footer-contacts">
        <h4>Мы на связи</h4>
        <ul>
          <li><a href="tel:+73022419321">8 (3022) 41-93-21</a></li>
          <li><a href="mailto:cit@iro75.ru">cit@iro75.ru</a></li>
          <li><a href="https://irozk.ru" target="_blank" rel="noopener">irozk.ru</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">© ИРО Забайкальского края, <?= date('Y') ?></div>
  </div>
</footer>
<?php require __DIR__ . '/scripts.php'; ?>
