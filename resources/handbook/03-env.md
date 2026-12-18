> **На тренировочной площадке** `practice.local` шаги 1.1–1.4 уже сделаны:
> домен `http://practice.local`, база `practice` с дампом, `.env` с ключом
> (`DB_HOST=127.0.1.30`). Из этой части выполняешь только два действия:
> 1. **1.5 — удалить миграцию users**;
> 2. дописать в `.env` строку `SITE_PRESET=v5-2026` (в чистом каркасе её нет —
>    это наша настройка из главы про `config/site.php`; без неё конфиг возьмёт
>    `v5-2026` по умолчанию, но с явной строкой понятнее, какой пресет выбран).
>    После правки `.env` — `php artisan config:clear`.
>
> Остальное описание — для экзамена, где всё начинается с нуля
> (`exam.local`, база `exam`).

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

Файл `.env` лежит в корне проекта (`C:\OSPanel\home\exam.local\.env`; на
площадке — `C:\OSPanel\home\practice.local\.env`). Открой его Блокнотом или
VS Code и приведи к виду:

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

## 1.5 Удалить миграцию users

В Laravel 10 в `database/migrations/` (папка в корне проекта) лежат четыре файла:

```
2014_10_12_000000_create_users_table.php          ← удалить
2014_10_12_100000_create_password_reset_tokens_table.php
2019_08_19_000000_create_failed_jobs_table.php
2019_12_14_000001_create_personal_access_tokens_table.php
```

Удалить нужно **первый** — `create_users_table`. Таблица `users` уже есть в дампе,
и `migrate` упадёт с «table already exists». Остальные три не мешают: это служебные
таблицы Laravel, их можно оставить.

Удалить файл можно в проводнике или командой из папки проекта:

```powershell
del database\migrations\2014_10_12_000000_create_users_table.php
```

Если сомневаешься в имени файла — смотри не на дату, а на `*create_users_table.php`.
