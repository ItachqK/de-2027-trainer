Создай контроллер и папку для видов:

```powershell
php artisan make:controller ApplicationController
mkdir resources\views\applications
```

## 7.1 Контроллер

Файл `app/Http/Controllers/ApplicationController.php` (заменяем целиком):

```php
<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Catalog;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()
            ->applications()
            ->with(['catalog', 'status'])
            ->orderByDesc(config('site.application.key', 'id'))
            ->paginate(10);

        return view('applications.index', compact('items'));
    }

    public function create()
    {
        return view('applications.create', [
            'catalog' => Catalog::orderBy(config('site.catalog.title'))->get(),
        ]);
    }

    public function store(Request $request)
    {
        $rules = [
            'catalog_id' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:today'],
        ];

        if (config('site.application.payment')) {
            $rules['payment'] = ['required', 'in:' . implode(',', config('site.payments'))];
        }

        if (config('site.application.comment')) {
            $rules['comment'] = ['nullable', 'string', 'max:500'];
        }

        foreach ((array) config('site.application.extra', []) as $column => $meta) {
            $rules['extra_' . $column] = explode('|', $meta['rule'] ?? 'nullable');
        }

        $data = $request->validate($rules, [
            'date.after_or_equal' => 'Дата не может быть в прошлом.',
            'catalog_id.required' => 'Выберите значение из списка.',
        ]);

        $firstStatus = \App\Models\Status::orderBy(config('site.status.key', 'id'))->first();

        $application = new Application();
        $application->{config('site.application.user_fk')} = $request->user()->getKey();
        $application->{config('site.application.catalog_fk')} = $data['catalog_id'];
        $application->{config('site.application.date')} = $data['date'];

        if (config('site.application.payment')) {
            $application->{config('site.application.payment')} = $data['payment'];
        }

        if (config('site.application.comment')) {
            $application->{config('site.application.comment')} = $data['comment'] ?? null;
        }

        foreach ((array) config('site.application.extra', []) as $column => $meta) {
            $application->{$column} = $data['extra_' . $column] ?? ($meta['default'] ?? null);
        }

        if ($firstStatus) {
            $application->{config('site.application.status_fk')} = $firstStatus->getKey();
        }

        $application->save();

        return redirect()->route('applications.index')->with('success', 'Заявка создана.');
    }
}
```

**Разбор:**

- `$request->user()->applications()` — только свои заявки. Это защита от
  просмотра чужих данных, её проверяют.
- `with([...])` — жадная загрузка связей: вместо 10 запросов будет 3.
- `after_or_equal:today` — дата не в прошлом, требование КИМ.
- `in:` строится из `config('site.payments')` — если в варианте оплаты нет,
  поле `payment` равно `null`, и правило не добавляется.
- Первый статус берём `orderBy('id')->first()` — это «Новая» в любом дампе.

## 7.2 Кабинет

> **Сначала каркас.** Оба вида ниже начинаются с `@extends('layouts.app')` и
> заполняют секции `title`, `heading`, `content`. Файл `layouts/app.blade.php`
> создаётся в части 10 «Каркас AdminLTE», поэтому к части 7 переходи после неё
> (в `practice.local` AdminLTE уже лежит в `public/adminlte`, останется создать
> сам layout и `public/css/site.css`). Иначе Laravel скажет
> `View [layouts.app] not found`.

Файл `resources/views/applications/index.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Мои заявки')
@section('heading', 'Мои заявки')

@section('content')
  <div class="mb-3">
    <a href="{{ route('applications.create') }}" class="btn btn-primary">
      <i class="fas fa-plus mr-1"></i>Новая
    </a>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped mb-0">
          <thead>
            <tr>
              <th>№</th>
              <th>{{ config('site.labels.catalog') }}</th>
              <th>{{ config('site.labels.date') }}</th>
              @if (config('site.application.payment')) <th>Оплата</th> @endif
              <th>Статус</th>
              @if (config('site.review')) <th>Отзыв</th> @endif
            </tr>
          </thead>
          <tbody>
            @forelse ($items as $item)
              <tr>
                <td>{{ $item->getKey() }}</td>
                <td>{{ $item->catalogTitle() }}</td>
                <td>{{ $item->dateValue() }}</td>
                @if (config('site.application.payment'))
                  <td>{{ $item->paymentValue() }}</td>
                @endif
                <td><span class="badge badge-info">{{ $item->statusTitle() }}</span></td>

                @if (config('site.review'))
                  <td>
                    @if ($item->hasReview())
                      <span class="text-muted small">{{ $item->review->textValue() }}</span>
                    @elseif ($item->canReview())
                      <details>
                        <summary class="text-primary" style="cursor:pointer">Оставить отзыв</summary>
                        <form method="POST" action="{{ route('applications.review', $item) }}" class="mt-2">
                          @csrf
                          <textarea name="text" rows="2" class="form-control form-control-sm mb-1"
                                    maxlength="{{ config('site.review.max') }}"
                                    placeholder="Как всё прошло?"></textarea>
                          <button class="btn btn-sm btn-primary">Отправить</button>
                        </form>
                      </details>
                    @else
                      <span class="text-muted small">После смены статуса</span>
                    @endif
                  </td>
                @endif
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-3">Заявок пока нет</td></tr>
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

## 7.3 Форма заявки

Файл `resources/views/applications/create.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Новая заявка')
@section('heading', 'Новая заявка')

@section('content')
  <div class="card card-primary">
    <form method="POST" action="{{ route('applications.store') }}">
      @csrf
      <div class="card-body">

        <div class="form-group">
          <label for="catalog_id">{{ config('site.labels.catalog') }}</label>
          <select id="catalog_id" name="catalog_id"
                  class="form-control @error('catalog_id') is-invalid @enderror">
            <option value="">— выберите —</option>
            @foreach ($catalog as $row)
              <option value="{{ $row->getKey() }}" @selected(old('catalog_id') == $row->getKey())>
                {{ $row->title() }}
              </option>
            @endforeach
          </select>
          @error('catalog_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
          <label for="date">{{ config('site.labels.date') }}</label>
          <input type="date" id="date" name="date" value="{{ old('date') }}"
                 class="form-control @error('date') is-invalid @enderror">
          <small class="form-text text-muted">Формат ДД.ММ.ГГГГ, не в прошлом.</small>
          @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        @if (config('site.application.payment'))
          <div class="form-group">
            <label for="payment">Оплата</label>
            <select id="payment" name="payment"
                    class="form-control @error('payment') is-invalid @enderror">
              @foreach (config('site.payments') as $option)
                <option value="{{ $option }}" @selected(old('payment') === $option)>
                  {{ $option }}
                </option>
              @endforeach
            </select>
            @error('payment') <div class="invalid-feedback">{{ $message }}</div> @enderror
          </div>
        @endif

      </div>
      <div class="card-footer">
        <button class="btn btn-primary">Отправить</button>
        <a href="{{ route('applications.index') }}" class="btn btn-default">Отмена</a>
      </div>
    </form>
  </div>
@endsection
```

**Проверка:** дата в прошлом → ошибка под полем, введённое осталось;
заявка появилась в списке со статусом «Новая».
