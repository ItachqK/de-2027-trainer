<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SprintTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/sprint')->assertRedirect(route('login'));
    }

    public function test_page_shows_ten_days_and_zero_progress(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/sprint')
            ->assertOk()
            ->assertSee('10 дней: собрать проект')
            ->assertSee('Дамп и схема')
            ->assertSee('Прогон по памяти')
            ->assertSee('0%');
    }

    /** Каждая задача из конфига должна быть на странице. */
    public function test_every_task_is_rendered(): void
    {
        $student = User::factory()->create();

        $tasks = collect(config('sprint.days'))->flatMap(fn (array $day) => $day['tasks']);

        $response = $this->actingAs($student)->get('/sprint');

        foreach ($tasks as $task) {
            $response->assertSee('data-task="' . $task[0] . '"', false);
        }

        $this->assertGreaterThan(40, $tasks->count());
    }

    public function test_toggle_saves_and_removes_task(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->postJson('/sprint/import')
            ->assertOk()
            ->assertJson(['checked' => true])
            ->assertJsonPath('total', collect(config('sprint.days'))->sum(fn ($d) => count($d['tasks'])));

        $state = UserState::where('user_id', $student->id)->firstOrFail();
        $this->assertTrue($state->data['sprint']['import'] ?? false);

        // Повторный клик снимает галочку.
        $this->actingAs($student)->postJson('/sprint/import')->assertJson(['checked' => false]);

        $state = $student->fresh()->userState ?? UserState::where('user_id', $student->id)->first();
        $this->assertArrayNotHasKey('import', $state->data['sprint'] ?? []);
    }

    public function test_unknown_task_returns_404(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->postJson('/sprint/no-such-task')->assertNotFound();
    }

    /** Галочки спринта не должны затирать прогресс курса. */
    public function test_sprint_does_not_erase_course_progress(): void
    {
        $student = User::factory()->create();

        UserState::create([
            'user_id' => $student->id,
            'data' => ['done' => ['exam-format' => true]],
        ]);

        $this->actingAs($student)->postJson('/sprint/import')->assertOk();

        $state = UserState::where('user_id', $student->id)->firstOrFail();

        $this->assertTrue($state->data['done']['exam-format'] ?? false);
        $this->assertTrue($state->data['sprint']['import'] ?? false);
    }
}
