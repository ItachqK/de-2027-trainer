Порядок действий на экзамене (4 часа). Стек: OpenServer 5, Laravel 10, PHP 8.1, MySQL, AdminLTE 3.

Это шпаргалка на экзаменационный день: что делать по порядку и сколько на это
времени. Подробные шаги с полным кодом и путями файлов — в `УЧЕБНИК.md`
(главы 01–14) и `ADMINLTE-LARAVEL.md` (перенос AdminLTE).

---

## Что выдают и что из этого следует

| Выдают | Что с этим делать |
|---|---|
| Каркас Laravel 10 с `vendor` | развернуть в папке домена |
| SQL-дамп варианта | импортировать в MySQL |
| AdminLTE 3.1 (zip) | распаковать в `public/adminlte` |
| Задание в docx/pdf | выписать: тему, логин/пароль админа, статусы |

Готовых страниц проекта в каркасе **нет** — только служебные (`welcome.blade.php`,
страницы ошибок). Кабинет, форму заявки и админку пишешь сам.

---

## Шаг 1. Домен

1. Папка: `C:\OSPanel\home\<домен>\` — распаковать туда каркас.
2. `C:\OSPanel\home\<домен>\.osp\project.ini`:

```ini
[exam.local]
http_engine = Apache
php_engine  = PHP-8.1
web_root    = {base_dir}\public
```

3. Перезапустить OpenServer. Проверка: `http://exam.local` открывается (пусть с ошибкой БД).

> На экзамене домен обычно задан — тогда `.osp` уже есть, шаг пропускается.

---

## Шаг 2. База

1. phpMyAdmin → «Создать базу»: имя `exam`, сравнение `utf8mb4_unicode_ci`.
2. Выбрать базу → «Импорт» → файл `.sql` → «Вперёд».
3. Проверить: 4–5 таблиц (`users`, каталог, `statuses`, заявки, возможно `reviews`).

**Не создавай таблицы руками** — они уже в дампе. Задача модуля 3 — доработать схему, а не построить её заново.

---

## Шаг 3. `.env`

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

Дома на OSPanel 6 `DB_HOST` — `127.0.1.30`. На экзамене — `127.0.0.1`.

---

## Шаг 4. Консоль: ровно четыре команды

```powershell
php artisan key:generate     # если APP_KEY пустой
php artisan config:clear     # после каждой правки .env или config
php artisan site:prepare     # починка дампа + админ (наша команда)
php artisan route:list       # проверка маршрутов
```

Больше ничего не нужно: `composer install` не требуется (vendor выдан), `npm` не нужен
(AdminLTE — статические файлы), `php artisan serve` на экзамене не нужен (домен OpenServer).

---

## Шаг 5. Убрать миграцию users

В `database/migrations/` в Laravel 10 лежат:

```
2014_10_12_000000_create_users_table.php          ← удалить
2014_10_12_100000_create_password_reset_tokens_table.php
2019_08_19_000000_create_failed_jobs_table.php
2019_12_14_000001_create_personal_access_tokens_table.php
```

Удалить только `*create_users_table.php`. Иначе `php artisan migrate` попытается создать
свою `users` и упадёт на существующей из дампа. Остальные три — служебные, они не мешают.

---

## Шаг 6. `config/site.php` — имена полей дампа

Единственное место, где написаны «неудобные» имена:

```php
'user' => [
    'table' => 'users', 'key' => 'id',
    'login' => 'login', 'password' => 'password',
    'name' => 'fullName', 'phone' => 'phone', 'email' => 'e_mail',
    'role' => 'role', 'admin' => 'admin',
    'timestamps' => false, 'extra' => [],
],
'catalog' => ['table' => 'courses', 'key' => 'id', 'title' => 'nameCourse'],
'status' => ['table' => 'statuses', 'key' => 'id', 'title' => 'nameStatus'],
'application' => [
    'table' => 'applications', 'key' => 'id',
    'user_fk' => 'id_user', 'catalog_fk' => 'id_course',
    'date' => 'startDate', 'payment' => 'payMethod',
    'status_fk' => 'id_status', 'comment' => null,
    'timestamps' => false, 'extra' => [],
],
'payments' => ['наличными', 'банковской картой'],
'review' => ['table' => 'reviews', 'application_fk' => 'id_application',
             'text' => 'textReview', 'date' => 'dateReview', 'max' => 255],
'admin' => ['login' => 'Admin26', 'password' => 'Demo20', ...],
'labels' => ['catalog' => 'Курс', 'date' => 'Дата начала',
             'application' => 'Заявка', 'application_plural' => 'Заявки'],
```

Сверить с дампом в phpMyAdmin: каждое имя должно существовать. Ошибка в одном поле —
и падает `site:prepare` или регистрация.

---

## Шаг 7. `php artisan site:prepare`

Команда `app/Console/Commands/PrepareSite.php` делает три вещи, которые задание требует отдельно:

