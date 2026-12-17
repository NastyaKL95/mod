<?php
$adminTab = 'moodle';
require __DIR__ . '/../views/partials/admin_tabs.php';
$functions = moodle_required_functions();
$ssoOn = $moodleCfg['sso'] === 'userkey';
?>
<div class="space-y">
  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <div class="doc-card-head" style="margin-bottom:.6rem">
        <h3 style="margin:0">Подключение</h3>
        <?= $configured ? '<span class="badge ok">настроено</span>' : '<span class="badge warn">не настроено</span>' ?>
      </div>
      <?php if ($configured): ?>
        <p class="muted" style="margin:0 0 .4rem">Сайт <a class="link mono" target="_blank" rel="noopener" href="<?= h($moodleCfg['url']) ?>"><?= h($moodleCfg['url']) ?></a></p>
        <ul class="muted" style="margin:0 0 .8rem;padding-left:1.1rem">
          <li>новые учётные записи: способ входа <span class="mono"><?= h($moodleCfg['user_auth']) ?></span><?= $moodleCfg['user_auth'] === 'manual' && $moodleCfg['send_password'] ? ', пароль Moodle отправит слушателю письмом' : '' ?>;</li>
          <li>роль при зачислении: ID <?= (int)$moodleCfg['student_role_id'] ?> (обычно 5 — «Студент»);</li>
          <li>вход без второго пароля: <?= $ssoOn ? '<b>включён</b> (плагин auth_userkey)' : 'выключен — кнопка ведёт на курс, слушатель входит своим логином Moodle' ?>.</li>
        </ul>
        <form method="post" action="<?= h(url_for('/actions/moodle_test.php')) ?>">
          <button class="btn btn-primary" type="submit">Проверить подключение</button>
        </form>
        <?php if ($check): ?>
          <?php if (!empty($check['ok'])): ?>
            <div class="flash <?= $check['missing'] || $check['sso_missing'] ? 'warn' : 'ok' ?>" style="margin-top:.8rem"><div style="min-width:0;overflow-wrap:anywhere">
              <b><?= h($check['sitename']) ?></b> · Moodle <?= h($check['release']) ?> · пользователь сервиса <span class="mono"><?= h($check['username']) ?></span>
              <?php if ($check['missing']): ?><div style="margin-top:.4rem">Добавьте во внешний сервис функции: <span class="mono"><?= h(implode(', ', $check['missing'])) ?></span></div><?php endif; ?>
              <?php if ($check['sso_missing']): ?><div style="margin-top:.4rem">Для входа без пароля добавьте функцию <span class="mono"><?= h(moodle_sso_function()) ?></span> (плагин auth_userkey).</div><?php endif; ?>
              <?php if (!$check['missing'] && !$check['sso_missing']): ?><div style="margin-top:.4rem">Все нужные функции доступны.</div><?php endif; ?>
            </div></div>
          <?php else: ?>
            <div class="flash danger" style="margin-top:.8rem"><?= h($check['error'] ?? 'Ошибка') ?></div>
          <?php endif; ?>
        <?php endif; ?>
      <?php else: ?>
        <p class="muted" style="margin:0 0 .8rem">Укажите адрес Moodle и токен веб-сервиса в файле <span class="mono">config/config.local.php</span>:</p>
