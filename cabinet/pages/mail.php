<?php
$adminTab = 'mail';
require __DIR__ . '/../views/partials/admin_tabs.php';
$events = mail_events();
$statusLabels = ['sent' => ['отправлено', 'ok'], 'failed' => ['ошибка', 'danger'], 'logged' => ['только в журнале', 'info'], 'sending' => ['отправляется', 'warn']];
$eventLabels = array_map(static function ($e) { return $e[0]; }, $events) + ['password_reset' => 'Восстановление пароля', 'test' => 'Тестовое письмо'];
?>
<div class="space-y">
  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <div class="doc-card-head" style="margin-bottom:.6rem">
        <h3 style="margin:0">Отправка писем</h3>
        <?= $configured ? '<span class="badge ok">SMTP настроен</span>' : '<span class="badge warn">SMTP не настроен</span>' ?>
      </div>
      <?php if ($configured): ?>
        <p class="muted" style="margin:0 0 .8rem">Сервер <span class="mono"><?= h($mailCfg['host'] . ':' . $mailCfg['port']) ?></span><?= $mailCfg['secure'] ? ' (' . h(strtoupper($mailCfg['secure'])) . ')' : '' ?>, отправитель <span class="mono"><?= h($mailCfg['from']) ?></span>.</p>
      <?php else: ?>
        <p class="muted" style="margin:0 0 .8rem">Пока SMTP не настроен, письма не уходят, а только записываются в журнал ниже — так можно проверить тексты и вручную передать ссылку для смены пароля. Чтобы включить отправку, создайте файл <span class="mono">config/config.local.php</span>:</p>
