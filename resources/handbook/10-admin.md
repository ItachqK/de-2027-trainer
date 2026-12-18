> Виды админки тоже начинаются с `@extends('layouts.app')` — это общий шаблон
> `resources/views/layouts/app.blade.php` из главы «Перенос AdminLTE» (раздел 4).
> Если файла ещё нет — создай его до этой главы, иначе Laravel скажет
> `View [layouts.app] not found`.

Создай контроллер и папку для видов:

```powershell
php artisan make:controller AdminController
mkdir resources\views\admin
```

Файл `app/Http/Controllers/AdminController.php` (заменяем целиком):

```php
<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Status;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index()
    {
        $statusKey = config('site.status.key', 'id');
        $statusFk = config('site.application.status_fk');

        $counts = ['all' => Application::count()];

        foreach (Status::orderBy($statusKey)->get() as $status) {
            $counts[$status->getKey()] =
                Application::where($statusFk, $status->getKey())->count();
        }

        return view('admin.dashboard', [
            'counts' => $counts,
            'statuses' => Status::orderBy($statusKey)->get(),
            'latest' => Application::with(['user', 'catalog', 'status'])
                ->orderByDesc(config('site.application.key', 'id'))
                ->limit(5)
                ->get(),
        ]);
    }

    public function applications(Request $request)
    {
        $statusKey = config('site.status.key', 'id');
        $statusFk = config('site.application.status_fk');

        $query = Application::with(['user', 'catalog', 'status'])
            ->orderByDesc(config('site.application.key', 'id'));

        // Фильтр по статусу.
        if ($request->filled('status')) {
            $query->where($statusFk, $request->integer('status'));
        }

        // Сортировка по клику на заголовок.
        $keys = [
            'id' => config('site.application.key', 'id'),
            'date' => config('site.application.date'),
            'status' => config('site.application.status_fk'),
        ];
        $sort = array_key_exists((string) $request->query('sort'), $keys)
            ? $request->query('sort') : 'id';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $query->reorder($keys[$sort], $dir);

        // Поиск по ФИО или логину.
        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));

            $query->whereHas('user', function ($sub) use ($q) {
                $sub->where(config('site.user.name'), 'like', '%' . $q . '%')
                    ->orWhere(config('site.user.login'), 'like', '%' . $q . '%');
            });
        }

        return view('admin.applications', [
            'items' => $query->paginate(10)->withQueryString(),
            'statuses' => Status::orderBy($statusKey)->get(),
            'status' => $request->query('status'),
            'search' => $request->query('q'),
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function updateStatus(Request $request, Application $application)
    {
        $request->validate(['status' => ['required', 'integer']]);

        $next = $application->nextStatus();

        if ($next === null || (int) $next->getKey() !== (int) $request->integer('status')) {
            return back()->withErrors(['status' => 'Статус меняется только вперёд.']);
        }

        $application->{config('site.application.status_fk')} = $next->getKey();
        $application->save();

        return back()->with('success', 'Статус заявки обновлён.');
    }
}
```

**Разбор:**

- `whereHas('user', ...)` — фильтр по связи: ищем заявки, у которых
  пользователь подходит под условие.
- `withQueryString()` — пагинация сохраняет `?status=&q=&sort=`, иначе
  вторая страница откроется без фильтра.
- `reorder()` — сбрасывает предыдущий `orderByDesc` и ставит новый.
- Защита статуса: контроллер сравнивает присланный id с `nextStatus()`.
  Подменить `value` в форме бесполезно.

Файл `resources/views/admin/applications.blade.php` целиком — фильтр, поиск, сортировка:

