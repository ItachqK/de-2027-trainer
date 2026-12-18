Как поставить шаблон AdminLTE в проект Laravel 10 на OpenServer и собрать на нём
все страницы. Без npm, без CDN, без интернета — только файлы из архива.

Исходники: `AdminLTE-3.1.0-rc.zip` (лежит в доп. материалах экзамена).

---

## 0. Куда что вставлять: карта файлов

Здесь нет шага «скопируй файл из архива в другую папку». Есть код-блоки,
которые ты сам печатаешь в файлы своего проекта `C:\OSPanel\home\practice.local`.
Источник — этот документ (глава 12 тренажёра), приёмник — всегда папка проекта:

| Код из раздела | Создай файл в `C:\OSPanel\home\practice.local` | Что это |
|---|---|---|
| 4. Каркас | `resources\views\layouts\app.blade.php` | общий шаблон всех страниц |
| 5. Как убрать сайдбар | `public\css\site.css` | 5 строк CSS + мобильные кнопки |
| 6. Вход (полный код — глава 08) | `resources\views\auth\login.blade.php` | страница входа |
| 6. Регистрация (полный код — глава 08) | `resources\views\auth\register.blade.php` | страница регистрации |

Папок `resources\views\layouts`, `resources\views\auth` и `public\css` может ещё
не быть — создай их. Из терминала в папке проекта:

```powershell
cd C:\OSPanel\home\practice.local
mkdir resources\views\layouts
mkdir resources\views\auth
mkdir public\css
notepad resources\views\layouts\app.blade.php
notepad public\css\site.css
notepad resources\views\auth\login.blade.php
notepad resources\views\auth\register.blade.php
```

Блокнот спросит «Создать файл?» — нажми «Да», вставь код и сохрани (Ctrl+S).

**Что копировать НЕ надо:**

- ничего из `AdminLTE-3.1.0-rc.zip` — на тренировочной площадке `public\adminlte`
  уже заполнен (`dist` и `plugins`), на него ссылается layout;
- папку `pages/examples` из архива — это примеры AdminLTE для сверки, а не файлы
  сайта; в `public\adminlte` её нет и она не нужна;
- `resources\views\welcome.blade.php` не трогаем — он не мешает.

> Каркас из раздела 4 ссылается на маршруты `applications.*` и `admin.*`. Они уже
> есть в `routes\web.php`, но заработают, когда будут контроллеры из глав 08–10.
> Первая страница, которую можно открыть, — `/login` после главы 08.

---

## 1. Что внутри архива и что брать

```
AdminLTE-3.1.0-rc/
├── dist/
│   ├── css/adminlte.min.css      ← весь стиль, включая Bootstrap 4
│   └── js/adminlte.min.js        ← поведение сайдбара и виджетов
├── plugins/
│   ├── jquery/jquery.min.js
│   ├── bootstrap/js/bootstrap.bundle.min.js
│   ├── fontawesome-free/css/all.min.css
│   └── toastr/                   ← всплывающие уведомления
├── starter.html                  ← пустой каркас, отсюда берём разметку
├── index.html                    ← пример дашборда
└── pages/examples/
    ├── login.html                ← готовая страница входа
    └── register.html             ← готовая регистрация
```

**Берём только это.** Остальные 40 плагинов (datatables, select2, summernote)
не нужны — они весят десятки мегабайт и на экзамене не пригодятся.

Отдельного `bootstrap.css` нет: Bootstrap 4 уже вкомпилирован в `adminlte.min.css`.

---

## 2. Куда копировать

В Laravel всё, что отдаётся браузеру, лежит в `public/`. Создаём там папку:

```
public/adminlte/
├── dist/
│   ├── css/adminlte.min.css
│   └── js/adminlte.min.js
└── plugins/
    ├── jquery/jquery.min.js
    ├── bootstrap/js/bootstrap.bundle.min.js
    ├── fontawesome-free/
    └── toastr/
```

Через проводник:

1. Распаковать архив во временную папку.
2. Скопировать `dist` целиком в `public/adminlte/dist`.
3. Создать `public/adminlte/plugins`.
4. Скопировать туда `jquery`, `bootstrap`, `fontawesome-free`, `toastr`
   из распакованного `plugins`.

Через PowerShell:

```powershell
$src = "C:\Temp\AdminLTE-3.1.0-rc"                 # куда распакован архив
$dst = "C:\OSPanel\home\practice.local\public\adminlte"  # папка своего проекта

New-Item -ItemType Directory -Force "$dst\plugins" | Out-Null
Copy-Item "$src\dist" "$dst\dist" -Recurse -Force
foreach ($p in @("jquery","bootstrap","fontawesome-free","toastr")) {
    Copy-Item "$src\plugins\$p" "$dst\plugins\$p" -Recurse -Force
}
```

