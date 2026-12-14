## 1.1 Домен

Каркас Laravel 10 кладём в `C:\OSPanel\home\exam.local\`.

Файл `C:\OSPanel\home\exam.local\.osp\project.ini`:

```ini
[exam.local]
http_engine = Apache
php_engine  = PHP-8.1
web_root    = {base_dir}\public
```

`web_root` обязателен: Laravel запускается из `public`, а не из корня проекта.
Если ошибиться, сайт откроется, но без стилей (404 на `/css/...`).

Перезапустить OpenServer. Открыть `http://exam.local` — должна быть ошибка
подключения к базе, это нормально: `.env` ещё не настроен.

## 1.2 База

phpMyAdmin → «Создать базу» → имя `exam`, сравнение `utf8mb4_unicode_ci`.
Выбрать базу → «Импорт» → файл `.sql` → «Вперёд».

Проверка: в базе 4–5 таблиц. У нас: `users`, `courses`, `statuses`,
`applications`, `reviews`.

## 1.3 `.env`

```ini
APP_NAME="Портал"
APP_URL=http://exam.local
APP_KEY=

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=exam
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=sync

SITE_PRESET=v5-2026
```

Дома на OSPanel 6 `DB_HOST` — `127.0.1.30`. На экзамене обычно `127.0.0.1`.

## 1.4 Консоль

Открыть терминал в папке проекта:

```powershell
php artisan key:generate
php artisan config:clear
```

`key:generate` — если `APP_KEY` пустой. Без него Laravel выдаст
«No application encryption key has been specified».

`config:clear` — после **каждой** правки `.env` или `config/*.php`.
Laravel кэширует конфиг, и без очистки правки «не видны».

## 1.5 Удалить миграции каркаса

В `database/migrations/` лежат четыре файла:

```
0001_01_01_000000_create_users_table.php
0001_01_01_000001_create_cache_table.php
0001_01_01_000002_create_jobs_table.php
2014_10_12_100000_create_password_resets_table.php
```

Удалить их. Причина: таблица `users` уже есть в дампе, и `migrate` упадёт
с «table already exists». Свою миграцию для доработки схемы напишем отдельно.
