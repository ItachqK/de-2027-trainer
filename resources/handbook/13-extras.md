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

**Куда вставить:** в `resources/views/applications/index.blade.php` перед
`<div class="card">` с таблицей (сразу после кнопки «Новая») — тогда слайдер
видит пользователь в кабинете.

**Откуда картинки:** нужны четыре файла в `public/img/slides/`: `slide-1.png` …
`slide-4.png` (подойдут и `.jpg`) — все одного размера, например 1600×560.
В `practice.local` папки `img/slides` нет — создай её и скопируй готовые PNG
из эталона:

```powershell
mkdir public\img\slides
copy C:\OSPanel\home\universal.local\public\img\slides\*.png public\img\slides\
```

Проверка: `dir public\img\slides` — четыре файла (`slide-1.png` … `slide-4.png`).
Можно нарисовать свои: генератор на PHP GD — `universal.local\docs\make-slides.php`.
Фото не обязательны.

## 11.2 toastr

В `layouts/app.blade.php` из главы 12 этот `<script>` уже есть перед закрывающим
`</body>` — отдельно ничего вставлять не нужно. Если layout делал без него,
добавь в конец `layouts/app.blade.php`:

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
390×844 — в `universal.local\public\mockup`; скопировать можно так:

```powershell
mkdir public\mockup
copy C:\OSPanel\home\universal.local\public\mockup\*.html public\mockup\
```

## 11.4 Мелочи

- `prefers-reduced-motion` — отключение анимаций;
- `table-responsive` — таблицы на телефоне;
- пустые состояния: «Заявок пока нет»;
- ER-диаграмма: файл `docs\ER.md` (образец — `universal.local\docs\ER.md`,
  рядом `er.svg`; создать: `notepad docs\ER.md` из папки проекта).
