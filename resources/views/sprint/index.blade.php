@extends('labs.layout')

@section('title', 'Спринт: 10 дней')

@section('content')
  @php($hours = (int) round(collect($days)->sum('minutes') / 60))
  <section class="drill-hero">
    <div>
      <span class="kicker">спринт · 10 дней · около {{ $hours }} ч · {{ $daysLeft }} дней до экзамена</span>
      <h1>10 дней: собрать проект</h1>
      <p class="lead">
        База и AdminLTE уже выданы. Остаётся код: связать чужую схему с моделями,
        закрыть страницы по ТЗ и собрать админку. Каждый день — конкретные задачи,
        а не «почитать про Laravel».
      </p>
    </div>
    <div class="drill-hero-stat">
      <span>сделано</span>
      <b>{{ $percent }}%</b>
      <small>{{ $done }} из {{ $total }} задач</small>
    </div>
  </section>

  <div class="lab-note">
    <strong>Чем отличается от интенсива.</strong>
    «Интенсив» учит курс: 65 задач по урокам. Здесь — сборка под экзамен, когда база и шаблон
    уже на руках: 10 дней по 2–3 часа, {{ $total }} задач. Медленный вариант —
    <a href="{{ route('intensive.index') }}">интенсив на 14 дней</a>.
  </div>

  <div class="lab-note">
    <strong>Про «пятёрку».</strong>
    Максимум — 75 баллов. Готовый шаблон закрывает 47 сразу: модули по ТЗ (6), безопасность (16),
    интерфейс (15), работа приложения (10). Технологии (3) — это README, ER и коммиты. Остальные
    25 — дизайн: единая концепция (11), современный вид и адаптив (10), требования к дизайну (4).
    Их шаблон не даёт: макет 390×844 и аккуратные мелочи делаешь сам.
  </div>

  @if ($current)
    <div class="study-note">
      <b>Сейчас день {{ $current }} из 10.</b>
      Ориентир — 2–3 часа. Не закрылся день за это время — закрой главное и иди дальше:
      на экзамене важнее сценарий, чем все галочки.
      <a href="#day-{{ $current }}">К текущему дню →</a>
    </div>
  @endif

  <section class="drill-group">
    <div class="drill-group-head">
      <h2>План</h2>
      <span>галочки сохраняются в аккаунте</span>
    </div>

    <div class="intensive-list">
      @foreach ($days as $day)
        <article id="day-{{ $day['num'] }}"
                 class="intensive-day{{ $day['num'] === $current ? ' is-current' : '' }}{{ $day['complete'] ? ' is-complete' : '' }}">
          <header class="intensive-day-head">
            <span class="intensive-day-n">{{ str_pad($day['num'], 2, '0', STR_PAD_LEFT) }}</span>
            <div>
              <h3>{{ $day['title'] }}</h3>
              <p>{{ $day['goal'] }}</p>
            </div>
            <span class="intensive-day-meta">
              <b><span data-day-done="{{ $day['num'] }}">{{ $day['done'] }}</span> / {{ $day['total'] }}</b>
              {{ $day['minutes'] }} мин
            </span>
          </header>

          <span class="bar"><i data-day-bar="{{ $day['num'] }}" style="width: {{ $day['percent'] }}%"></i></span>

          <p class="sprint-why"><b>Зачем.</b> {{ $day['why'] }}</p>

          <div class="sprint-tasks">
            @foreach ($day['tasks'] as $task)
              <label class="sprint-task{{ $task['done'] ? ' is-done' : '' }}" data-day="{{ $day['num'] }}">
                <input type="checkbox" data-task="{{ $task['id'] }}" @checked($task['done'])>
                <span>{{ $task['title'] }}</span>
              </label>
            @endforeach
          </div>
        </article>
      @endforeach
    </div>
  </section>

  <div class="lab-note">
    <strong>Правило десяти дней.</strong>
    День 10 — не новый материал, а сборка с нуля по памяти. Если на нём встал больше трёх раз,
    значит, рано идти на экзамен: повторяй дни 2–6, они несут всю логику.
  </div>

  <script>
    (function () {
      var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      var percentEl = document.querySelector('.drill-hero-stat b');
      var counterEl = document.querySelector('.drill-hero-stat small');

      function recalc(payload) {
        if (!payload) return;
        if (percentEl) percentEl.textContent = payload.percent + '%';
        if (counterEl) counterEl.textContent = payload.done + ' из ' + payload.total + ' задач';
      }

      function refreshDay(num) {
        var box = document.querySelector('[data-day="' + num + '"]');
        if (!box) return;

        var rows = document.querySelectorAll('[data-day="' + num + '"].sprint-task');
        var done = 0;

        rows.forEach(function (row) {
          var checked = row.querySelector('input').checked;
          row.classList.toggle('is-done', checked);
          if (checked) done++;
        });

        var out = document.querySelector('[data-day-done="' + num + '"]');
        if (out) out.textContent = done;

        var bar = document.querySelector('[data-day-bar="' + num + '"]');
        if (bar) bar.style.width = (rows.length ? Math.round(done / rows.length * 100) : 0) + '%';
      }

      document.querySelectorAll('[data-task]').forEach(function (input) {
        input.addEventListener('change', function () {
          var task = input.getAttribute('data-task');
          var day = input.closest('.sprint-task').getAttribute('data-day');

          fetch('/sprint/' + encodeURIComponent(task), {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': token,
              'Accept': 'application/json'
            },
            body: JSON.stringify({})
          })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (payload) {
              recalc(payload);
              refreshDay(day);
            })
            .catch(function () { /* офлайн — галочка останется до перезагрузки */ });
        });
      });
    })();
  </script>
@endsection