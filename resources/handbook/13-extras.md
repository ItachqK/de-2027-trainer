## 11.1 Слайдер (обязателен: Модуль 2 п. 3)

Четыре картинки одного размера, 3 секунды, стрелки:

```blade
<div id="cabinetSlider" class="carousel slide mb-4" data-ride="carousel" data-interval="3000">
  <ol class="carousel-indicators">
    @for ($i = 0; $i < 4; $i++)
      <li data-target="#cabinetSlider" data-slide-to="{{ $i }}" @class(['active' => $i === 0])></li>
    @endfor
  </ol>
  <div class="carousel-inner">
    @for ($i = 1; $i <= 4; $i++)
      <div class="carousel-item @if ($i === 1) active @endif">
        <img src="{{ asset("img/slides/slide-{$i}.png") }}" class="d-block w-100" alt="Слайд {{ $i }}">
      </div>
    @endfor
  </div>
  <a class="carousel-control-prev" href="#cabinetSlider" role="button" data-slide="prev">
    <span class="carousel-control-prev-icon"></span><span class="sr-only">Назад</span>
  </a>
  <a class="carousel-control-next" href="#cabinetSlider" role="button" data-slide="next">
    <span class="carousel-control-next-icon"></span><span class="sr-only">Вперёд</span>
  </a>
</div>
```

Положи четыре файла в `public/img/slides/`: `slide-1.png` … `slide-4.png`
(подойдут и `.jpg`) — все одного размера, например 1600×560. В `practice.local`
папки `img/slides` нет, создай её. Готовые типографические PNG и генератор
`make-slides.php` (PHP GD) лежат в эталоне: `universal.local\public\img\slides`
и `universal.local\docs\make-slides.php` — можно взять их или нарисовать свои.
Фото не обязательны.

Слайдер вставляется в `resources/views/applications/index.blade.php` перед
таблицей заявок — тогда его видит пользователь в кабинете.

## 11.2 toastr

В layout после редиректа:

```blade
<script>
  if (window.toastr) {
    toastr.options = { positionClass: 'toast-top-right', timeOut: 3500, closeButton: true };
    @if (session('success')) toastr.success(@json(session('success'))); @endif
  }
</script>
```

## 11.3 Макеты 390×844

Отдельные HTML в `public/mockup/`: `login.html`, `register.html`, `cabinet.html`,
`application.html`, `admin.html`, `index.html`. Это не страницы сайта —
это доказательство, что дизайн продуман под телефон.

В `practice.local` папки `public/mockup` нет — создай её и положи минимум три
HTML-файла (проверка «Площадки» ждёт не меньше трёх). Образец шести макетов
390×844 — в `universal.local\public\mockup`.

## 11.4 Мелочи

- `prefers-reduced-motion` — отключение анимаций;
- `table-responsive` — таблицы на телефоне;
- пустые состояния: «Заявок пока нет»;
- ER-диаграмма в `docs/`.
