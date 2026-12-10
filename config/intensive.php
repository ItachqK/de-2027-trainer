<?php

/*
|--------------------------------------------------------------------------
| Интенсив: 14 дней до экзамена
|--------------------------------------------------------------------------
|
| Альтернатива плану на 15 недель для тех, кто готовится в сжатые сроки.
| В каждом дне — конкретные уроки, шаги сборки, лабораторные и задания
| по слагам из базы. Порядок не случайный: сначала то, без чего сборка
| превращается в копирование, потом сборка, потом дизайн.
|
| Типы задач:
|   lesson — урок курса (прогресс в user_states.data.done)
|   build  — шаг сборки (таблица build_progress)
|   lab    — лабораторная (LabSubmission со статусом passed)
|   drill  — задание тренажёра (DrillProgress.passes > 0)
|   exam   — прогон по таймеру (ExamSession.finished_at)
|   audit  — проверка проекта по 75-балльной шкале (CapstoneSubmission)
|
| Если слага в базе нет, задача пропускается — план не сломается.
|
*/

return [

    'days' => [

        [
            'title' => 'Как устроен экзамен и рабочее место',
            'focus' => 'Понять, за что дают баллы, и поднять окружение один раз правильно',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'exam-format'],
                ['type' => 'lesson', 'slug' => 'terminal-basics'],
                ['type' => 'lesson', 'slug' => 'files-and-paths'],
                ['type' => 'lesson', 'slug' => 'install-php-composer'],
                ['type' => 'lesson', 'slug' => 'first-php-server'],
                ['type' => 'lesson', 'slug' => 'php-errors'],
                ['type' => 'lesson', 'slug' => 'workplace'],
            ],
        ],

        [
            'title' => 'HTML и CSS',
            'focus' => 'Страница, форма и сетка, которые не разваливаются на телефоне',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'http-html'],
                ['type' => 'lesson', 'slug' => 'forms-html'],
                ['type' => 'lesson', 'slug' => 'css-layout'],
                ['type' => 'lab', 'slug' => 'html-application-card'],
                ['type' => 'lab', 'slug' => 'css-responsive-grid'],
                ['type' => 'drill', 'slug' => 'conference-card'],
            ],
        ],

        [
            'title' => 'PHP: формы, сессии, вывод',
            'focus' => 'Принять данные, проверить, показать ошибку и не потерять введённое',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'php-syntax'],
                ['type' => 'lesson', 'slug' => 'php-forms'],
                ['type' => 'lesson', 'slug' => 'php-sessions'],
                ['type' => 'lab', 'slug' => 'php-register-validation'],
                ['type' => 'drill', 'slug' => 'php-login-check'],
            ],
        ],

        [
            'title' => 'База данных и SQL',
            'focus' => 'Три таблицы, внешние ключи и запрос, который не виснет',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'php-db'],
                ['type' => 'lesson', 'slug' => 'db-tables'],
                ['type' => 'lesson', 'slug' => 'db-relations-er'],
                ['type' => 'lab', 'slug' => 'sql-user-applications'],
                ['type' => 'lab', 'slug' => 'sql-join-applications'],
                ['type' => 'drill', 'slug' => 'sql-status-counts'],
            ],
        ],

        [
            'title' => 'Laravel: маршруты, Blade, Eloquent',
            'focus' => 'Понять путь запроса и перестать писать HTML внутри контроллера',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'laravel-install'],
                ['type' => 'lesson', 'slug' => 'laravel-routes'],
                ['type' => 'lesson', 'slug' => 'laravel-blade'],
                ['type' => 'lesson', 'slug' => 'laravel-eloquent'],
                ['type' => 'lab', 'slug' => 'laravel-migration'],
            ],
        ],

        [
            'title' => 'Laravel: миграции, валидация, вход',
            'focus' => 'Схема кодом, ошибки по-русски, вход через Auth::attempt',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'laravel-migrations'],
                ['type' => 'lesson', 'slug' => 'laravel-validation'],
                ['type' => 'lesson', 'slug' => 'laravel-auth'],
                ['type' => 'lab', 'slug' => 'laravel-validation'],
                ['type' => 'lab', 'slug' => 'laravel-auth'],
                ['type' => 'drill', 'slug' => 'laravel-auth-attempt'],
            ],
        ],

        [
            'title' => 'Сборка: каркас, база, модели',
            'focus' => 'Домен в OpenServer, база в phpMyAdmin, первые модели',
            'tasks' => [
                ['type' => 'build', 'slug' => 'prepare'],
                ['type' => 'build', 'slug' => 'database'],
                ['type' => 'build', 'slug' => 'models'],
                ['type' => 'lesson', 'slug' => 'laravel-admin-crud'],
                ['type' => 'drill', 'slug' => 'laravel-relations'],
            ],
        ],

        [
            'title' => 'Сборка: данные и страницы',
            'focus' => 'Сидеры с админом из задания, общий шаблон, регистрация',
            'tasks' => [
                ['type' => 'build', 'slug' => 'seeders'],
                ['type' => 'build', 'slug' => 'pages'],
                ['type' => 'build', 'slug' => 'registration'],
                ['type' => 'lesson', 'slug' => 'php-files'],
            ],
        ],

        [
            'title' => 'Сборка: заявки и админка',
            'focus' => 'Свои заявки, форма по ТЗ, статусы только вперёд',
            'tasks' => [
                ['type' => 'build', 'slug' => 'auth'],
                ['type' => 'build', 'slug' => 'applications'],
                ['type' => 'build', 'slug' => 'admin'],
                ['type' => 'drill', 'slug' => 'laravel-status-update'],
            ],
        ],

        [
            'title' => 'Сборка: проверка и сдача',
            'focus' => 'Тесты, полный сценарий и коммит — без этого работа не сдана',
            'tasks' => [
                ['type' => 'build', 'slug' => 'finish'],
                ['type' => 'lesson', 'slug' => 'build-check'],
                ['type' => 'lab', 'slug' => 'project-checklist'],
            ],
        ],

        [
            'title' => 'Дизайн 390×844',
            'focus' => 'Отдельные экраны под телефон, а не сжатый десктоп',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'mobile-layout'],
                ['type' => 'lesson', 'slug' => 'images'],
                ['type' => 'lesson', 'slug' => 'design-check'],
                ['type' => 'lab', 'slug' => 'mobile-screen'],
            ],
        ],

        [
            'title' => 'Адаптив и качество',
            'focus' => 'Сетка, микроанимации, доступность и чистый код',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'responsive-motion'],
                ['type' => 'lesson', 'slug' => 'a11y'],
                ['type' => 'lesson', 'slug' => 'code-quality'],
                ['type' => 'lesson', 'slug' => 'exam-plan'],
                ['type' => 'lesson', 'slug' => 'exam-mistakes'],
                ['type' => 'drill', 'slug' => 'grid-2-3'],
                ['type' => 'drill', 'slug' => 'grid-2-4'],
            ],
        ],

        [
            'title' => 'Прогон по таймеру',
            'focus' => '4 часа без подсказок — единственный честный замер',
            'tasks' => [
                ['type' => 'exam'],
            ],
        ],

        [
            'title' => 'Аудит, речь и резерв',
            'focus' => 'Добрать баллы по чек-листу, отрепетировать защиту или догнать отставание',
            'tasks' => [
                ['type' => 'lesson', 'slug' => 'exam-rehearsal'],
                ['type' => 'audit'],
            ],
        ],

    ],

];