Итог — около 4 МБ. Если получилось 40+ МБ, скопирован лишний плагин.

> **На тренировочной площадке** `practice.local` папка `public/adminlte` уже
> заполнена — этот шаг пропускай, начинай с раздела 3. На экзамене подставь
> в `$dst` папку своего домена.

---

## 3. Подключение в Blade

В полном коде `layouts/app.blade.php` из раздела 4 эти строки уже есть —
отдельно ничего подключать не нужно. Если собираешь layout сам, в `<head>`:

```blade
<link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/plugins/toastr/toastr.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/site.css') }}">
```

Перед `</body>` — строго в этом порядке, jQuery первым:

```blade
<script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/toastr/toastr.min.js') }}"></script>
```

`asset()` даёт путь от `public`. Если CSS не грузится (404) — почти всегда
`web_root` в OpenServer указывает на корень проекта, а не на `public`.

---

## 4. Каркас: `resources/views/layouts/app.blade.php`

Создай файл (`mkdir resources\views\layouts`, затем
`notepad resources\views\layouts\app.blade.php` из папки проекта) и вставь код
целиком. Это `starter.html` из архива AdminLTE, переписанный под Blade:

```blade
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Панель')</title>
  <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('adminlte/plugins/toastr/toastr.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="hold-transition layout-fixed {{ auth()->user()->isAdmin() ? 'sidebar-mini' : 'user-area' }}">
<div class="wrapper">

  {{-- Шапка --}}
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      @if (auth()->user()->isAdmin())
        <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
      @else
        <li class="nav-item">
          <a href="{{ route('applications.index') }}" class="nav-link">Мои заявки</a>
        </li>
        <li class="nav-item">
          <a href="{{ route('applications.create') }}" class="nav-link">Новая</a>
        </li>
      @endif
    </ul>

    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <span class="nav-link">
          <i class="fas fa-user mr-1"></i>{{ auth()->user()->name() }}
        </span>
      </li>
      <li class="nav-item">
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="nav-link btn btn-link" type="submit">Выйти</button>
        </form>
      </li>
    </ul>
  </nav>

  {{-- Сайдбар: только администратору --}}
  @if (auth()->user()->isAdmin())
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
      <a href="{{ route('home') }}" class="brand-link">
        <span class="brand-text font-weight-light ml-3">Панель</span>
      </a>
      <div class="sidebar">
        <nav class="mt-2">
          <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
            <li class="nav-item">
              <a href="{{ route('admin.index') }}" class="nav-link">
                <i class="nav-icon fas fa-tachometer-alt"></i><p>Дашборд</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="{{ route('admin.applications') }}" class="nav-link">
                <i class="nav-icon fas fa-clipboard-list"></i><p>Все заявки</p>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </aside>
  @endif

  {{-- Контент --}}
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid"><h1 class="m-0">@yield('heading')</h1></div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @if (session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @yield('content')
      </div>
    </section>
  </div>

  <footer class="main-footer">
    <strong>Laravel 10 · PHP 8.1</strong>
  </footer>
</div>

<script src="{{ asset('adminlte/plugins/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('adminlte/dist/js/adminlte.min.js') }}"></script>
<script src="{{ asset('adminlte/plugins/toastr/toastr.min.js') }}"></script>
<script>
  if (window.toastr) {
    toastr.options = { positionClass: 'toast-top-right', timeOut: 3500, closeButton: true };
    @if (session('success')) toastr.success(@json(session('success'))); @endif
  }
</script>
</body>
</html>
```

Страница подключается так:

```blade
@extends('layouts.app')
@section('title', 'Все заявки')
@section('heading', 'Все заявки')
@section('content')
  ...
@endsection
```

---

## 5. Как убрать сайдбар пользователю

Не прятать через `display:none` — сайдбар просто **не рендерится** для не-админа
(см. `@if (auth()->user()->isAdmin())` выше). Иначе остаётся отступ слева.

В `public/css/site.css`:

```css
body.user-area .content-wrapper,
body.user-area .main-footer { margin-left: 0 !important; }

body.user-area .main-header { border-bottom: 2px solid #8a3b2f; }
body.user-area .btn-primary { background-color: #8a3b2f; border-color: #8a3b2f; }
body.user-area .btn-primary:hover { background-color: #6f2e24; border-color: #6f2e24; }
```

