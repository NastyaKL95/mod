# mod

Архивы Moodle-плагинов и PHP-кабинет комплектования курсов для OpenServer.

## Кабинет (PHP)

Рабочий сайт: [`cabinet/`](./cabinet) — заявки, расписание, отчёты DOCX, печать удостоверений.

Установка: откройте `cabinet/install.php` в OpenServer (нужны Apache + MySQL) и создайте администратора. Тестовые данные загружаются отдельно: `php cabinet/seed.php` (с `--big` — большой объём для проверки длинных списков). Подробности в `cabinet/README.md`.

## Moodle-плагины

ZIP-архивы `userstatement`, `usercontract`, `edudocuments` — источник форм заявления/договора.
