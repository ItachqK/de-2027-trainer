@extends('labs.layout')

@section('title', 'Проверка practice.local')

@section('content')
  <section class="drill-hero">
    <div>
      <span class="kicker">проверка площадки · файлы · база · маршруты</span>
      <h1>Факты, не галочки</h1>
      <p class="lead">
        Тренажёр читает реальный проект <code>practice.local</code>: есть ли файлы, подключён ли
        AdminLTE, починена ли база, создан ли администратор. Отметки в учебнике не учитываются —
        только то, что действительно лежит на диске.
      </p>

      <div class="btn-row" style="margin-top:18px">
        <a class="btn btn-accent" href="{{ route('practice.index') }}">Проверить заново</a>
        <a class="btn btn-ghost" href="{{ route('handbook.index') }}">К учебнику</a>
      </div>
    </div>

    <div class="drill-hero-stat">
      <span>готово</span>
      <b>{{ $audit['percent'] }}%</b>
      <small>{{ $audit['done'] }} из {{ $audit['total'] }} разделов</small>
    </div>
  </section>

  @if (! $audit['enabled'])
    <div class="lab-note" style="border-left-color: var(--danger)">
      <strong>Папка проекта не найдена.</strong>
      Искал по пути <code>{{ $audit['path'] }}</code>. Создай площадку или укажи другой путь
      в <code>config/handbook.php</code> → <code>practice_path</code>.
    </div>
  @else
    <div class="lab-note">
      <strong>Где смотрю:</strong> <code>{{ $audit['path'] }}</code>.
      База: {{ $audit['db'] ? 'подключена' : 'недоступна — проверь .env и MySQL' }}.
      Проверено пунктов: {{ $audit['factsOk'] }} из {{ $audit['facts'] }}.
    </div>

    <div class="practice-list">
      @foreach ($audit['chapters'] as $chapter)
        @php($chapterMeta = $meta[$chapter['slug']] ?? null)

        <article class="practice-item{{ $chapter['done'] ? ' is-done' : '' }}">
          <header class="practice-item-head">
            <span class="practice-item-state">{{ $chapter['done'] ? '✓' : '×' }}</span>
            <div>
              <h2>
                @if ($chapterMeta)
                  <a href="{{ route('handbook.show', $chapter['slug']) }}">{{ $chapterMeta['title'] }}</a>
                @else
                  {{ $chapter['title'] }}
                @endif
              </h2>
              <p>{{ $chapter['title'] }}</p>
            </div>
            <span class="practice-badge{{ $chapter['done'] ? ' is-ok' : '' }}">
              {{ $chapter['done'] ? 'готово' : 'не хватает' }}
            </span>
          </header>

          <ul class="practice-checks">
            @foreach ($chapter['checks'] as $check)
              <li class="{{ $check['ok'] ? 'is-ok' : 'is-fail' }}">
                <span class="practice-check-icon" aria-hidden="true">{{ $check['ok'] ? '✓' : '×' }}</span>
                <span>
                  {{ $check['label'] }}
                  @unless ($check['ok'])
                    <em>{{ $check['hint'] }}</em>
                  @endunless
                </span>
              </li>
            @endforeach
          </ul>
        </article>
      @endforeach
    </div>
  @endif

  <div class="lab-note">
    <strong>Как читать.</strong>
    Один раздел — одна глава учебника. Красный пункт — конкретное действие, а не «сделай лучше».
    Проверка не строже КИМ: если файл называется иначе, но делает то же — перепиши проверку
    в <code>app/Support/PracticeAudit.php</code>.
  </div>
@endsection