| Проблема в дампе | Исправление |
|---|---|
| `phone INT` — номер не влезает | `ALTER ... VARCHAR(20)` |
| `e_mail varchar(15)` — почта обрезается | `VARCHAR(120)` |
| `reviews` без PK | `AUTO_INCREMENT PRIMARY KEY` |
| админа нет | `INSERT` логина и хеша из задания |

Печатает реальные доступы: `Вход: Admin26 / Demo20`.

> Оформить как миграцию тоже можно и даже лучше для эксперта: `make:migration improve_dump_schema`
> + `DB::statement("ALTER TABLE ...")`. `->change()` в Laravel 10 требует doctrine/dbal, которого нет.

---

## Шаг 8. Модели

Пять файлов, каждый 20–40 строк:

- `User` — таблица и ключ из конфига, `$casts = ['password' => 'hashed']`, `isAdmin()`, `applications()`;
- `Application` — `belongsTo(User, 'id_user')`, `catalog()`, `status()`, `review()`,
  `nextStatus()`, `canReview()`, `catalogTitle()`, `dateValue()`, `paymentValue()`, `statusTitle()`;
- `Catalog`, `Status` — по 15 строк, таблица из конфига;
- `Review` — текст и дата из конфига.

Проверка в tinker:

```php
Application::with(['user','catalog','status'])->first()
```

Все три связи должны отдаться. Если `user` — `null`, забыт второй аргумент `belongsTo`.

---

## Шаг 9. Маршруты и middleware

```php
Route::get('/', fn () => redirect()->route(auth()->check()
    ? (auth()->user()->isAdmin() ? 'admin.index' : 'applications.index')
    : 'login'))->name('home');

Route::middleware('guest')->group(...login, register...);
Route::post('/logout', ...)->middleware('auth');
Route::middleware('auth')->group(...applications...);
Route::middleware(['auth','admin'])->prefix('admin')->name('admin.')->group(...);
```

Алиас `admin` — в `app/Http/Kernel.php` (Laravel 10, **не** в `bootstrap/app.php`):

```php
'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
```

---

## Шаг 10. Контроллеры

| Файл | Что внутри |
|---|---|
| `AuthController` | правила логина (латиница+цифры от 6, пароль от 8), уникальность, `Auth::attempt` по колонке из конфига, выход |
| `ApplicationController` | только свои заявки, список каталога, валидация (дата не в прошлом, оплата из конфига), сохранение |
| `AdminController` | счётчики, фильтр по статусу, поиск по ФИО/логину, сортировка, смена статуса только вперёд |
| `ReviewController` | проверка владельца, статус не «первый», один отзыв |

Главная ловушка админки — разрешить прыжок через статус:

```php
$next = $application->nextStatus();
if ($next === null || (int) $next->getKey() !== (int) $request->integer('status')) {
    return back()->withErrors(['status' => 'Статус меняется только вперёд.']);
}
```

---

## Шаг 11. Вьюхи: порядок написания

Все виды лежат в `resources\views\`. Папки создаются один раз (из папки проекта):
`mkdir resources\views\layouts`, `mkdir resources\views\auth`,
`mkdir resources\views\applications`, `mkdir resources\views\admin`.

1. `layouts/app.blade.php` — каркас AdminLTE (см. шаг 12).
2. `auth/login.blade.php`, `auth/register.blade.php` — вёрстка из AdminLTE
   (`pages/examples/login.html`, `register.html` в архиве), переделанная под
   Laravel: `route()`, `@csrf`, `name`, `old()`, `@error`, `asset()`. Готовый
   код и разбор «было → стало» — в главе 08 учебника.
3. `applications/index.blade.php` — кабинет: слайдер, список заявок, форма отзыва.
4. `applications/create.blade.php` — форма: `select` каталога, `input type=date`, `select` оплаты.
5. `admin/dashboard.blade.php` — счётчики.
6. `admin/applications.blade.php` — таблица, фильтр, поиск, сортировка, пагинация.

---

## Шаг 12. AdminLTE и «пользователь без сайдбара»

1. Распаковать в `public/adminlte`: `dist/css`, `dist/js`, `plugins/jquery`,
   `plugins/bootstrap`, `plugins/fontawesome-free`, `plugins/toastr`.
   (В `practice.local` эта папка уже заполнена — шаг пропускается.)
2. Каркас — файл `resources/views/layouts/app.blade.php` (полный код — в главе 12):

```blade
<body class="hold-transition layout-fixed {{ auth()->user()->isAdmin() ? 'sidebar-mini' : 'user-area' }}">
<div class="wrapper">
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">…</nav>

  @if (auth()->user()->isAdmin())
    <aside class="main-sidebar sidebar-dark-primary elevation-4">…</aside>
  @endif

  <div class="content-wrapper">
    <section class="content-header"><h1>@yield('heading')</h1></section>
    <section class="content"><div class="container-fluid">@yield('content')</div></section>
  </div>