Класс `user-area` ставится в `<body>`, `sidebar-mini` у админа. Всё.

---

## 6. Перенос страницы входа

Страница входа в проекте — это `pages/examples/login.html` из архива AdminLTE,
переделанная под Laravel. Ниже — что именно взято из оригинала и что изменено.

### 6.0 Где взять оригинал

Цепочка «откуда взято» целиком:

1. **Архив:** `C:\Users\Dqavo\Desktop\ed\доп.материал(фреймворки)\AdminLTE-3.1.0-rc.zip`
   (на экзамене — папка с доп. материалами).
2. **Файлы внутри архива:**
   - `AdminLTE-3.1.0-rc/pages/examples/login.html` — образец страницы входа;
   - `AdminLTE-3.1.0-rc/pages/examples/register.html` — образец регистрации;
   - `AdminLTE-3.1.0-rc/starter.html` — пустой каркас (из него сделан layout);
   - `AdminLTE-3.1.0-rc/dist/` и `AdminLTE-3.1.0-rc/plugins/` — CSS и JS (они уже
     лежат в `public\adminlte` проекта, их не копируем).
3. **Как открыть:** правый клик по zip → «Извлечь всё…» (или 7-Zip → «Распаковать»),
   зайти в `AdminLTE-3.1.0-rc\pages\examples\`, открыть `login.html` Блокнотом
   или VS Code. Уже распакованные копии для сверки лежат в
   `C:\Temp\opencode\adminlte-originals\` (`login.html`, `register.html`,
   `login-v2.html`, `register-v2.html`).
4. **Куда в проекте:** `resources\views\auth\login.blade.php` и
   `resources\views\auth\register.blade.php`. Готовый код в главе 08 — это тот же
   `login.html` / `register.html` после правок из таблиц ниже, других источников нет.

### 6.1 Что взято из `login.html` без изменений

- каркас страницы: `<div class="login-box">` → `<div class="card">` →
  `<div class="card-body login-card-body">`;
- классы `<body class="hold-transition login-page">` — центрируют карточку по
  вертикали и горизонтали (к ним добавляется только `user-area` — наш класс);
- разметка полей через `input-group` с иконками `fas fa-user` и `fas fa-lock`
  в `input-group-append` / `input-group-text`;
- кнопка `<button class="btn btn-primary btn-block">`;
- порядок подключения CSS: Font Awesome → `adminlte.min.css`.

### 6.2 Что изменено и почему

| Было в `login.html` | Стало в `auth/login.blade.php` | Почему |
|---|---|---|
| `<html lang="en">` | `<html lang="ru">` | русский сайт |
| `<title>AdminLTE 3 \| Log in</title>` | `<title>Вход</title>` | убираем имя шаблона |
| `<link ... fonts.googleapis.com ...>` | строка удалена | на экзамене нет интернета |
| `<link ... icheck-bootstrap.min.css>` | строка удалена | чекбокса «Запомнить» нет, плагин не нужен |
| `href="../../plugins/..."`, `href="../../dist/..."` | `{{ asset('adminlte/plugins/...') }}`, `{{ asset('adminlte/dist/...') }}` | путь от папки `public`, а не от `resources/views/auth` |
| — | `<link rel="stylesheet" href="{{ asset('css/site.css') }}">` | наш акцент и мобильные кнопки |
| `<div class="login-logo"><a href="../../index2.html"><b>Admin</b>LTE</a></div>` | удалён | реклама шаблона и битая ссылка |
| `<form action="../../index3.html" method="post">` | `<form method="POST" action="{{ route('login.store') }}">` + `@csrf` | форма отправляется на наш маршрут; без токена Laravel вернёт 419 |
| `<input type="email" class="form-control" placeholder="Email">` (без `name`) | `<input type="text" name="login" value="{{ old('login') }}" class="form-control" placeholder="Логин" required autofocus>` | логин — не e-mail; `name` связывает поле с контроллером; `old()` сохраняет введённое после ошибки; иконка `fa-user` вместо `fa-envelope` |
| `<input type="password" class="form-control" placeholder="Password">` (без `name`) | `<input type="password" name="password" class="form-control" placeholder="Пароль" required>` | то же самое |
| `<div class="row">` с чекбоксом `Remember Me` и кнопкой в `col-4` | блок из двух колонок удалён; кнопка `<button class="btn btn-primary btn-block">Войти</button>` | «Запомнить меня» в задании нет; кнопка на всю ширину, как и было в оригинале |
| `<div class="social-auth-links ...">` (Facebook, Google+) | удалён | вход только по логину и паролю |
| `<a href="forgot-password.html">I forgot my password</a>` | удалён | восстановления пароля нет |
| `<a href="register.html" class="text-center">Register a new membership</a>` | `<a href="{{ route('register') }}">Ещё не зарегистрированы? Регистрация</a>` | наш маршрут и русский текст (ссылка на регистрацию — требование КИМ) |
| — | `@if ($errors->any())` с `<div class="alert alert-danger">{{ $errors->first() }}</div>` над формой | показывает «Неверный логин или пароль» |
| `<script src="...jquery...">`, `bootstrap`, `adminlte.min.js` перед `</body>` | удалены | на странице входа нет сайдбара и виджетов, JS не нужен |
| `<body class="hold-transition login-page">` | `<body class="hold-transition login-page user-area">` | `user-area` — наш класс из раздела 5 |

### 6.3 Было → стало: форма целиком

Оригинал `login.html`:

```html
<form action="../../index3.html" method="post">
  <div class="input-group mb-3">
    <input type="email" class="form-control" placeholder="Email">
    <div class="input-group-append">
      <div class="input-group-text"><span class="fas fa-envelope"></span></div>
    </div>
  </div>
  <div class="input-group mb-3">
    <input type="password" class="form-control" placeholder="Password">
    <div class="input-group-append">
      <div class="input-group-text"><span class="fas fa-lock"></span></div>
    </div>
  </div>
  <div class="row">
    <div class="col-8">
      <div class="icheck-primary">
        <input type="checkbox" id="remember">
        <label for="remember">Remember Me</label>
      </div>
    </div>
    <div class="col-4">
      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </div>
  </div>
