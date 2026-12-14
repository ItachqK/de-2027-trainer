<?php

namespace App\Http\Controllers;

use App\Models\UserState;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SprintController extends Controller
{
    public function index(Request $request)
    {
        $days = $this->days($request->user());

        $total = collect($days)->sum('total');
        $done = collect($days)->sum('done');

        return view('sprint.index', [
            'days' => $days,
            'total' => $total,
            'done' => $done,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'daysLeft' => $this->daysLeft(),
            'current' => collect($days)->firstWhere('complete', false)['num'] ?? null,
        ]);
    }

    /** Отметка одной задачи: сохраняем в user_states.data.sprint. */
    public function toggle(Request $request, string $task)
    {
        $exists = collect(config('sprint.days'))
            ->flatMap(fn (array $day) => array_column($day['tasks'], 0))
            ->contains($task);

        abort_unless($exists, 404);

        $user = $request->user();
        $state = UserState::where('user_id', $user->id)->value('data');
        $state = is_array($state) ? $state : [];

        $sprint = $state['sprint'] ?? [];

        if (isset($sprint[$task])) {
            unset($sprint[$task]);
            $checked = false;
        } else {
            $sprint[$task] = true;
            $checked = true;
        }

        $state['sprint'] = $sprint;

        UserState::updateOrCreate(['user_id' => $user->id], ['data' => $state]);

        $total = collect(config('sprint.days'))->sum(fn (array $day) => count($day['tasks']));
        $done = count($sprint);

        return response()->json([
            'checked' => $checked,
            'done' => $done,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
        ]);
    }

    private function days($user): array
    {
        $state = UserState::where('user_id', $user->id)->value('data');
        $sprint = is_array($state) ? ($state['sprint'] ?? []) : [];

        $out = [];
        $n = 0;

        foreach (config('sprint.days', []) as $day) {
            $n++;

            $tasks = array_map(fn (array $task) => [
                'id' => $task[0],
                'title' => $task[1],
                'done' => isset($sprint[$task[0]]),
            ], $day['tasks']);

            $done = count(array_filter($tasks, fn (array $t) => $t['done']));
            $total = count($tasks);

            $out[] = [
                'num' => $n,
                'title' => $day['title'],
                'goal' => $day['goal'],
                'why' => $day['why'],
                'minutes' => $day['minutes'],
                'tasks' => $tasks,
                'done' => $done,
                'total' => $total,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'complete' => $total > 0 && $done === $total,
            ];
        }

        return $out;
    }

    private function daysLeft(): int
    {
        $exam = Carbon::parse(config('sprint.exam'), 'Europe/Moscow')->startOfDay();
        $today = Carbon::now('Europe/Moscow')->startOfDay();

        return max(0, (int) round($today->diffInDays($exam)));
    }
}