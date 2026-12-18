Модель = одна таблица. Через неё читаем и записываем строки.

## Как создать файлы моделей

Все модели лежат в `app/Models/`. Создать их можно двумя способами — выбери любой.

**Способ 1 — командами** (терминал в папке проекта `practice.local`):

```powershell
php artisan make:model Catalog
php artisan make:model Status
php artisan make:model Application
php artisan make:model Review
```

Каждая команда создаёт файл `app/Models/<Имя>.php` с заготовкой:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Catalog extends Model
{
    use HasFactory;
}
```

Дальше просто открываешь созданный файл и заменяешь его содержимое кодом из части ниже.

**Способ 2 — вручную**: создай в `app/Models/` файлы `Catalog.php`, `Status.php`, `Application.php`, `Review.php` и вставь код. Команды удобнее тем, что не ошибёшься в `namespace`.

`User` создавать **не нужно**: `app/Models/User.php` уже есть в каркасе Laravel 10. Открой его и замени содержимое на код из 4.1.

После этого в `app/Models/` должны лежать пять файлов: `User.php`, `Catalog.php`, `Status.php`, `Application.php`, `Review.php`. Проверить:

```powershell
dir app\Models
```

## 4.1 `User`

Файл `app/Models/User.php` (уже есть в каркасе — заменяем целиком):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    // Laravel 10: каст задаётся свойством, а не методом casts().
    protected $casts = ['password' => 'hashed'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = config('site.user.table');
        $this->primaryKey = config('site.user.key', 'id');
        $this->timestamps = (bool) config('site.user.timestamps', false);
    }

    public function name(): string
    {
        return (string) $this->{config('site.user.name')};
    }

    public function loginName(): string
    {
        return (string) $this->{config('site.user.login')};
    }

    public function isAdmin(): bool
    {
        $role = config('site.user.role');

        return $role !== null
            && (string) $this->{$role} === (string) config('site.user.admin');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, config('site.application.user_fk'));
    }
}
```

**Разбор:**

- `Authenticatable` — обязательный базовый класс: только его понимает `Auth::attempt`.
- `$guarded = []` — разрешаем массовое заполнение. В учебном проекте нормально,
  потому что все поля мы задаём явно.
- `$casts = ['password' => 'hashed']` — при записи в `password` Laravel сам
  сделает `password_hash()`. В базе будет `$2y$...`, а не открытый пароль.
- Конструктор — ключевой приём: таблица и ключ берутся из конфига. Без него
  пришлось бы писать `protected $table = 'users'` и менять под каждый дамп.
- `hasMany` вторым аргументом получает имя внешнего ключа (`id_user`).

## 4.2 `Catalog` и `Status`

Файл `app/Models/Catalog.php` (создан командой `make:model Catalog` — заменяем целиком):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Catalog extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = config('site.catalog.table');
        $this->primaryKey = config('site.catalog.key', 'id');
        $this->timestamps = false;
    }

    public function title(): string
    {
        return (string) $this->{config('site.catalog.title')};
    }
}
```

Файл `app/Models/Status.php` — то же самое, только для статусов (`site.status.table`
и `site.status.title`):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = config('site.status.table');
        $this->primaryKey = config('site.status.key', 'id');
        $this->timestamps = false;
    }

    public function title(): string
    {
        return (string) $this->{config('site.status.title')};
    }
}
```

## 4.3 `Application` — главная модель

Файл `app/Models/Application.php` (создан командой `make:model Application` — заменяем целиком):

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->table = config('site.application.table');
        $this->primaryKey = config('site.application.key', 'id');
        $this->timestamps = (bool) config('site.application.timestamps', false);
    }

    public function getCasts(): array
    {
        $date = config('site.application.date');

        return $date ? [$date => 'date'] : [];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, config('site.application.user_fk'));
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(Catalog::class, config('site.application.catalog_fk'));
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, config('site.application.status_fk'));
    }

    public function catalogTitle(): string
    {
        return $this->catalog ? $this->catalog->title() : '—';
    }

    public function dateValue(): ?string
    {
        $column = config('site.application.date');
        $value = $column ? $this->{$column} : null;

        return $value ? \Illuminate\Support\Carbon::parse($value)->format('d.m.Y') : null;
    }

    public function paymentValue(): ?string
    {
        $column = config('site.application.payment');

        return $column ? (string) $this->{$column} : null;
    }

    public function statusTitle(): string
    {
        return $this->status ? $this->status->title() : '—';
    }

    public function review(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Review::class, config('site.review.application_fk'));
    }

    public function hasReview(): bool
    {
        return config('site.review') !== null && $this->review()->exists();
    }

    /** Отзыв — только после смены статуса и только один раз. */
    public function canReview(): bool
    {
        if (config('site.review') === null) {
            return false;
        }

        $first = Status::orderBy(config('site.status.key', 'id'))->first();

        if ($first === null) {
            return false;
        }

        $statusColumn = config('site.application.status_fk');

        return (string) $this->{$statusColumn} !== (string) $first->getKey()
            && ! $this->hasReview();
    }

    /** Следующий статус по порядку id — переход только вперёд. */
    public function nextStatus(): ?Status
    {
        $key = config('site.status.key', 'id');
        $ids = Status::orderBy($key)->pluck($key)->all();
        $current = $this->{config('site.application.status_fk')};
        $index = array_search($current, $ids, true);

        return $index === false || ! isset($ids[$index + 1])
            ? null
            : Status::find($ids[$index + 1]);
    }
}
```

**Разбор:**

- `belongsTo` вторым аргументом — имя внешнего ключа. Без него Laravel ищет
  `user_id`, а в дампе `id_user`, и связь вернёт `null`.
- `$casts = [...]` как свойство здесь не подходит: имя даты зависит от дампа.
  Поэтому переопределён `getCasts()`. Датой это нужно, чтобы `Carbon::parse`
  не спотыкался о `0000-00-00`.
- `nextStatus()` — защита от прыжка «Новая → Завершено». Он возвращает
  **ровно следующий** статус, а контроллер сверяет, что админ нажал именно его.
- `canReview()` — два условия КИМ в одном методе: статус уже не первый
  и отзыва ещё нет.

Проверка в tinker:

```powershell
php artisan tinker
>>> App\Models\Application::with(['user','catalog','status'])->first()
```

Все три связи должны отдать объекты, а не `null`.

## 4.4 `Review`

Пятая модель — отзыв. Файл `app/Models/Review.php` (создан командой `make:model Review` — заменяем целиком). Таблица и поле текста берутся из `config('site.review')`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $guarded = [];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $config = (array) config('site.review');

        $this->table = $config['table'] ?? 'reviews';
        $this->timestamps = false;
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class, config('site.review.application_fk'));
    }

    public function textValue(): string
    {
        return (string) $this->{config('site.review.text')};
    }
}
```

Пять моделей готовы: `User`, `Catalog`, `Status`, `Application`, `Review`.
Проверка «Площадка» ищет все пять файлов в `app/Models`.
