@extends('labs.layout')

@section('title', $chapter['title'])

@section('content')
  <nav class="handbook-crumbs" aria-label="Хлебные крошки">
    <a href="{{ route('handbook.index') }}">Учебник</a>
    <span>/</span>
    <span>глава {{ $chapter['num'] }} из {{ $total }}</span>
  </nav>

  <header class="handbook-head">
    <span class="kicker">глава {{ $chapter['num'] }} из {{ $total }} · {{ $chapter['minutes'] }} мин</span>
    <h1>{{ $chapter['title'] }}</h1>
    <p class="lead">{{ $chapter['lead'] }}</p>

    <ul class="handbook-checks handbook-checks-inline">
      @foreach ($chapter['checks'] as $check)
        <li>{{ $check }}</li>
      @endforeach
    </ul>

    <div class="btn-row handbook-actions">
      <button type="button"
              class="btn {{ $chapter['done'] ? 'btn-ghost' : 'btn-accent' }}"
              data-hb-toggle="{{ $chapter['slug'] }}"
              data-done="{{ $chapter['done'] ? '1' : '0' }}">
        {{ $chapter['done'] ? 'Пройдено — снять отметку' : 'Отметить пройденной' }}
      </button>
      <a class="btn btn-ghost" href="{{ route('handbook.index') }}">К списку глав</a>
    </div>
  </header>

  <article class="hb-prose">
    {!! $html !!}
  </article>

  <nav class="handbook-pager" aria-label="Соседние главы">
    @if ($prev)
      <a href="{{ route('handbook.show', $prev['slug']) }}">
        <span>← предыдущая</span>
        <b>{{ $prev['title'] }}</b>
      </a>
    @else
      <span></span>
    @endif

    @if ($next)
      <a href="{{ route('handbook.show', $next['slug']) }}" class="is-next">
        <span>следующая →</span>
        <b>{{ $next['title'] }}</b>
      </a>
    @endif
  </nav>

  <div class="lab-note">
    <strong>Проверка главы.</strong>
    Пункты сверху — что должно работать после шага. Если что-то не сходится,
    вернись к коду в тексте: почти все ошибки здесь — имя поля или кэш конфига.
  </div>

  <script>
    (function () {
      var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      var btn = document.querySelector('[data-hb-toggle]');

      if (!btn) { return; }

      btn.addEventListener('click', function () {
        var slug = btn.getAttribute('data-hb-toggle');

        fetch('/handbook/' + slug + '/done', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json'
          },
          body: '{}'
        })
          .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
          .then(function (data) {
            btn.classList.toggle('btn-accent', !data.checked);
            btn.classList.toggle('btn-ghost', data.checked);
            btn.textContent = data.checked ? 'Пройдено — снять отметку' : 'Отметить пройденной';
          })
          .catch(function () {});
      });
    })();
  </script>
@endsection