</div>
<script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
```

3. Пользователю сайдбар не рендерится, ссылки — в шапке. CSS:

```css
body.user-area .content-wrapper,
body.user-area .main-footer { margin-left: 0 !important; }

body.user-area .main-header { border-bottom: 2px solid #8a3b2f; }
body.user-area .btn-primary { background-color: #8a3b2f; border-color: #8a3b2f; }
body.user-area .btn-primary:hover { background-color: #6f2e24; border-color: #6f2e24; }
```

4. На телефоне кнопки и поля не ниже 44 px.

---

## Шаг 13. Слайдер (обязателен, Модуль 2 п. 3)

Требование: 4 **одинаковых по размеру** изображения, автопереключение раз в 3 секунды,
вперёд/назад, вписано в дизайн.

```blade
<div id="cabinetSlider" class="carousel slide cabinet-slider mb-4"
     data-ride="carousel" data-interval="3000">
  <ol class="carousel-indicators">
    @for ($i = 0; $i < 4; $i++)
      <li data-target="#cabinetSlider" data-slide-to="{{ $i }}" @class(['active' => $i === 0])></li>
    @endfor
  </ol>

  <div class="carousel-inner">
    @for ($i = 1; $i <= 4; $i++)
      <div class="carousel-item @if ($i === 1) active @endif">
        <img src="{{ asset("img/slides/slide-{$i}.png") }}"
             class="d-block w-100 cabinet-slide" alt="Слайд {{ $i }} из 4">
      </div>
    @endfor
  </div>

  <a class="carousel-control-prev" href="#cabinetSlider" role="button" data-slide="prev">
    <span class="carousel-control-prev-icon"></span><span class="sr-only">Назад</span>
  </a>
  <a class="carousel-control-next" href="#cabinetSlider" role="button" data-slide="next">
    <span class="carousel-control-next-icon"></span><span class="sr-only">Вперёд</span>
  </a>
</div>
```

Слайды: 4 PNG 1600×560, по 30–36 КБ, лежат в `public/img/slides/slide-1.png` …
`slide-4.png`. В `practice.local` папки нет — создай и скопируй готовые PNG из
эталона (или нарисуй свои скриптом `universal.local\docs\make-slides.php`):

```powershell
mkdir public\img\slides
copy C:\OSPanel\home\universal.local\public\img\slides\*.png public\img\slides\
```

Текст на слайдах эталона:

1. «Оформление заявки» — выберите объект, дату и способ оплаты;
2. «Статус под контролем» — администратор обновляет состояние;
3. «История обращений» — все заявки в одном кабинете;
4. «Обратная связь» — отзыв после выполнения.

Почему не фото: стоковые снимки спорят с интерфейсом и не привязаны к теме варианта,
а типографический слайд выглядит частью системы и весит 132 КБ на все четыре.

---

## Шаг 14. Мелочи, за которые дают баллы

- **toastr**: подключить CSS/JS, выводить `session('success')` после редиректа.
- **Макеты 390×844**: отдельные HTML в `public/mockup/` — по одному на страницу
  (образец шести макетов — в `universal.local\public\mockup`).
- **ER-диаграмма**: `docs/ER.md` + картинка.
- **Микроанимации**: 150–250 мс, уважать `prefers-reduced-motion`.
- **Пустые состояния**: «Записей пока нет» вместо пустой таблицы.
- **Ошибки у полей**: `is-invalid` + `invalid-feedback`, значения через `old()`.

---

## Шаг 15. Сдача

Все команды — в папке проекта. Если git ругается на имя/почту, один раз выполни
`git config --global user.name "Имя Фамилия"` и `git config --global user.email "you@example.ru"`.

```powershell
git init
git add .
git commit -m "Каркас и подключение AdminLTE"     # 1
git commit -m "Модели, контроллеры, миграция схемы" # 2
git commit -m "Виды, слайдер, дизайн"              # 3
```

Проверка перед сдачей:

1. Вход `Admin26` / `Demo20` → `/admin` → видны все заявки.
2. Регистрация нового пользователя → заявка → статус → отзыв → второй отзыв отклонён.
3. 390 / 768 / 1440 — нет горизонтальной прокрутки.
4. Консоль браузера чистая.
5. README: запуск, доступы, сценарий.

---

## Порядок по времени (240 минут)

| Время | Что |
|---|---|
| 0–30 | домен, импорт дампа, `.env`, `key:generate`, `config:clear` |
| 30–50 | `config/site.php`, `site:prepare`, удалить миграции каркаса |
| 50–105 | модели, маршруты, middleware |
| 105–150 | вход и регистрация, кабинет, форма заявки |
| 150–200 | админка: фильтр, поиск, сортировка, статусы |
| 200–220 | отзывы, слайдер, toastr |
| 220–240 | макеты, ER, README, коммиты, проверка 390/768/1440 |
