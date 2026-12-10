<?php

namespace Tests\Feature;

use App\Models\BuildProgress;
use App\Models\BuildStep;
use App\Models\Drill;
use App\Models\DrillProgress;
use App\Models\Lab;
use App\Models\LabSubmission;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserState;
use App\Services\IntensivePlan;
use Database\Seeders\BuildStepSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\DrillSeeder;
use Database\Seeders\LabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntensiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourseSeeder::class);
        $this->seed(DrillSeeder::class);
        $this->seed(LabSeeder::class);
        $this->seed(BuildStepSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/intensive')->assertRedirect(route('login'));
    }

    public function test_page_shows_fourteen_days_and_zero_progress(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/intensive')
            ->assertOk()
            ->assertSee('Интенсив за 2 недели')
            ->assertSee('14 дней')
            ->assertSee('0%')
            ->assertSee('Сейчас идёт день 1 из 14');
    }

    /** План не должен ссылаться на уроки, которых нет в базе. */
    public function test_every_task_in_config_exists_in_database(): void
    {
        $missing = [];

        foreach (config('intensive.days') as $index => $day) {
            foreach ($day['tasks'] as $task) {
                $slug = $task['slug'] ?? null;

                if ($slug === null) {
                    continue;
                }

                $found = match ($task['type']) {
                    'lesson' => Lesson::where('slug', $slug)->exists(),
                    'build' => BuildStep::where('slug', $slug)->exists(),
                    'lab' => Lab::where('slug', $slug)->exists(),
                    'drill' => Drill::where('slug', $slug)->exists(),
                    default => false,
                };

                if (! $found) {
                    $missing[] = 'день ' . ($index + 1) . ': ' . $task['type'] . ' ' . $slug;
                }
            }
        }

        $this->assertSame([], $missing, 'В конфиге интенсива есть задачи без записи в базе');
    }

    public function test_plan_has_fourteen_days_and_real_tasks(): void
    {
        $student = User::factory()->create();
        $plan = app(IntensivePlan::class)->build($student);

        $this->assertCount(14, $plan['days']);
        $this->assertSame(1, $plan['current']);
        $this->assertGreaterThan(40, $plan['total']);
        $this->assertSame(0, $plan['percent']);
        $this->assertFalse($plan['finished']);
    }

    public function test_lesson_progress_closes_task_of_the_day(): void
    {
        $student = User::factory()->create();

        // Урок первого дня.
        $lesson = Lesson::where('slug', 'exam-format')->firstOrFail();
        UserState::create([
            'user_id' => $student->id,
            'data' => ['done' => [$lesson->slug => true]],
        ]);

        $plan = app(IntensivePlan::class)->build($student->fresh());
        $first = $plan['days'][0];

        $task = collect($first['tasks'])->firstWhere('type', 'lesson');
        $this->assertTrue($task['done']);
        $this->assertSame(1, $first['done']);
    }

    public function test_build_step_and_lab_and_drill_are_tracked(): void
    {
        $student = User::factory()->create();

        // Шаг сборки: добавляем его в первый день мысленно — проверяем через сервис.
        $step = BuildStep::where('slug', 'prepare')->firstOrFail();
        BuildProgress::create([
            'user_id' => $student->id,
            'build_step_id' => $step->id,
            'completed_at' => now(),
        ]);

        $lab = Lab::where('slug', 'html-application-card')->firstOrFail();
        LabSubmission::create([
            'user_id' => $student->id,
            'lab_id' => $lab->id,
            'code' => 'ok',
            'status' => 'passed',
            'results' => [],
            'attempts' => 1,
        ]);

        $drill = Drill::where('slug', 'conference-card')->firstOrFail();
        DrillProgress::create([
            'user_id' => $student->id,
            'drill_id' => $drill->id,
            'attempts' => 1,
            'passes' => 1,
            'streak' => 1,
            'last_passed_at' => now(),
            'next_review_at' => now()->addDay(),
        ]);

        $plan = app(IntensivePlan::class)->build($student->fresh());

        $all = collect($plan['days'])->flatMap(fn (array $day) => $day['tasks']);

        $this->assertTrue($all->firstWhere('type', 'build')['done']);
        $this->assertTrue($all->firstWhere('type', 'lab')['done']);
        $this->assertTrue($all->firstWhere('type', 'drill')['done']);
        $this->assertGreaterThan(0, $plan['percent']);
    }

    public function test_day_is_closed_only_when_every_task_is_done(): void
    {
        $student = User::factory()->create();
        $plan = app(IntensivePlan::class)->build($student);

        $first = $plan['days'][0];
        $this->assertFalse($first['complete']);

        // Закрываем все задачи первого дня.
        $lessons = collect($first['tasks'])->where('type', 'lesson')->pluck('title');
        $slugs = Lesson::whereIn('title', $lessons)->pluck('slug')->all();

        UserState::create([
            'user_id' => $student->id,
            'data' => ['done' => array_fill_keys($slugs, true)],
        ]);

        $plan = app(IntensivePlan::class)->build($student->fresh());

        $this->assertTrue($plan['days'][0]['complete']);
        $this->assertSame(2, $plan['current']);
    }

    public function test_plan_page_links_to_intensive(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/plan')
            ->assertOk()
            ->assertSee('Интенсив на 2 недели')
            ->assertSee(route('intensive.index'));
    }
}
