<?php

namespace App\Services;

use App\Models\BuildProgress;
use App\Models\BuildStep;
use App\Models\CapstoneSubmission;
use App\Models\Drill;
use App\Models\DrillProgress;
use App\Models\ExamSession;
use App\Models\Lab;
use App\Models\LabSubmission;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserState;

/**
 * Интенсив на 14 дней: превращает конфиг в список задач с реальным статусом.
 *
 * Прогресс берётся из тех же таблиц, что и обычный план, — отдельного
 * хранилища нет. Поэтому галочка в уроке сразу закрывает задачу дня.
 */
class IntensivePlan
{
    public function build(User $user): array
    {
        $state = [
            'lessons' => $this->doneLessons($user),
            'build' => BuildProgress::where('user_id', $user->id)->pluck('build_step_id')->all(),
            'labs' => LabSubmission::where('user_id', $user->id)
                ->where('status', 'passed')
                ->pluck('lab_id')
                ->unique()
                ->all(),
            'drills' => DrillProgress::where('user_id', $user->id)
                ->where('passes', '>', 0)
                ->pluck('drill_id')
                ->all(),
            'exam' => ExamSession::where('user_id', $user->id)->whereNotNull('finished_at')->exists(),
            'audit' => CapstoneSubmission::where('user_id', $user->id)->exists(),
        ];

        $days = [];
        $number = 0;

        foreach (config('intensive.days', []) as $day) {
            $number++;
            $tasks = [];

            foreach ($day['tasks'] as $task) {
                $resolved = $this->resolve($task, $state);

                if ($resolved !== null) {
                    $tasks[] = $resolved;
                }
            }

            $done = collect($tasks)->where('done', true)->count();
            $total = count($tasks);

            $days[] = [
                'num' => $number,
                'title' => $day['title'],
                'focus' => $day['focus'],
                'tasks' => $tasks,
                'minutes' => collect($tasks)->sum('minutes'),
                'done' => $done,
                'total' => $total,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'complete' => $total > 0 && $done === $total,
            ];
        }

        $current = null;
        foreach ($days as $day) {
            if (! $day['complete']) {
                $current = $day['num'];
                break;
            }
        }

        $doneAll = collect($days)->sum('done');
        $totalAll = collect($days)->sum('total');

        // Дни до экзамена считаем по Москве — как в основном плане.
        $examDate = \Illuminate\Support\Carbon::parse(config('exam.date'), 'Europe/Moscow')->startOfDay();
        $today = \Illuminate\Support\Carbon::now('Europe/Moscow')->startOfDay();

        return [
            'days' => $days,
            'current' => $current,
            'done' => $doneAll,
            'total' => $totalAll,
            'percent' => $totalAll > 0 ? (int) round($doneAll / $totalAll * 100) : 0,
            'minutes' => collect($days)->sum('minutes'),
            'finished' => $current === null,
            'daysLeft' => max(0, (int) round($today->diffInDays($examDate))),
        ];
    }

    /** Собирает задачу дня: заголовок, ссылку, минуты и статус. */
    private function resolve(array $task, array $state): ?array
    {
        $type = $task['type'];

        if ($type === 'exam') {
            return [
                'type' => 'exam',
                'title' => 'Полный прогон по таймеру 4:00',
                'meta' => 'Случайная тема, без подсказок',
                'minutes' => 240,
                'url' => route('exam.index'),
                'done' => $state['exam'],
            ];
        }

        if ($type === 'audit') {
            return [
                'type' => 'audit',
                'title' => 'Проверить проект по 75-балльной шкале',
                'meta' => 'Чек-лист и разбор слабых мест',
                'minutes' => 25,
                'url' => route('capstone.index'),
                'done' => $state['audit'],
            ];
        }

        $slug = $task['slug'] ?? '';

        if ($slug === '') {
            return null;
        }

        return match ($type) {
            'lesson' => $this->lessonTask($slug, $state['lessons']),
            'build' => $this->buildTask($slug, $state['build']),
            'lab' => $this->labTask($slug, $state['labs']),
            'drill' => $this->drillTask($slug, $state['drills']),
            default => null,
        };
    }

    private function lessonTask(string $slug, array $done): ?array
    {
        $lesson = Lesson::where('slug', $slug)->where('is_published', true)->first();

        if ($lesson === null) {
            return null;
        }

        return [
            'type' => 'lesson',
            'title' => $lesson->title,
            'meta' => 'Урок · ' . $lesson->minutes . ' мин',
            'minutes' => (int) $lesson->minutes,
            'url' => route('app') . '#/lesson/' . $lesson->slug,
            'done' => in_array($lesson->slug, $done, true),
        ];
    }

    private function buildTask(string $slug, array $done): ?array
    {
        $step = BuildStep::where('slug', $slug)->first();

        if ($step === null) {
            return null;
        }

        return [
            'type' => 'build',
            'title' => 'Шаг сборки: ' . $step->title,
            'meta' => 'Сборка · ' . $step->minutes . ' мин',
            'minutes' => (int) $step->minutes,
            'url' => route('build.show', $step->slug),
            'done' => in_array($step->id, $done, true),
        ];
    }

    private function labTask(string $slug, array $done): ?array
    {
        $lab = Lab::where('slug', $slug)->where('is_published', true)->first();

        if ($lab === null) {
            return null;
        }

        return [
            'type' => 'lab',
            'title' => $lab->title,
            'meta' => 'Лабораторная · ' . $lab->minutes . ' мин',
            'minutes' => (int) $lab->minutes,
            'url' => route('labs.show', $lab->slug),
            'done' => in_array($lab->id, $done, true),
        ];
    }

    private function drillTask(string $slug, array $done): ?array
    {
        $drill = Drill::where('slug', $slug)->where('is_published', true)->first();

        if ($drill === null) {
            return null;
        }

        return [
            'type' => 'drill',
            'title' => $drill->title,
            'meta' => 'Тренажёр · ' . $drill->minutes . ' мин',
            'minutes' => (int) $drill->minutes,
            'url' => route('drills.show', $drill->slug),
            'done' => in_array($drill->id, $done, true),
        ];
    }

    /** Уроки отмечаются в user_states.data.done — как в основном плане. */
    private function doneLessons(User $user): array
    {
        $state = UserState::where('user_id', $user->id)->value('data');
        $done = is_array($state) ? ($state['done'] ?? []) : [];

        return array_keys(array_filter($done));
    }
}