<pre class="code-box">&lt;?php
return [
    'site_url' =&gt; 'https://kabinet.irozk.ru', // адрес сайта для ссылок в письмах
    'mail' =&gt; [
        'host' =&gt; 'smtp.yandex.ru',
        'port' =&gt; 465,              // 465 — SSL, 587 — STARTTLS
        'user' =&gt; 'kabinet@irozk.ru',
        'pass' =&gt; 'пароль приложения',
        'from' =&gt; 'kabinet@irozk.ru',
        'from_name' =&gt; 'ИРО Забайкальского края',
    ],
];</pre>
        <p class="hint">Для Яндекс 360 нужен «пароль приложения» (Яндекс ID → Безопасность → Пароли приложений), обычный пароль почты не подойдёт.</p>
      <?php endif; ?>
      <form method="post" action="<?= h(url_for('/actions/mail_test.php')) ?>" class="num-row" style="margin-top:.6rem">
        <div class="field" style="margin:0;flex:1;min-width:220px"><label for="test-to">Тестовое письмо на адрес</label><input id="test-to" type="email" name="to" value="<?= h($user['email']) ?>" required></div>
        <button class="btn btn-ghost" type="submit">Отправить тест</button>
      </form>
    </div>

    <div class="panel panel-pad">
      <h3 style="margin-top:0">Какие письма отправлять</h3>
      <form method="post" action="<?= h(url_for('/actions/mail_settings.php')) ?>">
        <?php foreach ($events as $id => [$title, $desc]): ?>
          <label class="check mail-event"><input type="checkbox" name="events[<?= h($id) ?>]" value="1" <?= $settings['events'][$id] ? 'checked' : '' ?>><span><b><?= h($title) ?></b><small><?= h($desc) ?></small></span></label>
        <?php endforeach; ?>
        <div class="field" style="max-width:280px;margin-top:.6rem"><label for="remind-days">Напоминать о начале курса и каждой сессии за, дней</label><input id="remind-days" type="number" min="1" max="30" name="remind_days" value="<?= (int)$settings['remind_days'] ?>"></div>
        <p class="hint">Письма о восстановлении пароля отправляются всегда. Слушатель может отключить уведомления в своём профиле. Напоминания проверяются раз в час при открытии любой страницы кабинета; для точного времени можно добавить в планировщик OpenServer команду <span class="mono">php cli/mail_reminders.php</span>.</p>
        <div class="form-actions">
          <button class="btn btn-primary" type="submit">Сохранить</button>
          <button class="btn btn-ghost" type="submit" formaction="<?= h(url_for('/actions/mail_reminders.php')) ?>">Разослать напоминания сейчас</button>
        </div>
      </form>
    </div>
  </div>

  <?php
  $previewMsg = $previewMsg ?? null;
  $previewEvent = $previewEvent ?? 'course_reminder';
  $previewHtml = $previewMsg
      ? mail_html($previewMsg['subject'], $previewMsg['text'], $previewMsg['button'] ?? null)
      : '';
  ?>
  <div class="panel panel-pad">
    <div class="doc-card-head" style="margin-bottom:.8rem">
      <h3 style="margin:0">Превью письма</h3>
      <span class="badge info">как увидит получатель</span>
    </div>
    <form method="get" action="<?= h(url_for('/')) ?>" class="num-row" style="margin-bottom:1rem">
      <input type="hidden" name="page" value="mail">
      <?php if ($mailStatus !== ''): ?><input type="hidden" name="status" value="<?= h($mailStatus) ?>"><?php endif; ?>
      <div class="field" style="margin:0;flex:1;min-width:260px">
        <label for="mail-preview">Шаблон</label>
        <select id="mail-preview" name="preview" onchange="this.form.submit()">
          <?php foreach ($events as $id => [$title]): ?>
            <option value="<?= h($id) ?>" <?= $previewEvent === $id ? 'selected' : '' ?>><?= h($title) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <noscript><button class="btn btn-ghost" type="submit">Показать</button></noscript>
    </form>
    <?php if ($previewMsg): ?>
      <p class="muted" style="margin:0 0 .6rem">Кому: <b><?= h($previewMsg['to_name']) ?></b> &lt;<?= h($previewMsg['to_email']) ?>&gt; · тема: <b><?= h($previewMsg['subject']) ?></b></p>
      <div class="mail-preview-frame"><?= $previewHtml ?></div>
    <?php else: ?>
      <p class="muted">Не удалось собрать пример для этого события.</p>
    <?php endif; ?>
  </div>

  <?php $pg = paginate(list_filter($log, ['to_email', 'to_name', 'subject']), 50); ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head">
      <h3>Журнал писем</h3>
      <div class="segmented segmented-sm">
        <a class="<?= $mailStatus === '' ? 'active' : '' ?>" href="<?= h(url_for('/?page=mail')) ?>">Все (<?= (int)array_sum($counts) ?>)</a>
        <?php foreach ($statusLabels as $st => [$label]): if (empty($counts[$st])) continue; ?>
          <a class="<?= $mailStatus === $st ? 'active' : '' ?>" href="<?= h(url_for('/?page=mail&status=' . $st)) ?>"><?= h($label) ?> (<?= (int)$counts[$st] ?>)</a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="list-head">
      <?php if (count($log) >= MAIL_LOG_SHOWN): ?><span class="muted">Показаны последние <?= MAIL_LOG_SHOWN ?> писем</span><?php endif; ?>
      <?php $searchHint = 'Email, имя или тема'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table mail-table">
      <thead><tr><th>Когда</th><th>Кому</th><th>Письмо</th><th>Статус</th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $m): [$stLabel, $stTone] = $statusLabels[$m['status']] ?? [$m['status'], '']; ?>
        <tr>
          <td class="nowrap"><?= h(date('d.m.Y H:i', strtotime($m['created_at']))) ?></td>
          <td><div class="t-strong"><?= h($m['to_name'] ?: $m['to_email']) ?></div><div class="muted" style="font-size:.84rem"><?= h($m['to_email']) ?></div></td>
          <td>
            <div class="muted" style="font-size:.8rem"><?= h($eventLabels[$m['event']] ?? $m['event']) ?></div>
            <details><summary class="t-strong"><?= h($m['subject']) ?></summary><div class="mail-body"><?= nl2br(h($m['body'])) ?></div></details>
          </td>
          <td><span class="badge <?= h($stTone) ?>"><?= h($stLabel) ?></span><?php if ($m['error']): ?><div class="muted" style="font-size:.8rem;max-width:260px"><?= h($m['error']) ?></div><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="4" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Писем пока не было.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
