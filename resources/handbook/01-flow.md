Прежде чем писать код, пойми цепочку. Любая страница проходит четыре шага:

```
Браузер → routes/web.php → Контроллер → Модель (база) → Blade-шаблон → HTML
```

Пример: пользователь открывает `/applications`.

1. `routes/web.php` находит маршрут `GET /applications`.
2. Laravel видит `[ApplicationController::class, 'index']` и вызывает этот метод.
3. Контроллер берёт заявки из базы через модель `Application`.
4. Возвращает `view('applications.index', [...])` — Blade собирает HTML.

Карта папок, которые нам нужны:

```
app/Models/                 модели: таблицы базы
app/Http/Controllers/       контроллеры: логика страниц
app/Http/Middleware/        проверки доступа
app/Console/Commands/       свои команды artisan
config/site.php             имена таблиц и полей (наш конфиг)
routes/web.php              все адреса сайта
resources/views/            Blade-шаблоны
public/                     css, js, картинки, AdminLTE
.env                        доступы к базе
```

**Правило:** имена полей дампа пишем только в `config/site.php`. В моделях
и контроллерах — `config('site.user.name')`, а не `fullName`. Тогда другой
вариант с другим дампом = правка одного файла.
