<?php

namespace App\Support;

use PDO;
use Throwable;

/**
 * Проверяет реальный проект practice.local: файлы, маршруты и базу.
 * Ничего не меняет — только читает.
 */
class PracticeAudit
{
    private ?PDO $pdo = null;

    private bool $dbChecked = false;

    public function __construct(private readonly string $path) {}

    public function run(): array
    {
        $enabled = is_dir($this->path);

        $chapters = [];

        foreach ($this->definitions() as $slug => $definition) {
            $checks = [];

            foreach ($definition['checks'] as $label => $check) {
                [$ok, $hint] = $check();

                $checks[] = [
                    'label' => $label,
                    'ok' => (bool) $ok,
                    'hint' => $hint,
                ];
            }

            $done = $checks !== [] && count(array_filter($checks, fn (array $c) => $c['ok'])) === count($checks);

            $chapters[] = [
                'slug' => $slug,
                'title' => $definition['title'],
                'done' => $done,
                'checks' => $checks,
            ];
        }

        $done = count(array_filter($chapters, fn (array $c) => $c['done']));
        $total = count($chapters);

        $facts = array_merge(...array_column($chapters, 'checks'));
        $factsOk = count(array_filter($facts, fn (array $f) => $f['ok']));

        return [
            'enabled' => $enabled,
            'path' => $this->path,
            'db' => $this->db() !== null,
            'chapters' => $chapters,
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'facts' => count($facts),
            'factsOk' => $factsOk,
        ];
    }

