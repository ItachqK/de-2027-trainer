<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/practice')->assertRedirect(route('login'));
    }

    public function test_page_shows_audit_of_real_folder(): void
    {
        $dir = storage_path('framework/testing/practice-page-'.uniqid());
        mkdir($dir.'/config', 0777, true);
        file_put_contents(
            $dir.'/config/site.php',
            "<?php return ['application' => ['user_fk' => 'id_user'], 'review' => null, 'labels' => ['application_plural' => 'Заявки']];"
        );

        config(['handbook.practice_path' => $dir]);

        $student = User::factory()->create();

        try {
            $this->actingAs($student)
                ->get('/practice')
                ->assertOk()
                ->assertSee('Факты, не галочки')
                ->assertSee('Схема в конфиге')
                ->assertSee('Проверено пунктов')
                ->assertDontSee('Папка проекта не найдена');
        } finally {
            unlink($dir.'/config/site.php');
            rmdir($dir.'/config');
            rmdir($dir);
        }
    }

    public function test_page_reports_missing_folder(): void
    {
        config(['handbook.practice_path' => 'C:/no/such/practice']);

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get('/practice')
            ->assertOk()
            ->assertSee('Папка проекта не найдена');
    }
}
