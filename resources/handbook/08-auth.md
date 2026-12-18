Сначала создай контроллер и папку для видов (терминал в папке проекта `practice.local`):

```powershell
php artisan make:controller AuthController
mkdir resources\views\auth
```

Команда создаст `app/Http/Controllers/AuthController.php` с заготовкой. Открой файл, удали всё содержимое и вставь код из 6.1. Папка `resources/views/auth` нужна для видов из 6.2.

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

## 6.2 Вьюхи входа и регистрации

> Откуда взята вёрстка: это `pages/examples/login.html` и `register.html` из
> архива AdminLTE, переделанные под Laravel. Подробный разбор «было → стало»
> по каждому полю — в `ADMINLTE-LARAVEL.md`, раздел 6. Ниже — готовый результат.

Обе страницы самостоятельные (не наследуют `layouts.app`), но используют CSS
AdminLTE из `public/adminlte` — он уже лежит в `practice.local` или копируется
в части 10. Ниже — полные файлы, печатай их целиком. Создай в папке
`resources/views/auth` два файла: `login.blade.php` и `register.blade.php`.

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
