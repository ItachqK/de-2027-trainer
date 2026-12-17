<?php

namespace Tests\Feature;

use App\Support\PracticeAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PracticeAuditTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = storage_path('framework/testing/practice-'.uniqid());
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->dir)) {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($it as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }

            rmdir($this->dir);
        }

        parent::tearDown();
    }

    private function write(string $rel, string $content): void
    {
        $path = $this->dir.'/'.$rel;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, $content);
    }

    private function chapter(array $audit, string $slug): array
    {
        foreach ($audit['chapters'] as $chapter) {
            if ($chapter['slug'] === $slug) {
                return $chapter;
            }
        }

        $this->fail('Нет раздела '.$slug);
    }

    public function test_missing_project_is_not_enabled(): void
    {
        $audit = (new PracticeAudit($this->dir.'/nope'))->run();

        $this->assertFalse($audit['enabled']);
        $this->assertSame(0, $audit['done']);
        $this->assertSame(0, $audit['percent']);
        $this->assertNotEmpty($audit['chapters']);
    }

    public function test_config_chapter_requires_all_fields(): void
    {
        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertFalse($this->chapter($audit, 'config')['done']);

        $this->write('config/site.php', "<?php return ['user_fk' => 'id_user'];");

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertFalse($this->chapter($audit, 'config')['done'], 'нет application_plural и review');

        $this->write(
            'config/site.php',
            "<?php return ['application' => ['user_fk' => 'id_user'], 'review' => null, 'labels' => ['application_plural' => 'Заявки']];"
        );

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertTrue($this->chapter($audit, 'config')['done']);
    }

    public function test_models_chapter_checks_methods(): void
    {
        foreach (['User', 'Application', 'Catalog', 'Status', 'Review'] as $model) {
            $this->write("app/Models/{$model}.php", '<?php class '.$model.' {}');
        }

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertFalse($this->chapter($audit, 'models')['done']);

        $this->write('app/Models/User.php', '<?php // $casts = [\'password\' => \'hashed\']');
        $this->write('app/Models/Application.php', '<?php // nextStatus canReview');

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertTrue($this->chapter($audit, 'models')['done']);
    }

    public function test_environment_chapter_checks_key_and_migrations(): void
    {
        $this->write('.env', "APP_KEY=\nDB_DATABASE=practice\n");
        $this->write('database/migrations/2014_10_12_000000_create_users_table.php', '<?php');

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertFalse($this->chapter($audit, 'env')['done']);

        $this->write('.env', "APP_KEY=base64:abcdef\nDB_DATABASE=practice\n");
        unlink($this->dir.'/database/migrations/2014_10_12_000000_create_users_table.php');

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertTrue($this->chapter($audit, 'env')['done']);
    }

    public function test_finish_counts_initial_commit(): void
    {
        $this->write('README.md', "# Портал\nАдмин: Admin26 / Demo20\n");
        $this->write('docs/ER.md', '# ER');

        $line = fn (string $kind) => "0000000000000000000000000000000000000000 abcdef1 Student <s@e.ru> 1 +0300\t{$kind}: msg";

        $this->write('.git/logs/HEAD', implode("\n", [$line('commit (initial)'), $line('commit')])."\n");

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertFalse($this->chapter($audit, 'finish')['done'], 'два коммита — мало');

        $this->write('.git/logs/HEAD', implode("\n", [$line('commit (initial)'), $line('commit'), $line('commit')])."\n");

        $audit = (new PracticeAudit($this->dir))->run();
        $this->assertTrue($this->chapter($audit, 'finish')['done'], 'три коммита, включая первый');
    }

    public function test_progress_is_counted_by_chapters(): void
    {
        $this->write('.env', "APP_KEY=base64:abcdef\nDB_DATABASE=practice\n");
        $this->write('vendor/autoload.php', '<?php');
        $this->write('artisan', '<?php');
        $this->write('routes/web.php', '<?php');

        $audit = (new PracticeAudit($this->dir))->run();

        $this->assertTrue($this->chapter($audit, 'flow')['done']);
        $this->assertGreaterThan(0, $audit['done']);
        $this->assertSame($audit['done'], count(array_filter($audit['chapters'], fn ($c) => $c['done'])));
    }
}