    /** @return array<string, array{title: string, checks: array<string, callable>}> */
    private function definitions(): array
    {
        return [
            'flow' => [
                'title' => 'Каркас на месте',
                'checks' => [
                    'Папка проекта существует' => fn () => $this->ok(is_dir($this->path), 'Нет папки '.$this->path),
                    'vendor/autoload.php есть' => fn () => $this->ok($this->has('vendor/autoload.php'), 'Скопируй каркас с vendor'),
                    'artisan и routes/web.php есть' => fn () => $this->ok($this->has('artisan') && $this->has('routes/web.php'), 'Проверь, что распакован весь каркас'),
                ],
            ],

            'practice' => [
                'title' => 'База подключена',
                'checks' => [
                    '.env существует' => fn () => $this->ok($this->has('.env'), 'Скопируй .env.example → .env'),
                    'База отвечает' => fn () => $this->ok($this->db() !== null, 'Проверь DB_HOST/DB_DATABASE и что MySQL запущен'),
                    'Таблиц дампа ≥ 4' => function () {
                        $tables = $this->tables();

                        return $this->ok($tables !== null && count($tables) >= 4, 'Импортируй SQL-дамп в базу practice');
                    },
                ],
            ],

            'env' => [
                'title' => 'Среда настроена',
                'checks' => [
                    'APP_KEY заполнен' => fn () => $this->ok(str_starts_with((string) $this->env('APP_KEY'), 'base64:'), 'php artisan key:generate'),
                    'DB_DATABASE заполнен' => fn () => $this->ok((string) $this->env('DB_DATABASE') !== '', 'Укажи имя базы в .env'),
                    'Миграция users удалена' => function () {
                        // В Laravel 10 файл называется 2014_10_12_000000_create_users_table.php,
                        // поэтому ищем по шаблону, а не по точному имени.
                        $found = glob($this->path.'/database/migrations/*create_users_table.php') ?: [];

                        return $this->ok($found === [], $found === [] ? 'Ок' : 'Удали '.basename($found[0]).': она конфликтует с таблицей users из дампа');
                    },
                ],
            ],

            'config' => [
                'title' => 'Схема в конфиге',
                'checks' => [
                    'config/site.php есть' => fn () => $this->ok($this->has('config/site.php'), 'Создай файл со схемой дампа'),
                    'Пресет и подписи' => fn () => $this->ok($this->contains('config/site.php', 'application_plural'), 'Добавь labels: application, application_plural'),
                    'Внешние ключи описаны' => fn () => $this->ok($this->contains('config/site.php', 'user_fk'), 'Добавь application.user_fk'),
                    'Отзывы описаны' => fn () => $this->ok($this->contains('config/site.php', 'review'), 'Добавь блок review или null'),
                ],
            ],

            'prepare' => [
                'title' => 'Дамп починен',
                'checks' => [
                    'phone — строка' => function () {
                        $type = $this->columnType('users', 'phone');

                        return $this->ok($type !== null && str_starts_with(strtolower($type), 'varchar'), 'INT не хранит 8(343)200-18-14 — нужен VARCHAR(20)');
                    },
                    'e_mail не короче 100' => function () {
                        $length = $this->columnLength('users', 'e_mail');

                        return $this->ok($length !== null && $length >= 100, 'varchar(15) обрежет почту — расширь до 120');
                    },
                    'У reviews есть PRIMARY' => fn () => $this->ok($this->hasPrimaryKey('reviews'), 'Без PK не работает find()'),
                    'Админ Admin26 создан' => function () {
                        $admin = $this->admin();

                        if ($admin === null) {
                            return $this->ok(false, 'Запусти php artisan site:prepare');
                        }

                        return $this->ok(str_starts_with((string) $admin, '$2y$'), 'Пароль должен быть хешем, а не открытым текстом');
                    },
                ],
            ],

            'models' => [
                'title' => 'Модели написаны',
                'checks' => [
                    'Пять моделей' => function () {
                        $missing = array_filter(
                            ['User', 'Application', 'Catalog', 'Status', 'Review'],
                            fn (string $m) => ! $this->has("app/Models/{$m}.php")
                        );

                        return $this->ok($missing === [], $missing === [] ? 'Ок' : 'Нет: '.implode(', ', $missing));
                    },
                    'Пароль хешируется кастом' => fn () => $this->ok($this->contains('app/Models/User.php', 'hashed'), 'protected $casts = [\'password\' => \'hashed\']'),
                    'Статус только вперёд' => fn () => $this->ok($this->contains('app/Models/Application.php', 'nextStatus'), 'Добавь метод nextStatus()'),
                    'Отзыв после статуса' => fn () => $this->ok($this->contains('app/Models/Application.php', 'canReview'), 'Добавь метод canReview()'),
                ],
            ],

            'routes' => [
                'title' => 'Маршруты и доступ',
                'checks' => [
                    'Вход, регистрация, заявки, админка' => function () {
                        $ok = $this->contains('routes/web.php', 'login')
                            && $this->contains('routes/web.php', 'register')
                            && $this->contains('routes/web.php', 'applications')
                            && $this->contains('routes/web.php', 'admin');

                        return $this->ok($ok, 'Опиши маршруты в routes/web.php');
                    },
                    'Middleware админа есть' => fn () => $this->ok($this->has('app/Http/Middleware/EnsureUserIsAdmin.php'), 'php artisan make:middleware EnsureUserIsAdmin'),
                    'Алиас admin в Kernel' => fn () => $this->ok($this->contains('app/Http/Kernel.php', 'EnsureUserIsAdmin'), 'Laravel 10: алиас в app/Http/Kernel.php'),
                ],
            ],

            'auth' => [
                'title' => 'Вход и регистрация',
                'checks' => [
                    'AuthController с правилами' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/AuthController.php', 'Auth::attempt')
                        && $this->contains('app/Http/Controllers/AuthController.php', 'confirmed'),
                        'Нужны правила логина/пароля и Auth::attempt'
                    ),
                    'Формы входа и регистрации' => fn () => $this->ok(
                        $this->has('resources/views/auth/login.blade.php')
                        && $this->has('resources/views/auth/register.blade.php'),
                        'Создай auth/login.blade.php и auth/register.blade.php'
                    ),
                    'CSRF в формах' => fn () => $this->ok(
                        $this->contains('resources/views/auth/login.blade.php', '@csrf')
                        && $this->contains('resources/views/auth/register.blade.php', '@csrf'),
                        'Добавь @csrf в обе формы'
                    ),
                    'Ссылка на регистрацию' => fn () => $this->ok(
                        $this->contains('resources/views/auth/login.blade.php', 'Ещё не зарегистрированы'),
                        'КИМ требует ссылку «Ещё не зарегистрированы? Регистрация»'
                    ),
                ],
            ],

            'applications' => [
                'title' => 'Кабинет и заявка',
                'checks' => [
                    'Контроллер заявок' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/ApplicationController.php', 'paginate')
                        && $this->contains('app/Http/Controllers/ApplicationController.php', 'after_or_equal'),
                        'Нужны список своих заявок и проверка даты'
                    ),
                    'Виды кабинета и формы' => fn () => $this->ok(
                        $this->has('resources/views/applications/index.blade.php')
                        && $this->has('resources/views/applications/create.blade.php'),
                        'Создай applications/index и create'
                    ),
                    'Дата в форме' => fn () => $this->ok(
                        $this->contains('resources/views/applications/create.blade.php', 'type="date"'),
                        'Поле даты: input type="date"'
                    ),
                ],
            ],

