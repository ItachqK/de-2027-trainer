@extends('labs.layout')

@section('title', 'Интенсив за 2 недели')

@section('content')
  @php($hours = (int) round($intensive['minutes'] / 60))
  <section class="drill-hero">
    <div>
      <span class="kicker">интенсив · 14 дней · около {{ $hours }} ч · {{ $intensive['daysLeft'] }} дней до экзамена</span>
      <h1>Интенсив за 2 недели</h1>
      <p class="lead">
        Тот же курс, но в сжатом порядке: сначала минимум, без которого сборка превращается
        в копирование, потом сборка проекта, потом дизайн и прогон. 27 часов заданий — при 2–3 часах в день это ровно две недели.
      </p>
    </div>
    <div class="drill-hero-stat">
      <span>пройдено</span>
      <b>{{ $intensive['percent'] }}%</b>
      <small>{{ $intensive['done'] }} из {{ $intensive['total'] }} задач</small>
    </div>
  </section>

  <div class="lab-note">
    <strong>Чем отличается от плана на 15 недель.</strong>
    Там теория идёт по модулям, здесь — только то, что нужно для экзаменационного проекта:
    {{ $intensive['total'] }} задач вместо всего курса. Лабораторные и задания, которых нет в плане,
    можно брать по желанию. Медленный вариант — <a href="{{ route('plan.index') }}">план на 15 недель</a>.
  </div>

  @if ($intensive['finished'])
    <div class="study-note">
      <b>Все 14 дней закрыты.</b>
      Осталось повторить речь на защиту и прогнать экзамен ещё раз на новой теме.
      <a href="{{ route('exam.index') }}">Прогон →</a>
    </div>
  @elseif ($intensive['current'])
    <div class="study-note">
      <b>Сейчас идёт день {{ $intensive['current'] }} из 14.</b>
      Ориентир — 2–3 часа. Если день не закрывается за это время, не растягивайте:
      закройте главное и переходите дальше, иначе к экзамену не дойдёте.
      <a href="#day-{{ $intensive['current'] }}">К текущему дню →</a>
    </div>
  @endif

  <div class="intensive-summary">
    <span>Дней закрыто: <b>{{ collect($intensive['days'])->where('complete', true)->count() }} из {{ count($intensive['days']) }}</b></span>
    <span>Часов на интенсив: <b>{{ $hours }}</b></span>
    <span>Задач: <b>{{ $intensive['total'] }}</b></span>
  </div>

  <section class="drill-group">
    <div class="drill-group-head">
      <h2>14 дней</h2>
      <span>галочка появляется сама, когда задача действительно сдана</span>
    </div>

    <div class="intensive-list">
      @foreach ($intensive['days'] as $day)
        <article id="day-{{ $day['num'] }}"
                 class="intensive-day{{ $day['num'] === $intensive['current'] ? ' is-current' : '' }}{{ $day['complete'] ? ' is-complete' : '' }}">
          <header class="intensive-day-head">
            <span class="intensive-day-n">{{ str_pad($day['num'], 2, '0', STR_PAD_LEFT) }}</span>
            <div>
              <h3>{{ $day['title'] }}</h3>
              <p>{{ $day['focus'] }}</p>
            </div>
            <span class="intensive-day-meta">
              <b>{{ $day['done'] }} / {{ $day['total'] }}</b>
              {{ $day['minutes'] }} мин
            </span>
          </header>

          <span class="bar"><i style="width: {{ $day['percent'] }}%"></i></span>

          <div class="drill-queue">
            @foreach ($day['tasks'] as $task)
              <a class="drill-row{{ $task['done'] ? ' is-done' : '' }}" href="{{ $task['url'] }}">
                <span class="drill-row-num">{{ $task['done'] ? '✓' : '+' }}</span>
                <span class="drill-row-body">
                  <b>{{ $task['title'] }}</b>
                  <small>{{ $task['meta'] }}</small>
                </span>
                <span class="drill-row-mode{{ $task['done'] ? ' is-done' : '' }}">{{ $task['done'] ? 'готово' : $task['minutes'] . ' мин' }}</span>
                <span class="drill-row-go">→</span>
              </a>
            @endforeach
          </div>
        </article>
      @endforeach
    </div>
  </section>

  <div class="lab-note">
    <strong>Что делать, если отстаёте.</strong>
    Не переносите дни — режьте задачи. На экзамене оценивают работающий сценарий,
    а не количество прочитанных уроков: сборка, прогон и аудит важнее теории.
  </div>
@endsection
