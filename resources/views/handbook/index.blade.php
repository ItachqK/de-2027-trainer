@extends('labs.layout')

@section('title', 'Учебник: сборка с нуля')

@section('content')
  @php($hours = (int) round($minutes / 60))

  <section class="drill-hero">
    <div>
      <span class="kicker">учебник · {{ $total }} глав · около {{ $hours }} ч</span>
      <h1>Сборка с нуля</h1>
      <p class="lead">
        {{ $intro }}
        Отмечай пройденное, чтобы видеть, где остановился.
      </p>

      <div class="btn-row" style="margin-top:18px">
        @if ($next)
          <a class="btn btn-accent" href="{{ route('handbook.show', $next['slug']) }}">
            Продолжить: {{ $next['title'] }}
          </a>
        @endif
        <a class="btn btn-ghost" href="http://practice.local" target="_blank" rel="noopener">
          Открыть practice.local
        </a>
      </div>
    </div>

    <div class="drill-hero-stat">
      <span>пройдено</span>
      <b data-hb-percent>{{ $percent }}%</b>
      <small><span data-hb-done>{{ $done }}</span> из {{ $total }} глав</small>
    </div>
  </section>

  <div class="lab-note">
    <strong>Как читать.</strong>
    Сначала прочитать главу и повторить руками в <code>practice.local</code>, потом
    отметить. Отметки хранятся в аккаунте — можно вернуться с другого устройства.
  </div>

  <div class="lab-note">
    <strong>Готовый эталон.</strong>
    Рабочий вариант — <code>universal.local</code> (вход <code>Admin26</code> / <code>Demo20</code>).
    На экзамене его не будет: только каркас Laravel, SQL-дамп и AdminLTE. Поэтому
    учебник описывает сборку, а не перенос проекта.
  </div>

  <span class="bar handbook-bar" aria-hidden="true"><i data-hb-bar style="width: {{ $percent }}%"></i></span>

  <div class="handbook-list">
    @foreach ($items as $item)
      <article class="handbook-item{{ $item['done'] ? ' is-done' : '' }}"
               data-hb-item="{{ $item['slug'] }}">
        <div class="handbook-item-n">{{ str_pad($item['num'], 2, '0', STR_PAD_LEFT) }}</div>

        <div class="handbook-item-body">
          <h2><a href="{{ route('handbook.show', $item['slug']) }}">{{ $item['title'] }}</a></h2>
          <p>{{ $item['lead'] }}</p>
          <ul class="handbook-checks">
            @foreach ($item['checks'] as $check)
              <li>{{ $check }}</li>
            @endforeach
          </ul>
        </div>

        <div class="handbook-item-side">
          <span class="handbook-min">{{ $item['minutes'] }} мин</span>
          <label class="handbook-toggle">
            <input type="checkbox" data-hb="{{ $item['slug'] }}" @checked($item['done'])>
            <span>готово</span>
          </label>
        </div>
      </article>
    @endforeach
  </div>

  <div class="lab-note">
    <strong>Что дальше.</strong>
    Учебник — теория сборки. План по дням с такими же галочками — в
    <a href="{{ route('sprint.index') }}">спринте на 10 дней</a>,
    проверка готового проекта — в
    <a href="{{ route('capstone.index') }}">капстоуне</a>.
  </div>

  <script>
    (function () {
      var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      var percentEl = document.querySelector('[data-hb-percent]');
      var doneEl = document.querySelector('[data-hb-done]');
      var barEl = document.querySelector('[data-hb-bar]');

      document.querySelectorAll('[data-hb]').forEach(function (input) {
        input.addEventListener('change', function () {
          var slug = input.getAttribute('data-hb');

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
              input.checked = data.checked;

              var card = document.querySelector('[data-hb-item="' + slug + '"]');
              if (card) { card.classList.toggle('is-done', data.checked); }

              if (percentEl) { percentEl.textContent = data.percent + '%'; }
              if (doneEl) { doneEl.textContent = data.done; }
              if (barEl) { barEl.style.width = data.percent + '%'; }
            })
            .catch(function () { input.checked = !input.checked; });
        });
      });
    })();
  </script>
@endsection