            'admin' => [
                'title' => 'Админка',
                'checks' => [
                    'Фильтр, поиск, сортировка' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/AdminController.php', 'whereHas')
                        && $this->contains('app/Http/Controllers/AdminController.php', 'reorder'),
                        'Фильтр по статусу, поиск по ФИО, сортировка'
                    ),
                    'Смена статуса через nextStatus' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/AdminController.php', 'nextStatus'),
                        'Сверяй присланный статус с nextStatus()'
                    ),
                    'Таблица с пагинацией' => fn () => $this->ok(
                        $this->contains('resources/views/admin/applications.blade.php', 'paginate')
                        || $this->contains('resources/views/admin/applications.blade.php', 'links('),
                        'Добавь {{ $items->links(...) }}'
                    ),
                    'Сайдбар в каркасе' => fn () => $this->ok(
                        $this->contains('resources/views/layouts/app.blade.php', 'main-sidebar'),
                        'Админский каркас AdminLTE'
                    ),
                ],
            ],

            'reviews' => [
                'title' => 'Отзывы',
                'checks' => [
                    'Контроллер отзывов' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/ReviewController.php', 'abort(403'),
                        'Чужая заявка должна давать 403'
                    ),
                    'Один раз и после статуса' => fn () => $this->ok(
                        $this->contains('app/Http/Controllers/ReviewController.php', 'canReview'),
                        'Проверяй canReview() перед сохранением'
                    ),
                    'Форма отзыва в кабинете' => fn () => $this->ok(
                        $this->contains('resources/views/applications/index.blade.php', 'applications.review'),
                        'Добавь форму с route(\'applications.review\')'
                    ),
                ],
            ],

            'adminlte' => [
                'title' => 'AdminLTE подключён',
                'checks' => [
                    'CSS и JS на месте' => fn () => $this->ok(
                        $this->has('public/adminlte/dist/css/adminlte.min.css')
                        && $this->has('public/adminlte/dist/js/adminlte.min.js'),
                        'Скопируй dist из архива AdminLTE'
                    ),
                    'Плагины (jquery, bootstrap, иконки)' => fn () => $this->ok(
                        $this->has('public/adminlte/plugins/jquery/jquery.min.js')
                        && $this->has('public/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js')
                        && $this->has('public/adminlte/plugins/fontawesome-free/css/all.min.css'),
                        'Нужны jquery, bootstrap и fontawesome'
                    ),
                    'Стили подключены в каркасе' => fn () => $this->ok(
                        $this->contains('resources/views/layouts/app.blade.php', 'adminlte/dist/css/adminlte.min.css'),
                        'Ссылка на adminlte.min.css в layout'
                    ),
                    'Пользователь без сайдбара' => fn () => $this->ok(
                        $this->contains('resources/views/layouts/app.blade.php', 'user-area')
                        || $this->contains('public/css/site.css', 'user-area'),
                        'Класс user-area и правило margin-left: 0'
                    ),
                ],
            ],

            'extras' => [
                'title' => 'Слайдер и мелочи',
                'checks' => [
                    'Четыре слайда' => function () {
                        $found = 0;

                        for ($i = 1; $i <= 4; $i++) {
                            if ($this->has("public/img/slides/slide-{$i}.png") || $this->has("public/img/slides/slide-{$i}.jpg")) {
                                $found++;
                            }
                        }

                        return $this->ok($found === 4, "Найдено {$found} из 4");
                    },
                    'Автопереключение 3 секунды' => fn () => $this->ok(
                        $this->contains('resources/views/applications/index.blade.php', 'data-interval="3000"'),
                        'data-interval="3000" на карусели'
                    ),
                    'toastr подключён' => fn () => $this->ok(
                        $this->contains('resources/views/layouts/app.blade.php', 'toastr'),
                        'Уведомления после редиректа'
                    ),
                    'Макеты 390×844' => function () {
                        $count = count(glob($this->path.'/public/mockup/*.html') ?: []);

                        return $this->ok($count >= 3, "Найдено {$count} макет(ов), нужно хотя бы 3");
                    },
                ],
            ],

            'finish' => [
                'title' => 'Проект к сдаче',
                'checks' => [
                    'README с доступами' => fn () => $this->ok(
                        $this->contains('README.md', 'Admin26'),
                        'Опиши запуск и доступы в README'
                    ),
                    'ER-диаграмма' => function () {
                        $has = $this->has('docs/ER.md') || $this->has('docs/er.svg') || $this->has('docs/er.md');

                        return $this->ok($has, 'Положи ER в docs/');
                    },
                    'Три коммита в Git' => function () {
                        if (! is_dir($this->path.'/.git')) {
                            return $this->ok(false, 'git init и три коммита');
                        }

                        $log = @file_get_contents($this->path.'/.git/logs/HEAD') ?: '';

                        // Первый коммит git пишет как «commit (initial):» — его тоже считаем.
                        $commits = preg_match_all('/\tcommit(?: \(initial\))?: /', $log);

                        return $this->ok($commits >= 3, "Коммитов: {$commits}, нужно 3");
                    },
                ],
            ],
        ];
    }

    private function ok(bool $condition, string $hint = ''): array
    {
        return [$condition, $condition ? 'Ок' : $hint];
    }

    private function has(string $relative): bool
    {
        return is_file($this->path.'/'.ltrim($relative, '/'));
    }

    private function contains(string $relative, string $needle): bool
    {
        $file = $this->path.'/'.ltrim($relative, '/');

        if (! is_file($file)) {
            return false;
        }

        return str_contains((string) @file_get_contents($file), $needle);
    }

    private function env(string $key): ?string
    {
        $file = $this->path.'/.env';

        if (! is_file($file)) {
            return null;
        }

        foreach (preg_split("/\r\n|\n/", (string) @file_get_contents($file)) as $line) {
            if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/', trim($line), $m)) {
                return trim($m[1], " \"'");
            }
        }

        return null;
    }

    private function db(): ?PDO
    {
        if ($this->dbChecked) {
            return $this->pdo;
        }

        $this->dbChecked = true;

        $host = $this->env('DB_HOST') ?: '127.0.0.1';
        $port = $this->env('DB_PORT') ?: '3306';
        $name = $this->env('DB_DATABASE');
        $user = $this->env('DB_USERNAME') ?: 'root';
        $pass = $this->env('DB_PASSWORD') ?: '';

        if (! $name) {
            return $this->pdo = null;
        }

        try {
            $this->pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 2]
            );
        } catch (Throwable) {
            $this->pdo = null;
        }

        return $this->pdo;
    }

    /** @return list<string>|null */
    private function tables(): ?array
    {
        $pdo = $this->db();

        if ($pdo === null) {
            return null;
        }

        try {
            return $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable) {
            return null;
        }
    }

    private function columnType(string $table, string $column): ?string
    {
        $pdo = $this->db();

        if ($pdo === null) {
            return null;
        }

        try {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row['Type'] ?? null;
        } catch (Throwable) {
            return null;
        }
    }

    private function columnLength(string $table, string $column): ?int
    {
        $type = $this->columnType($table, $column);

        if ($type === null) {
            return null;
        }

        if (preg_match('/\((\d+)\)/', $type, $m)) {
            return (int) $m[1];
        }

        return in_array(strtolower($type), ['text', 'mediumtext', 'longtext'], true) ? 65535 : null;
    }

    private function hasPrimaryKey(string $table): bool
    {
        $pdo = $this->db();

        if ($pdo === null) {
            return false;
        }

        try {
            $stmt = $pdo->prepare("SHOW INDEX FROM `{$table}` WHERE Key_name = 'PRIMARY'");
            $stmt->execute();

            return $stmt->fetch() !== false;
        } catch (Throwable) {
            return false;
        }
    }

    private function admin(): ?string
    {
        $pdo = $this->db();

        if ($pdo === null) {
            return null;
        }

        try {
            $stmt = $pdo->prepare('SELECT password FROM users WHERE login = ? LIMIT 1');
            $stmt->execute(['Admin26']);
            $value = $stmt->fetchColumn();

            return $value === false ? null : (string) $value;
        } catch (Throwable) {
            return null;
        }
    }
}
