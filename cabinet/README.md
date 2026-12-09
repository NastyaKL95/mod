# Кабинет комплектования (PHP / OpenServer)

PHP-сайт для ГУ ДПО «ИРО Забайкальского края»: заявки слушателей, подтверждение руководителем, расписание, отчёты DOCX и печать удостоверений.

## Установка на OpenServer

1. Скопируйте папку `cabinet` в домены OpenServer (например `OpenServer/domains/cabinet` или `localhost/cabinet`).
2. Запустите OpenServer (Apache + MySQL).
3. При необходимости поправьте пароль MySQL в `config/config.php` (`db.pass`).
4. Откройте в браузере: **http://cabinet/install.php** (или `http://localhost/cabinet/install.php`).
5. После установки зайдите на **http://cabinet/** .

### Демо-вход (пароль `demo1234`)

| Роль | Email |
|------|-------|
| Руководитель | manager@iro.demo |
| Слушатель | listener@iro.demo |
| Преподаватель | teacher@iro.demo |
| Печать | printer@iro.demo |

## Возможности

- роли: слушатель, руководитель, преподаватель, сотрудник печати;
- карточка курса: Курс / Группы / Слушатели / Расписание / Отчёты;
- заявление и договор;
- выгрузка отчётов DOCX;
- дизайн в стиле синего SaaS-дашборда.

## Требования

- PHP 8.1+ (типы `match`, `str_contains`)
- MySQL 5.7+ / MariaDB 10.3+ (JSON-поля)
- расширения: `pdo_mysql`, `json`, `mbstring`, `zip`
