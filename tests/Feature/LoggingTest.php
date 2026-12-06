<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\Fixtures\VisitorLog;
use MaliSahin89\DemoMode\Tests\TestCase;

/**
 * Demo modunda log yazımı engellenmemeli; iş verileri engellenmeli.
 */
class LoggingTest extends TestCase
{
    protected string $logFile;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->logFile = sys_get_temp_dir().'/demo-mode-'.uniqid().'.log';
        $app['config']->set('logging.default', 'single');
        $app['config']->set('logging.channels.single', ['driver' => 'single', 'path' => $this->logFile]);

        // En sıkı kurulum: tüm katmanlar açık.
        $app['config']->set('demo-mode.protection.database', true);
        $app['config']->set('demo-mode.except_models', [VisitorLog::class]);
        $app['config']->set('demo-mode.except_tables', ['sessions', 'error_logs']);
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        Schema::create('error_logs', function (Blueprint $t) {
            $t->id();
            $t->string('message');
        });
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
        parent::tearDown();
    }

    public function test_file_logs_work_in_demo(): void
    {
        $this->enableDemo();

        Log::info('demo ziyareti');
        Log::error('bir hata');

        $content = file_get_contents($this->logFile);
        $this->assertStringContainsString('demo ziyareti', $content);
        $this->assertStringContainsString('bir hata', $content);
    }

    public function test_blocked_attempts_can_be_logged(): void
    {
        $this->enableDemo();

        try {
            Post::create(['title' => 'x']);
        } catch (\Throwable $e) {
            Log::warning('Engellendi: '.$e->getMessage());
        }

        $this->assertStringContainsString('Engellendi: Demo modunda', file_get_contents($this->logFile));
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_blocked_attempt_logged_when_channel_set(): void
    {
        $this->enableDemo();
        config(['demo-mode.log_channel' => 'single']);

        \Illuminate\Support\Facades\Route::post('/posts', fn () => Post::create(['title' => 'x']));
        $this->post('/posts?x=1')->assertForbidden();

        $content = file_get_contents($this->logFile);
        $this->assertStringContainsString('Demo modunda yazma denemesi engellendi.', $content);
        $this->assertStringContainsString('"method":"POST"', $content);
        $this->assertStringContainsString('/posts?x=1', $content);
    }

    public function test_no_logging_without_channel(): void
    {
        $this->enableDemo();

        try {
            Post::create(['title' => 'x']);
        } catch (\Throwable) {
        }

        $this->assertFileDoesNotExist($this->logFile);
    }

    public function test_database_log_channel_does_not_loop_and_is_written(): void
    {
        $this->enableDemo();
        config([
            'demo-mode.log_channel' => 'db',
            'logging.channels.db' => [
                'driver' => 'custom',
                'via' => fn () => new \Monolog\Logger('db', [new class extends \Monolog\Handler\AbstractProcessingHandler {
                    protected function write(\Monolog\LogRecord $record): void
                    {
                        // error_logs except_tables'ta DEĞİL varsayalım: posts'a yazmaya çalışsın
                        DB::table('posts')->insert(['title' => 'log: '.$record->message]);
                    }
                }]),
            ],
        ]);

        try {
            DB::table('posts')->insert(['title' => 'saldırı']);
            $this->fail('Engellenmeliydi');
        } catch (\MaliSahin89\DemoMode\Exceptions\DemoModeException) {
        }

        // Log kaydı yazıldı, asıl işlem yazılmadı, sonsuz döngü yok.
        $this->assertDatabaseHas('posts', ['title' => 'log: Demo modunda yazma denemesi engellendi.']);
        $this->assertDatabaseMissing('posts', ['title' => 'saldırı']);
    }

    public function test_db_logs_via_except_models_and_tables(): void
    {
        $this->enableDemo();

        VisitorLog::create(['ip' => '1.2.3.4']);                    // Eloquent log modeli
        DB::table('error_logs')->insert(['message' => 'hata']);       // Query Builder log tablosu

        $this->assertDatabaseCount('visitor_logs', 1);
        $this->assertDatabaseCount('error_logs', 1);

        // İş verisi yine engelli
        $this->expectException(\MaliSahin89\DemoMode\Exceptions\DemoModeException::class);
        DB::table('posts')->insert(['title' => 'x']);
    }
}
