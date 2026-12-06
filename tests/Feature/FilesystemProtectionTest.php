<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use MaliSahin89\DemoMode\Exceptions\DemoModeException;
use MaliSahin89\DemoMode\Facades\DemoMode;
use MaliSahin89\DemoMode\Filesystem\DemoFilesystemManager;
use MaliSahin89\DemoMode\Tests\TestCase;

class FilesystemProtectionTest extends TestCase
{
    protected string $root;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->root = sys_get_temp_dir().'/demo-mode-fs-'.uniqid();
        $app['config']->set('filesystems.disks.local', ['driver' => 'local', 'root' => $this->root.'/local']);
        $app['config']->set('filesystems.disks.public', ['driver' => 'local', 'root' => $this->root.'/public', 'url' => '/storage', 'visibility' => 'public']);
        $app['config']->set('filesystems.disks.logs', ['driver' => 'local', 'root' => $this->root.'/logs']);
        $app['config']->set('demo-mode.except_disks', ['logs']);
    }

    protected function defineRoutes($router): void
    {
        Route::post('/upload', function (Request $request) {
            $request->file('avatar')->move(public_path('uploads-test'), 'x.txt');

            return 'stored';
        });
        Route::post('/form', fn () => 'ok');
        Route::post('/api/telemetry', fn () => 'ok');
    }

    protected function tearDown(): void
    {
        app('files')->deleteDirectory($this->root);
        app('files')->deleteDirectory(public_path('uploads-test'));
        parent::tearDown();
    }

    private function assertBlocked(callable $fn): void
    {
        try {
            $fn();
            $this->fail('DemoModeException bekleniyordu');
        } catch (DemoModeException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_manager_is_replaced(): void
    {
        $this->assertInstanceOf(DemoFilesystemManager::class, app('filesystem'));
    }

    public function test_normal_mode_writes_work(): void
    {
        Storage::disk('public')->put('a.txt', 'x');
        Storage::disk('public')->copy('a.txt', 'b.txt');
        Storage::disk('public')->delete('a.txt');
        $this->assertTrue(Storage::disk('public')->exists('b.txt'));
    }

    public function test_writes_blocked_in_demo(): void
    {
        Storage::disk('public')->put('existing.txt', 'orig');
        $this->enableDemo();
        $disk = Storage::disk('public');

        $this->assertBlocked(fn () => $disk->put('new.txt', 'x'));
        $this->assertBlocked(fn () => $disk->putFile('dir', UploadedFile::fake()->create('a.pdf', 10)));
        $this->assertBlocked(fn () => UploadedFile::fake()->image('a.jpg')->store('avatars', 'public'));
        $this->assertBlocked(fn () => $disk->append('existing.txt', 'more'));
        $this->assertBlocked(fn () => $disk->delete('existing.txt'));
        $this->assertBlocked(fn () => $disk->move('existing.txt', 'moved.txt'));
        $this->assertBlocked(fn () => $disk->copy('existing.txt', 'copy.txt'));
        $this->assertBlocked(fn () => $disk->makeDirectory('newdir'));
        $this->assertBlocked(fn () => $disk->deleteDirectory('dir'));
        $this->assertBlocked(fn () => $disk->setVisibility('existing.txt', 'private'));
        $this->assertBlocked(fn () => Storage::put('default-disk.txt', 'x'));

        $this->assertSame('orig', $disk->get('existing.txt'));
        $this->assertFalse($disk->exists('new.txt'));
        $this->assertFalse($disk->exists('moved.txt'));
        $this->assertSame(['existing.txt'], $disk->allFiles());
    }

    public function test_reads_work_in_demo(): void
    {
        Storage::disk('public')->put('r.txt', 'hello');
        $this->enableDemo();
        $disk = Storage::disk('public');

        $this->assertTrue($disk->exists('r.txt'));
        $this->assertSame('hello', $disk->get('r.txt'));
        $this->assertSame(5, $disk->size('r.txt'));
        $this->assertSame('/storage/r.txt', $disk->url('r.txt'));
        $this->assertSame(['r.txt'], $disk->files());
        $this->assertSame(200, $disk->download('r.txt')->getStatusCode());
    }

    public function test_except_disk_writable(): void
    {
        $this->enableDemo();
        Storage::disk('logs')->append('app.log', 'line');
        $this->assertSame('line', Storage::disk('logs')->get('app.log'));
    }

    public function test_allow_writes_bypass(): void
    {
        $this->enableDemo();
        DemoMode::allowWrites(fn () => Storage::disk('public')->put('ok.txt', 'x'));
        $this->assertTrue(Storage::disk('public')->exists('ok.txt'));
    }

    public function test_native_move_upload_blocked_by_middleware(): void
    {
        $this->enableDemo();

        $this->post('/upload', ['avatar' => UploadedFile::fake()->create('shell.php', 1)])->assertForbidden();
        $this->assertFileDoesNotExist(public_path('uploads-test/x.txt'));

        $this->postJson('/upload', ['avatar' => UploadedFile::fake()->create('a.txt', 1)])
            ->assertForbidden()
            ->assertJson(['message' => 'Demo modunda bu işlem gerçekleştirilemez.']);
    }

    public function test_upload_works_in_normal_mode(): void
    {
        $this->post('/upload', ['avatar' => UploadedFile::fake()->create('a.txt', 1)])->assertOk();
        $this->assertFileExists(public_path('uploads-test/x.txt'));
    }

    public function test_requests_without_files_unaffected(): void
    {
        $this->enableDemo();
        $this->post('/form', ['name' => 'x'])->assertOk();
    }

    public function test_except_upload_paths(): void
    {
        $this->enableDemo();
        config(['demo-mode.except_upload_paths' => ['api/telemetry']]);
        $this->post('/api/telemetry', ['f' => UploadedFile::fake()->create('a.txt', 1)])->assertOk();
    }
}
