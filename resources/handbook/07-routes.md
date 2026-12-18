## 5.1 `routes/web.php`

Файл `routes/web.php` (в каркасе уже есть — заменяем целиком; открыть:
`notepad routes\web.php` из папки проекта):

```php
<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(
        auth()->user()->isAdmin() ? 'admin.index' : 'applications.index'
    );
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/create', [ApplicationController::class, 'create'])->name('applications.create');
    Route::post('/applications', [ApplicationController::class, 'store'])->name('applications.store');
    Route::post('/applications/{application}/review', [ReviewController::class, 'store'])->name('applications.review');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/applications', [AdminController::class, 'applications'])->name('applications');
    Route::patch('/applications/{application}/status', [AdminController::class, 'updateStatus'])->name('status');
});
```

**Разбор:**

- `middleware('guest')` — на вход и регистрацию пускает только неавторизованных.
- `middleware('auth')` — без входа отправит на `/login`.
- `{application}` в адресе — Laravel сам найдёт заявку по id и передаст
  объект в метод. Это называется route model binding.
- `PATCH` для смены статуса — потому что меняем часть записи, а не создаём новую.
- `->name('admin.')` даёт имена вида `admin.applications` — удобно в ссылках.

## 5.2 Middleware администратора

Создай middleware командой (терминал в папке проекта):

```powershell
php artisan make:middleware EnsureUserIsAdmin
```

Она создаст `app/Http/Middleware/EnsureUserIsAdmin.php`. Открой файл и замени
содержимое целиком:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, 'Доступ только для администратора.');
        }

        return $next($request);
    }
}
```

Регистрация алиаса — в `app/Http/Kernel.php`, массив `$middlewareAliases`
(именно так он называется в Laravel 10; в 9-й версии и раньше — `$routeMiddleware`).
Открой файл, найди строку `protected $middlewareAliases = [` и добавь внутрь
массива (например, последней перед `];`) строку:

```php
'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
```

В Laravel 10 это **Kernel.php**, а не `bootstrap/app.php` (там — только в 11+).

Проверка (после частей 6–9):

```powershell
php artisan route:list
```

Своих маршрутов — 13: `home`, четыре на вход и регистрацию, `logout`,
четыре на заявки и отзыв, три админских. Кроме них Laravel покажет служебные
(`_ignition/*`, `api/user`, `sanctum/csrf-cookie`) — их не считай. У админских
маршрутов в колонке Middleware должно быть `auth, admin`.

> **Почему не сейчас.** Маршруты ссылаются на `AuthController`,
> `ApplicationController`, `AdminController` и `ReviewController`, а они
> появятся в частях 6–9. Если запустить `route:list` сразу после этой части,
> Laravel напишет `Class "App\Http\Controllers\AuthController" does not exist` —
> это не ошибка в маршрутах, а отсутствие файлов контроллеров.