<pre class="code-box">&lt;?php
return [
    'moodle' =&gt; [
        'url' =&gt; 'https://do.irozk.ru',   // адрес Moodle без / в конце
        'token' =&gt; 'токен веб-сервиса',
        'student_role_id' =&gt; 5,           // роль «Студент»
        'sso' =&gt; 'none',                  // 'userkey' — вход без пароля (плагин auth_userkey)
    ],
];</pre>
      <?php endif; ?>
      <p style="margin:.9rem 0 0"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/manager_guide.php')) ?>">Скачать инструкцию для руководителя (Word)</a>
        <span class="hint" style="display:block;margin-top:.35rem">Заявки, зачисление, расписание, документы и работа со связкой Moodle.</span></p>
    </div>

    <div class="panel panel-pad">
      <h3 style="margin-top:0">Как настроить Moodle 4.5</h3>
      <ol style="margin:0;padding-left:1.2rem;line-height:1.55">
        <li>Администрирование → Сервер → Веб-службы → Обзор: включить <b>веб-службы</b> и протокол <b>REST</b>.</li>
        <li>Создать пользователя, например <span class="mono">kabinet_ws</span>, и системную роль с правами <span class="mono">webservice/rest:use</span>, <span class="mono">moodle/user:create</span>, <span class="mono">moodle/user:viewdetails</span>, <span class="mono">moodle/user:viewalldetails</span>, <span class="mono">enrol/manual:enrol</span>, <span class="mono">moodle/course:managegroups</span>, <span class="mono">moodle/grade:viewall</span>, <span class="mono">report/completion:view</span>, <span class="mono">moodle/course:view</span>; назначить её этому пользователю.</li>
        <li>Веб-службы → Внешние службы → <b>Добавить</b> службу «Кабинет комплектования», отметить «Только авторизованные пользователи», добавить в неё функции из списка ниже и пользователя <span class="mono">kabinet_ws</span>.</li>
        <li>Веб-службы → Управление ключами → создать <b>токен</b> для <span class="mono">kabinet_ws</span> и этой службы; вписать его в <span class="mono">config.local.php</span>.</li>
        <li>В курсах Moodle должен быть включён способ записи <b>«Зачисление вручную»</b> (по умолчанию включён). Чтобы кабинет видел, что курс пройден, включите в курсе отслеживание выполнения и задайте условия завершения.</li>
        <li><b>Вход без пароля</b>: установить плагин <a class="link" target="_blank" rel="noopener" href="https://moodle.org/plugins/auth_userkey">auth_userkey</a>, включить его в «Плагины → Аутентификация», поле сопоставления — <b>email</b>; добавить функцию <span class="mono"><?= h(moodle_sso_function()) ?></span> в службу и поставить <span class="mono">'sso' =&gt; 'userkey'</span>. Новые слушатели тогда создаются со способом входа userkey.</li>
      </ol>
    </div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Функции внешней службы</h3><span class="hint">Добавьте их в службу Moodle</span></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Функция</th><th>Зачем</th></tr></thead>
      <tbody>
        <?php foreach ($functions as $fn => $why): ?>
          <tr><td class="mono"><?= h($fn) ?></td><td><?= h($why) ?><?php if ($check && !empty($check['ok']) && in_array($fn, $check['missing'], true)): ?> <span class="badge danger">нет в службе</span><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <tr><td class="mono"><?= h(moodle_sso_function()) ?></td><td>вход без второго пароля (только с плагином auth_userkey)</td></tr>
      </tbody>
    </table></div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Курсы, связанные с Moodle</h3><span class="hint">ID курса Moodle задаётся в карточке курса</span></div>
    <?php if ($linked): ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Курс</th><th>Статус</th><th class="num">ID в Moodle</th><th class="num">С доступом</th><th class="num">Ошибок</th></tr></thead>
      <tbody>
      <?php foreach ($linked as $c): ?>
        <tr>
          <td><a class="t-code" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=listeners')) ?>"><?= h($c['code']) ?></a> <?= h($c['program_title']) ?></td>
          <td><?= h($c['status']) ?></td>
          <td class="num"><?php if ($configured): ?><a class="link" target="_blank" rel="noopener" href="<?= h(moodle_course_url((int)$c['moodle_course_id'])) ?>"><?= (int)$c['moodle_course_id'] ?></a><?php else: ?><?= (int)$c['moodle_course_id'] ?><?php endif; ?></td>
          <td class="num"><?= (int)$c['active_cnt'] ?></td>
          <td class="num"><?= (int)$c['error_cnt'] ? '<span class="badge danger">' . (int)$c['error_cnt'] . '</span>' : '0' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php else: ?><div class="panel-pad empty">Пока ни один курс не связан с Moodle</div><?php endif; ?>
  </div>

  <?php if ($errors): ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Ошибки синхронизации</h3><span class="hint">Исчезают после успешной повторной синхронизации</span></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Слушатель</th><th>Курс</th><th>Когда</th><th>Ошибка</th></tr></thead>
      <tbody>
      <?php foreach ($errors as $e): ?>
        <tr>
          <td><a class="link" href="<?= h(url_for('/?page=application&id=' . urlencode($e['id']))) ?>"><?= h($e['full_name']) ?></a></td>
          <td><a class="t-code" href="<?= h(url_for('/?page=course&id=' . urlencode($e['course_id']) . '&tab=listeners')) ?>"><?= h($e['course_code']) ?></a></td>
          <td style="white-space:nowrap"><?= h($e['moodle_synced_at'] ? date('d.m.Y H:i', strtotime((string)$e['moodle_synced_at'])) : '—') ?></td>
          <td><?= h($e['moodle_error']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
  <?php endif; ?>
</div>