```blade
@extends('layouts.app')

@section('title', 'Все заявки')
@section('heading', 'Все заявки')

@section('content')
@php
    $sortKey = $sort ?? 'id';
    $sortDir = $dir ?? 'desc';
    $sortLink = fn (string $key) => route('admin.applications', array_merge(
        request()->query(),
        ['sort' => $key, 'dir' => ($sortKey === $key && $sortDir === 'asc') ? 'desc' : 'asc']
    ));
@endphp

<div class="card">
  <div class="card-header">
    <form method="GET" action="{{ route('admin.applications') }}" class="form-inline">
      <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
        <option value="">Все статусы</option>
        @foreach ($statuses as $s)
          <option value="{{ $s->getKey() }}" @selected((string) $status === (string) $s->getKey())>
            {{ $s->title() }}
          </option>
        @endforeach
      </select>
      <input type="text" name="q" value="{{ $search }}"
             class="form-control form-control-sm mr-2" placeholder="Имя или логин">
      <button type="submit" class="btn btn-sm btn-primary">Найти</button>
    </form>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped mb-0">
        <thead>
          <tr>
            <th><a href="{{ $sortLink('id') }}">№</a></th>
            <th>Пользователь</th>
            <th>{{ config('site.labels.catalog') }}</th>
            <th><a href="{{ $sortLink('date') }}">{{ config('site.labels.date') }}</a></th>
            <th><a href="{{ $sortLink('status') }}">Статус</a></th>
            <th>Действие</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($items as $item)
            <tr>
              <td>{{ $item->getKey() }}</td>
              <td>{{ $item->user?->name() ?? '—' }}</td>
              <td>{{ $item->catalogTitle() }}</td>
              <td>{{ $item->dateValue() }}</td>
              <td><span class="badge badge-info">{{ $item->statusTitle() }}</span></td>
              <td>
                @php($next = $item->nextStatus())
                @if ($next)
                  <form method="POST" action="{{ route('admin.status', $item) }}" class="form-inline">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $next->getKey() }}">
                    <button class="btn btn-sm btn-outline-primary">В «{{ $next->title() }}»</button>
                  </form>
                @else
                  <span class="text-muted small">Финальный статус</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-3">Ничего не найдено</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if ($items->hasPages())
    <div class="card-footer">{{ $items->links('pagination::bootstrap-4') }}</div>
  @endif
</div>
@endsection
```

Теперь дашборд — `resources/views/admin/dashboard.blade.php`. Данные приходят из
`index()`: `$counts` (всего и по статусам), `$statuses`, `$latest`:

```blade
@extends('layouts.app')

@section('title', 'Дашборд')
@section('heading', 'Дашборд')

@section('content')
  <div class="row">
    <div class="col-lg-3 col-6">
      <div class="small-box bg-info">
        <div class="inner"><h3>{{ $counts['all'] }}</h3><p>Всего</p></div>
        <div class="icon"><i class="fas fa-clipboard-list"></i></div>
      </div>
    </div>
    @foreach ($statuses as $status)
      <div class="col-lg-3 col-6">
        <div class="small-box {{ $loop->first ? 'bg-warning' : ($loop->last ? 'bg-success' : 'bg-primary') }}">
          <div class="inner">
            <h3>{{ $counts[$status->getKey()] ?? 0 }}</h3>
            <p>{{ $status->title() }}</p>
          </div>
          <div class="icon"><i class="fas fa-flag"></i></div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Последние {{ mb_strtolower(config('site.labels.application_plural', 'заявки')) }}</h3>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped mb-0">
          <thead>
            <tr>
              <th style="width:60px">№</th>
              <th>Пользователь</th>
              <th>{{ config('site.labels.catalog') }}</th>
              <th>{{ config('site.labels.date') }}</th>
              <th>Статус</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($latest as $item)
              <tr>
                <td>{{ $item->getKey() }}</td>
                <td>{{ $item->user?->name() ?? '—' }}</td>
                <td>{{ $item->catalogTitle() }}</td>
                <td>{{ $item->dateValue() }}</td>
                <td><span class="badge badge-info">{{ $item->statusTitle() }}</span></td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-3">Пока пусто</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
```

**Проверка:** обычный пользователь на `/admin` получает 403;
из «Новая» нельзя прыгнуть в «Завершено».