</form>
```

Наша `auth/login.blade.php`:

```blade
@if ($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('login.store') }}">
  @csrf
  <div class="input-group mb-3">
    <input type="text" name="login" value="{{ old('login') }}"
           class="form-control" placeholder="Логин" required autofocus>
    <div class="input-group-append">
      <div class="input-group-text"><span class="fas fa-user"></span></div>
    </div>
  </div>
  <div class="input-group mb-3">
    <input type="password" name="password"
           class="form-control" placeholder="Пароль" required>
    <div class="input-group-append">
      <div class="input-group-text"><span class="fas fa-lock"></span></div>
    </div>
  </div>
  <button class="btn btn-primary btn-block">Войти</button>
</form>
```

### 6.4 Регистрация: `register.html` → `auth/register.blade.php`

Из `register.html` взяты: `<div class="register-box">` и
`card-body register-card-body` (заменены на `login-box` и `login-card-body` —
карточка той же ширины, одна разметка для обеих страниц), кнопка
`btn btn-primary btn-block` и иконки полей. Остальное изменено:

| Было в `register.html` | Стало в `auth/register.blade.php` | Почему |
|---|---|---|
| `<body class="hold-transition register-page">` | `<body class="hold-transition login-page user-area">` | та же центрированная карточка + наш класс; лишний `register-page` не нужен |
| `action="../../index.html"` | `action="{{ route('register.store') }}"` + `@csrf` | отправка на наш маршрут |
| 4 поля: Full name, Email, Password, Retype password — без `name` | 6 полей: `name`, `login`, `phone`, `email`, `password`, `password_confirmation` — у всех `<label for>`, `id`, `name`, `required`; у первых пяти ещё `old()`, `@error` и `is-invalid` | поля должны совпадать с правилами `AuthController` (глава 08, §6.1); подписи `<label>` — критерий доступности |
| — | добавлено поле «Логин» (латиница и цифры, от 6) | в дампе вход по логину, а не по e-mail |
| — | добавлено поле «Телефон» | обязательно для пресета `v5-2026` |
| чекбокс `agreeTerms` («I agree to the terms») | удалён | по заданию согласия с условиями нет |
| `social-auth-links` (Facebook, Google+) | удалён | регистрация только формой |
| `<a href="login.html">I already have a membership</a>` | `<a href="{{ route('login') }}">Уже есть аккаунт? Войти</a>` | наш маршрут и русский текст |
| `../../plugins/...`, `../../dist/...` | `{{ asset('adminlte/...') }}` + `{{ asset('css/site.css') }}` | путь от `public` |
| Google Fonts, `icheck-bootstrap.min.css`, jQuery/Bootstrap/AdminLTE JS внизу | удалены | нет интернета / нет чекбоксов / JS на странице не нужен |
| — | блок `@if ($errors->any())` над формой | показывает ошибки валидации (например, «пароли не совпадают») |

Для пресета `v3-2024` e-mail — это сам логин, поэтому поля `email` в форме нет
(см. комментарий в `AuthController`).

> **Полный код.** Готовые целиком `auth/login.blade.php` и `auth/register.blade.php`
> (со всеми `name`, `old()`, `@error`, ссылками) — в главе «Регистрация и вход»
> (в тренажёре — `/handbook/auth`, в `docs\` — `УЧЕБНИК.md`, §6.3).

---

## 7. Таблица в админке

Из `pages/tables/simple.html`, обёрнутая в карточку:

```blade
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead>
          <tr><th>№</th><th>Пользователь</th><th>Статус</th><th></th></tr>
        </thead>
        <tbody>
          @forelse ($items as $item)
            <tr>
              <td>{{ $item->getKey() }}</td>
              <td>{{ $item->user->name() }}</td>
              <td><span class="badge badge-info">{{ $item->statusTitle() }}</span></td>
              <td>
                <form method="POST" action="{{ route('admin.status', $item) }}">
                  @csrf @method('PATCH')
                  <button class="btn btn-sm btn-primary">Далее</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted py-3">Заявок нет</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  @if ($items->hasPages())
    <div class="card-footer">{{ $items->links('pagination::bootstrap-4') }}</div>
  @endif
