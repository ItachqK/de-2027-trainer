Дамп намеренно неполный: `phone INT`, `e_mail VARCHAR(15)`, у отзывов нет
первичного ключа, администратора нет. Это и есть «доработка БД» из Модуля 3.

Создать файл:

```powershell
php artisan make:command PrepareSite
```

Код `app/Console/Commands/PrepareSite.php`:

```php
<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrepareSite extends Command
{
    protected $signature = 'site:prepare';

    protected $description = 'Готовит базу из дампа: расширяет узкие поля и создаёт администратора';

    public function handle(): int
    {
        $userTable = config('site.user.table');
        $phone = config('site.user.phone');
        $email = config('site.user.email');

        // 1. Узкие поля, из-за которых падает регистрация.
        foreach ([[$phone, 20], [$email, 120]] as [$column, $length]) {
            if ($column === null || ! Schema::hasColumn($userTable, $column)) {
                continue;
            }

            $type = DB::selectOne(
                'select data_type as t, character_maximum_length as l
                 from information_schema.columns
                 where table_schema = database() and table_name = ? and column_name = ?',
                [$userTable, $column]
            );

            if ($type === null) {
                continue;
            }

            $narrow = $type->t !== 'varchar' || (int) $type->l < $length;

            if ($narrow) {
                DB::statement("ALTER TABLE `{$userTable}` MODIFY `{$column}` VARCHAR({$length}) NOT NULL");
                $this->warn("  {$column}: {$type->t}({$type->l}) → VARCHAR({$length})");
            }
        }

        // 2. Первичный ключ у отзывов, если его нет.
        if (Schema::hasTable('reviews')) {
            $pk = DB::selectOne(
                "select column_name as c from information_schema.key_column_usage
                 where table_schema = database() and table_name = 'reviews'
                 and constraint_name = 'PRIMARY'"
            );

            if ($pk === null) {
                DB::statement('ALTER TABLE `reviews` MODIFY `id` INT AUTO_INCREMENT PRIMARY KEY');
                $this->warn('  reviews.id: добавлен первичный ключ');
            }
        }

        // 3. Администратор из задания.
        $loginColumn = config('site.user.login');
        $adminLogin = config('site.admin.login');
        $adminPassword = config('site.admin.password');

        if (! User::where($loginColumn, $adminLogin)->exists()) {
            $admin = new User();
            $admin->timestamps = false; // в таблице users из дампа нет created_at/updated_at
            $admin->{config('site.user.name')} = config('site.admin.name');
            $admin->{$loginColumn} = $adminLogin;
            $admin->{config('site.user.password')} = $adminPassword;

            if ($phone) { $admin->{$phone} = config('site.admin.phone'); }
            if ($email) { $admin->{$email} = config('site.admin.email'); }
            if (config('site.user.role')) {
                $admin->{config('site.user.role')} = config('site.user.admin');
            }

            foreach ((array) config('site.user.extra', []) as $column => $meta) {
                $admin->{$column} = $meta['default'] ?? null;
            }

            $admin->save();
            $this->info("  администратор создан. Вход: {$adminLogin} / {$adminPassword}");
        }

        return self::SUCCESS;
    }
}
```

**Разбор:**

- `information_schema` — системная таблица MySQL, где описаны типы всех колонок.
  Мы спрашиваем тип, а не гадаем.
- `DB::statement` — сырой SQL. Нужен потому, что `->change()` в Laravel 10
  требует пакет `doctrine/dbal`, которого в каркасе нет.
- Пароль администратора пройдёт через `$casts = ['password' => 'hashed']`
  в модели — сам хешировать не надо.
- `timestamps = false` — в таблице `users` из дампа нет `created_at`/`updated_at`.
  Модель `User` из главы «Модели» берёт это из конфига, а `site:prepare` запускается
  раньше неё, поэтому строка нужна в самой команде. Без неё —
  `Unknown column 'updated_at' in 'field list'`.
- Команда идемпотентна: повторный запуск ничего не ломает.

Проверка:

```powershell
php artisan config:clear
php artisan site:prepare
```

Ожидаемый вывод:

```
  phone: int(11) → VARCHAR(20)
  e_mail: varchar(15) → VARCHAR(120)
  reviews.id: добавлен первичный ключ
  администратор создан. Вход: Admin26 / Demo20
```
