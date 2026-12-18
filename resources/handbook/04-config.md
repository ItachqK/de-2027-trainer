Открыть дамп в phpMyAdmin и выписать: имена таблиц, колонку логина, колонку
пароля, ФИО, телефон, почту, роль, внешние ключи заявки, поле статуса.

Дальше — файл `config/site.php`. В чистом Laravel 10 такого файла нет: это наш
файл, создай его в папке `config` (`notepad config\site.php` из папки проекта —
Блокнот спросит «Создать файл?», нажми «Да»). В `practice.local` он уже лежит
(пресет `v5-2026` и заглушка `custom`) — открой и сверь.

```php
<?php

$presets = [

    'v5-2026' => [
        'user' => [
            'table' => 'users',
            'key' => 'id',
            'login' => 'login',
            'password' => 'password',
            'name' => 'fullName',
            'phone' => 'phone',
            'email' => 'e_mail',
            'role' => 'role',
            'admin' => 'admin',
            'timestamps' => false,
            'extra' => [],
        ],

        'catalog' => ['table' => 'courses', 'key' => 'id', 'title' => 'nameCourse'],
        'status' => ['table' => 'statuses', 'key' => 'id', 'title' => 'nameStatus'],

        'application' => [
            'table' => 'applications',
            'key' => 'id',
            'user_fk' => 'id_user',
            'catalog_fk' => 'id_course',
            'date' => 'startDate',
            'payment' => 'payMethod',
            'status_fk' => 'id_status',
            'comment' => null,
            'timestamps' => false,
            'extra' => [],
        ],

        'payments' => ['наличными', 'банковской картой'],

        'review' => [
            'table' => 'reviews',
            'application_fk' => 'id_application',
            'text' => 'textReview',
            'date' => 'dateReview',
            'max' => 255,
        ],

        'admin' => [
            'login' => 'Admin26',
            'password' => 'Demo20',
            'name' => 'Администратор портала',
            'phone' => '8(343)200-18-14',
            'email' => 'admin@example.ru',
        ],

        'labels' => [
            'catalog' => 'Курс',
            'date' => 'Дата начала',
            'application' => 'Заявка',
            'application_plural' => 'Заявки',
        ],
    ],

    // Второй вариант добавляется копией массива с другими именами.
    'custom' => [ /* ... */ ],
];

$preset = env('SITE_PRESET', 'v5-2026');

return array_merge(
    ['preset' => $preset, 'presets' => array_keys($presets)],
    $presets[$preset] ?? $presets['v5-2026']
);
```

**Разбор полей:**

| Ключ | Зачем |
|---|---|
| `table`, `key` | какую таблицу читать и по какой колонке искать |
| `login`, `password` | по каким колонкам входить |
| `admin` | значение роли, которое считается админом (`'admin'` или `1`) |
| `timestamps` | есть ли `created_at`/`updated_at`; в этих дампах их нет |
| `extra` | доп. обязательные поля варианта (паспорт, дата рождения, время) |
| `payments` | допустимые способы оплаты — из них строится `select` и правило `in:` |
| `review` | `null`, если таблицы отзывов в дампе нет |

> **На экзамене.** `config/site.php` — не требование КИМ, а учебная конвенция.
> Можно написать имена полей прямо в моделях и контроллерах или сделать один
> простой массив без пресетов и без `SITE_PRESET` в `.env`. С конфигом удобнее:
> при замене дампа правится один файл.

**Если ошибёшься в имени поля** — Laravel скажет `Unknown column 'fullname'`
при первом же запросе. Это лечится сверкой с phpMyAdmin.

Проверка:

```powershell
php artisan config:clear
php artisan tinker
>>> config('site.user.name')
=> "fullName"
```