</div>
```

`table-responsive` обязателен: без него на 390 px страница уедет вбок.

---

## 8. Формы и ошибки

AdminLTE-разметка + Laravel-валидация:

```blade
<div class="form-group">
  <label for="date">Дата начала</label>
  <input type="date" id="date" name="date" value="{{ old('date') }}"
         class="form-control @error('date') is-invalid @enderror">
  @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
```

Правила:

- `label` с `for` — не только placeholder (доступность и «понятные подписи» в критериях);
- `old()` — чтобы после ошибки введённое не пропадало;
- `is-invalid` + `invalid-feedback` — красная рамка и текст под полем.

---

## 9. Дашборд

`index.html` → `admin/dashboard.blade.php`. Внутри AdminLTE есть `small-box`:

```blade
<div class="row">
  @foreach ($counts as $name => $count)
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner"><h3>{{ $count }}</h3><p>{{ $name }}</p></div>
        <div class="icon"><i class="fas fa-clipboard-list"></i></div>
      </div>
    </div>
  @endforeach
</div>
```

---

## 10. Слайдер (требование КИМ, Модуль 2 п. 3)

Bootstrap carousel уже включён в AdminLTE:

```blade
<div id="cabinetSlider" class="carousel slide mb-4" data-ride="carousel" data-interval="3000">
  <ol class="carousel-indicators">
    @for ($i = 0; $i < 4; $i++)
      <li data-target="#cabinetSlider" data-slide-to="{{ $i }}" @class(['active' => $i === 0])></li>
    @endfor
  </ol>
  <div class="carousel-inner">
    @for ($i = 1; $i <= 4; $i++)
      <div class="carousel-item @if ($i === 1) active @endif">
        <img src="{{ asset("img/slides/slide-{$i}.png") }}" class="d-block w-100" alt="Слайд {{ $i }}">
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

Четыре картинки одного размера (например 1600×560). Текст на слайде можно
нарисовать заранее — тогда не нужны фото и не будет расхождения со стилем.

---

## 11. Частые ошибки

| Симптом | Причина | Решение |
|---|---|---|
| CSS не грузится, 404 | `web_root` смотрит в корень проекта | указать `{base_dir}\public` |
| Сайт без стилей после правки | кэш Blade/конфига | `php artisan view:clear`, `config:clear` |
| Сайдбар есть у пользователя | `sidebar-mini` в `body` для всех | класс по роли |
| Страница уехала вбок на телефоне | таблица без `table-responsive` | обернуть |
| Иконки пустые квадраты | не подключён fontawesome | `plugins/fontawesome-free/css/all.min.css` |
| `$ is not defined` | jQuery подключён после Bootstrap/AdminLTE | jQuery первым |
| Слайдер не листается | нет `bootstrap.bundle.min.js` | подключить перед `adminlte.min.js` |
| Белые стрелки на светлом слайде | стандартные иконки | `filter: invert(1)` |

---

## 12. Проверка переноса

1. `/login` — карточка по центру, иконки на месте, консоль чистая.
2. Войти админом → `/admin` — тёмный сайдбар, дашборд, таблица.
3. Войти пользователем → сайдбара нет, отступ слева 0, ссылки в шапке.
4. 390 / 768 / 1440 — нет горизонтальной прокрутки.
5. `Ctrl+Shift+M` в DevTools — проверить 390×844.
