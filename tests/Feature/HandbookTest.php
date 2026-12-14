<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/handbook')->assertRedirect(route('login'));
    }

    public function test_index_shows_all_chapters_and_zero_progress(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/handbook');

        $response->assertOk()
            ->assertSee('Сборка с нуля')
            ->assertSee('Как Laravel обрабатывает запрос')
            ->assertSee('Модели')
            ->assertSee('Проверка и сдача')
            ->assertSee('0%');

        $this->assertSame(15, count(config('handbook.chapters')));
    }

    /** Каждая глава из конфига должна быть ссылкой на странице. */
    public function test_every_chapter_has_link(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/handbook');

        foreach (config('handbook.chapters') as $chapter) {
            $response->assertSee(route('handbook.show', $chapter['slug']), false);
        }
    }

    public function test_chapter_renders_markdown_with_code(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/handbook/config');

        $response->assertOk()
            ->assertSee('config/site.php')
            ->assertSee('<pre><code', false)
            ->assertSee('v5-2026');
    }

    public function test_markdown_tables_are_rendered(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get('/handbook/config')
            ->assertOk()
            ->assertSee('<table>', false)
            ->assertSee('Зачем');
    }

    public function test_toggle_saves_and_removes_chapter(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->postJson('/handbook/models/done')
            ->assertOk()
            ->assertJson(['checked' => true])
            ->assertJsonPath('total', count(config('handbook.chapters')))
            ->assertJsonPath('done', 1);

        $state = UserState::where('user_id', $student->id)->firstOrFail();
        $this->assertTrue($state->data['handbook']['models'] ?? false);

        $this->actingAs($student)
            ->postJson('/handbook/models/done')
            ->assertJson(['checked' => false]);

        $state = UserState::where('user_id', $student->id)->firstOrFail();
        $this->assertArrayNotHasKey('models', $state->data['handbook'] ?? []);
    }

    public function test_unknown_chapter_returns_404(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/handbook/no-such-chapter')->assertNotFound();
        $this->actingAs($student)->postJson('/handbook/no-such-chapter/done')->assertNotFound();
    }

    /** Отметки учебника не должны затирать спринт и прогресс курса. */
    public function test_handbook_does_not_erase_other_progress(): void
    {
        $student = User::factory()->create();

        UserState::create([
            'user_id' => $student->id,
            'data' => [
                'done' => ['exam-format' => true],
                'sprint' => ['import' => true],
            ],
        ]);

        $this->actingAs($student)->postJson('/handbook/flow/done')->assertOk();

        $state = UserState::where('user_id', $student->id)->firstOrFail();

        $this->assertTrue($state->data['done']['exam-format'] ?? false);
        $this->assertTrue($state->data['sprint']['import'] ?? false);
        $this->assertTrue($state->data['handbook']['flow'] ?? false);
    }
}
