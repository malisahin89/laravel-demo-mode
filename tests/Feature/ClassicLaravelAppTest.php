<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\TestCase;

/**
 * Filament/Livewire olmadan klasik Laravel uygulaması: Controller + Blade form.
 */
class ClassicLaravelAppTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('demo-mode.protection.database', true);
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->group(function () {
            Route::get('/posts/create', fn () => 'form');
            Route::post('/posts', function (Request $request) {
                Post::create(['title' => $request->input('title')]);

                return redirect('/posts/create')->with('success', 'Kaydedildi');
            });
            Route::put('/posts/{id}', function ($id, Request $request) {
                DB::table('posts')->where('id', $id)->update(['title' => $request->input('title')]);

                return 'updated';
            });
            Route::delete('/posts/{id}', function ($id) {
                Post::findOrFail($id)->delete();

                return 'deleted';
            });
            Route::post('/avatar', function (Request $request) {
                $request->file('avatar')->move(public_path('avatars-test'));

                return 'uploaded';
            });
            Route::get('/posts/{id}/delete', function ($id) {
                Post::findOrFail($id)->delete();

                return 'deleted';
            });
        });
    }

    protected function setUp(): void
    {
        parent::setUp();
        app('files')->deleteDirectory(public_path('avatars-test'));
    }

    protected function tearDown(): void
    {
        app('files')->deleteDirectory(public_path('avatars-test'));
        parent::tearDown();
    }

    public function test_normal_mode_form_works(): void
    {
        $this->post('/posts', ['title' => 'a'])->assertRedirect('/posts/create')->assertSessionHas('success');
        $this->assertDatabaseHas('posts', ['title' => 'a']);
    }

    public function test_form_post_redirects_back_with_message_and_old_input(): void
    {
        $this->enableDemo();

        $this->from('/posts/create')
            ->post('/posts', ['title' => 'Yeni yazı', 'password' => 'gizli'])
            ->assertRedirect('/posts/create')
            ->assertSessionHas('error', 'Demo modunda bu işlem gerçekleştirilemez.')
            ->assertSessionHasInput('title', 'Yeni yazı')
            ->assertSessionMissing('_old_input.password');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_put_and_delete_forms_redirect_back(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();

        $this->from('/posts')->put("/posts/{$p->id}", ['title' => 'x'])->assertRedirect('/posts')->assertSessionHas('error');
        $this->from('/posts')->delete("/posts/{$p->id}")->assertRedirect('/posts')->assertSessionHas('error');

        $this->assertDatabaseHas('posts', ['id' => $p->id, 'title' => 'orig', 'deleted_at' => null]);
    }

    public function test_upload_form_redirects_back(): void
    {
        $this->enableDemo();

        $this->from('/profile')
            ->post('/avatar', ['avatar' => UploadedFile::fake()->image('a.jpg')])
            ->assertRedirect('/profile')
            ->assertSessionHas('error');

        $this->assertDirectoryDoesNotExist(public_path('avatars-test'));
    }

    public function test_get_request_shows_403_page_not_redirect(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();

        $this->from('/posts')->get("/posts/{$p->id}/delete")->assertForbidden();
        $this->assertDatabaseHas('posts', ['id' => $p->id, 'deleted_at' => null]);
    }

    public function test_without_referer_shows_403(): void
    {
        $this->enableDemo();
        $this->post('/posts', ['title' => 'x'])->assertForbidden();
    }

    public function test_abort_mode_shows_403(): void
    {
        $this->enableDemo();
        config(['demo-mode.web_response' => 'abort']);
        $this->from('/posts/create')->post('/posts', ['title' => 'x'])->assertForbidden();
    }

    public function test_json_request_gets_json(): void
    {
        $this->enableDemo();
        $this->from('/posts/create')->postJson('/posts', ['title' => 'x'])
            ->assertForbidden()
            ->assertExactJson(['message' => 'Demo modunda bu işlem gerçekleştirilemez.']);
    }

    public function test_custom_flash_key(): void
    {
        $this->enableDemo();
        config(['demo-mode.flash_key' => 'demo_warning']);
        $this->from('/posts/create')->post('/posts', ['title' => 'x'])->assertSessionHas('demo_warning');
    }

    public function test_can_checks_hide_write_buttons_in_demo(): void
    {
        $user = \MaliSahin89\DemoMode\Tests\Fixtures\User::create(['name' => 'a', 'email' => 'a@a.test', 'password' => 'x']);
        \Illuminate\Support\Facades\Gate::define('delete', fn () => true);
        \Illuminate\Support\Facades\Gate::define('view-reports', fn () => true);
        $this->actingAs($user);

        $tpl = '@can("delete") EDIT @endcan @can("view-reports") REPORTS @endcan';
        $this->assertStringContainsString('EDIT', Blade::render($tpl));

        $this->enableDemo();
        $html = Blade::render($tpl);
        $this->assertStringNotContainsString('EDIT', $html);       // yazma yetkisi kapandı
        $this->assertStringContainsString('REPORTS', $html);       // uygulamaya özel yetki etkilenmedi
    }

    public function test_blade_directive(): void
    {
        $tpl = '@demomode DEMO @else NORMAL @enddemomode';

        $this->assertStringContainsString('NORMAL', Blade::render($tpl));

        $this->enableDemo();
        $this->assertStringContainsString('DEMO', Blade::render($tpl));
    }
}
