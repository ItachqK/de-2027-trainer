## 12.1 Чек-лист

1. `php artisan config:clear && php artisan site:prepare` — без ошибок.
2. `php artisan route:list` — 13 своих маршрутов, ошибок нет.
3. Вход `Admin26` / `Demo20` → `/admin`.
4. `/admin/applications` — фильтр, поиск, сортировка, пагинация.
5. Регистрация → заявка → статус → отзыв → повтор отклонён.
6. Пользователь на `/admin` → 403.
7. 390 / 768 / 1440 — нет горизонтальной прокрутки.
8. Консоль браузера чистая.
9. В базе пароли — `$2y$...`.

## 12.2 Коммиты

Все команды — в папке проекта (`cd C:\OSPanel\home\practice.local` или папка
домена на экзамене). Если git ругается на имя/почту, один раз выполни
`git config --global user.name "Имя Фамилия"` и
`git config --global user.email "you@example.ru"`.

```powershell
git init
git add .
git commit -m "Каркас и AdminLTE"
git add app config routes database
git commit -m "Модели, контроллеры, доработка схемы"
git add resources public
git commit -m "Виды, слайдер, дизайн"
```

Три коммита — минимум по КИМ, и они видны эксперту.

## 12.3 README

Создай файл `README.md` в корне проекта (`notepad README.md` из папки проекта;
в каркасе он уже есть — заменяем содержимое) и вставь текст. Для `practice.local`
замени `exam.local` на `practice.local`, базу `exam` на `practice`. Строки
`Admin26` / `Demo20` должны остаться — по ним проверяется README.

```markdown
# Портал «Учусь.РФ»

## Запуск
1. OpenServer 5, PHP 8.1, MySQL.
2. Домен exam.local, web_root → public.
3. Импорт demv5.sql в базу exam.
4. `php artisan config:clear && php artisan site:prepare`.

## Доступы
Админ: Admin26 / Demo20
Пользователь: регистрируется сам.

## Сценарий
Регистрация → заявка → смена статуса админом → отзыв.
```
