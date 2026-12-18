Сначала создай контроллер и папку для видов (терминал в папке проекта `practice.local`):

```powershell
php artisan make:controller AuthController
mkdir resources\views\auth
```

Команда создаст `app/Http/Controllers/AuthController.php` с заготовкой. Открой файл, удали всё содержимое и вставь код из 6.1. Папка `resources/views/auth` нужна для видов из 6.3.

## 6.1 Контроллер

Файл `app/Http/Controllers/AuthController.php` (заменяем целиком):

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $rules = [
            'name' => ['required', 'string', 'min:5', 'max:150'],
            'login' => ['required', 'regex:/^[A-Za-z0-9]{6,}$/', 'max:60'],
            'password' => ['required', 'string', 'min:8',
                           'regex:/[A-Za-z]/', 'regex:/\d/', 'confirmed'],
        ];

        if (config('site.user.phone')) {
            $rules['phone'] = ['required', 'regex:/^[0-9+()\-\s]{10,20}$/'];
        }

        $emailColumn = config('site.user.email');
        $loginColumn = config('site.user.login');

        if ($emailColumn && $emailColumn !== $loginColumn) {
            $rules['email'] = ['required', 'email', 'max:120'];
        }

        foreach ((array) config('site.user.extra', []) as $column => $meta) {
            $rules['extra_' . $column] = explode('|', $meta['rule'] ?? 'nullable|string');
        }

        $data = $request->validate($rules, [
            'login.regex' => 'Логин: только латинские буквы и цифры, минимум 6 символов.',
            'password.min' => 'Пароль должен быть не короче 8 символов.',
            'password.regex' => 'Пароль должен содержать буквы и цифры.',
            'password.confirmed' => 'Пароли не совпадают.',
            'phone.regex' => 'Телефон: цифры, скобки, дефис или пробел.',
        ]);

        if (User::where($loginColumn, $data['login'])->exists()) {
            throw ValidationException::withMessages(['login' => 'Такой логин уже занят.']);
        }

        $user = new User();
        $user->{config('site.user.name')} = $data['name'];
        $user->{$loginColumn} = $data['login'];
        $user->{config('site.user.password')} = $data['password'];

        if (config('site.user.phone')) {
            $user->{config('site.user.phone')} = $data['phone'];
        }

        if ($emailColumn && $emailColumn !== $loginColumn) {
            $user->{$emailColumn} = $data['email'];
        }

        if (config('site.user.role')) {
            $user->{config('site.user.role')} = config('site.user.admin') === 1 ? 0 : 'user';
        }

        foreach ((array) config('site.user.extra', []) as $column => $meta) {
            $user->{$column} = $data['extra_' . $column] ?? ($meta['default'] ?? null);
        }

        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('applications.index')->with('success', 'Аккаунт создан.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $credentials = [
            config('site.user.login') => $data['login'],
            config('site.user.password') => $data['password'],
        ];

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['login' => 'Неверный логин или пароль.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(
            Auth::user()->isAdmin() ? route('admin.index') : route('applications.index')
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
```

**Разбор:**

- `regex:/^[A-Za-z0-9]{6,}$/` — ровно требование КИМ: латиница и цифры, от 6.
  Кириллица не пройдёт, пробелы тоже.
- `confirmed` требует поле `password_confirmation` — оно есть в форме.
- Уникальность проверяем отдельным запросом: `exists()`. Казалось бы, можно
  `unique:users,login`, но имя таблицы зависит от дампа, поэтому проще так.
- `$user->{config(...)}` — фигурные скобки нужны: имя свойства вычисляется.
- `session()->regenerate()` — защита от фиксации сессии, это в критериях безопасности.
- `Auth::attempt` принимает массив «колонка => значение». Пароль Laravel сверит
  с хешем сам, потому что в модели стоит `$casts = ['password' => 'hashed']`.

## 6.2 Откуда взяты страницы входа и регистрации

Страницы входа и регистрации не придуманы с нуля: их вёрстка взята из шаблона
AdminLTE, который лежит в доп. материалах экзамена.

**Где оригинал:**

1. Архив `AdminLTE-3.1.0-rc.zip` (на тренировочной площадке —
   `C:\Users\Dqavo\Desktop\ed\доп.материал(фреймворки)\AdminLTE-3.1.0-rc.zip`).
2. Внутри архива:
   - `AdminLTE-3.1.0-rc/pages/examples/login.html` — образец входа;
   - `AdminLTE-3.1.0-rc/pages/examples/register.html` — образец регистрации.
3. Как открыть: правый клик по zip → «Извлечь всё…» (или 7-Zip → «Распаковать»),
   зайти в `AdminLTE-3.1.0-rc\pages\examples\`, открыть `login.html` Блокнотом.
   Уже распакованные копии для сверки:
   `C:\Temp\opencode\adminlte-originals\login.html` и `register.html`.
4. Куда в проекте: `resources\views\auth\login.blade.php` и
   `resources\views\auth\register.blade.php`.

В архиве это демо-страницы AdminLTE на чистом HTML. Просто скопировать их в
проект нельзя: форма отправляется на `../../index3.html`, нет `@csrf`, у полей
нет `name`, пути к CSS ведут в `../../dist/...`, ссылки ведут на демо-страницы.
Поэтому оригинал переделывают под Laravel — получается код из 6.3.

### Что взято из `login.html` без изменений

- каркас: `<div class="login-box">` → `<div class="card">` →
  `<div class="card-body login-card-body">`;
- `<body class="hold-transition login-page">` — центрирует карточку (добавляется
  только наш класс `user-area`);
- поля `input-group` с иконками `fas fa-user` и `fas fa-lock` в
  `input-group-append` / `input-group-text`;
- кнопка `btn btn-primary btn-block`;
- порядок подключения CSS: Font Awesome → `adminlte.min.css`.

### Что изменено в `login.html` и почему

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
| `<body class="hold-transition login-page">` | `<body class="hold-transition login-page user-area">` | `user-area` — наш класс (убирает сайдбар и включает акцент `#8a3b2f`) |

### Было → стало: форма целиком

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

### Регистрация: `register.html` → `auth/register.blade.php`

Из `register.html` взяты: `<div class="register-box">` и
`card-body register-card-body` (заменены на `login-box` и `login-card-body` —
карточка той же ширины, одна разметка для обеих страниц), кнопка
`btn btn-primary btn-block` и иконки полей. Остальное изменено:

| Было в `register.html` | Стало в `auth/register.blade.php` | Почему |
|---|---|---|
| `<body class="hold-transition register-page">` | `<body class="hold-transition login-page user-area">` | та же центрированная карточка + наш класс; лишний `register-page` не нужен |
| `action="../../index.html"` | `action="{{ route('register.store') }}"` + `@csrf` | отправка на наш маршрут |
| 4 поля: Full name, Email, Password, Retype password — без `name` | 6 полей: `name`, `login`, `phone`, `email`, `password`, `password_confirmation` — у всех `<label for>`, `id`, `name`, `required`; у первых пяти ещё `old()`, `@error` и `is-invalid` | поля должны совпадать с правилами `AuthController` (6.1); подписи `<label>` — критерий доступности |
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

## 6.3 Вьюхи входа и регистрации

Обе страницы самостоятельные (не наследуют `layouts.app` — это отдельные
HTML-страницы с классом `login-page`), но используют CSS AdminLTE из
`public/adminlte`: в `practice.local` эта папка уже заполнена, а на экзамене
она копируется в главе «Перенос AdminLTE» (раздел 2). Ссылка на
`{{ asset('css/site.css') }}` заработает после того, как создашь
`public/css/site.css` (глава «Перенос AdminLTE», раздел 5); если файла ещё нет,
будет только 404 на этот CSS, сама страница откроется. Ниже — полные файлы
(результат правок из 6.2), печатай их целиком.
Создай в папке `resources/views/auth` два файла: `login.blade.php` и
`register.blade.php`.

`resources/views/auth/login.blade.php`:

```blade
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Вход</title>
  <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="hold-transition login-page user-area">
<div class="login-box">
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Вход в систему</p>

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

      <p class="mt-3 mb-0">
        <a href="{{ route('register') }}">Ещё не зарегистрированы? Регистрация</a>
      </p>
    </div>
  </div>
</div>
</body>
</html>
```

`resources/views/auth/register.blade.php`:

```blade
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Регистрация</title>
  <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.min.css') }}">
  <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="hold-transition login-page user-area">
<div class="login-box">
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">Регистрация</p>

      @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
      @endif

      <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="form-group">
          <label for="name">ФИО</label>
          <input type="text" id="name" name="name" value="{{ old('name') }}"
                 class="form-control @error('name') is-invalid @enderror" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="login">Логин</label>
          <input type="text" id="login" name="login" value="{{ old('login') }}"
                 class="form-control @error('login') is-invalid @enderror"
                 placeholder="Латиница и цифры, от 6" required>
          @error('login') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="phone">Телефон</label>
          <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                 class="form-control @error('phone') is-invalid @enderror"
                 placeholder="8(343)200-18-14" required>
          @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" value="{{ old('email') }}"
                 class="form-control @error('email') is-invalid @enderror" required>
          @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="password">Пароль</label>
          <input type="password" id="password" name="password"
                 class="form-control @error('password') is-invalid @enderror"
                 placeholder="От 8 символов, буквы и цифры" required>
          @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="password_confirmation">Пароль ещё раз</label>
          <input type="password" id="password_confirmation" name="password_confirmation"
                 class="form-control" required>
        </div>

        <button class="btn btn-primary btn-block">Зарегистрироваться</button>
      </form>

      <p class="mt-3 mb-0">
        <a href="{{ route('login') }}">Уже есть аккаунт? Войти</a>
      </p>
    </div>
  </div>
</div>
</body>
</html>
```

Имена полей формы должны совпадать с правилами `AuthController`:
`name`, `login`, `phone`, `email`, `password`, `password_confirmation`.
Условия в контроллере зависят от пресета: для `v5-2026` телефон и e-mail
обязательны, для `v3-2024` e-mail — это сам логин, поля `email` в форме нет.

**Русские сообщения.** В каркасе `practice.local` нет папки `lang/ru`, поэтому
стандартные сообщения валидации (`required`, `min`, `confirmed`, `email`)
будут английскими. Свои сообщения для логина, пароля и телефона уже заданы
в контроллере. Чтобы остальные были по-русски, создай `lang/ru/validation.php` —
стандартный перевод Laravel лежит в `universal.local\lang\ru\validation.php`.

**Почему `@csrf`:** без токена Laravel вернёт 419. Это тоже критерий безопасности.

**Проверка:**

1. Зарегистрировать `testuser1` / `Secret2026!` — попадаешь в кабинет.
2. Выйти, войти с неверным паролем — «Неверный логин или пароль».
3. В базе у пользователя `password` начинается с `$2y$`.
