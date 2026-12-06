<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Livewire;
use MaliSahin89\DemoMode\Facades\DemoMode;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\TestCase;

class LivewireProtectionTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return array_merge(parent::getPackageProviders($app), array_filter([
            \Livewire\LivewireServiceProvider::class,
            \Filament\Support\SupportServiceProvider::class,
            \Filament\Notifications\NotificationsServiceProvider::class,
        ], 'class_exists'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(Livewire::class)) {
            $this->markTestSkipped('Livewire kurulu değil.');
        }
    }

    public function test_normal_mode_saves(): void
    {
        Livewire::test(PostForm::class)->set('title', 'a')->call('save');
        $this->assertDatabaseHas('posts', ['title' => 'a']);
    }

    public function test_eloquent_create_blocked_with_notification(): void
    {
        $this->enableDemo();

        Livewire::test(PostForm::class)->set('title', 'a')->call('save')->assertOk();

        $this->assertDatabaseCount('posts', 0);
        Notification::assertNotified('Demo modunda bu işlem gerçekleştirilemez.');
    }

    public function test_update_and_delete_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();

        Livewire::test(PostForm::class)->call('rename', $p->id)->assertOk();
        Livewire::test(PostForm::class)->call('remove', $p->id)->assertOk();

        $this->assertDatabaseHas('posts', ['id' => $p->id, 'title' => 'orig', 'deleted_at' => null]);
    }

    public function test_manual_guard_for_query_builder(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();

        Livewire::test(PostForm::class)->call('bulkRename')->assertOk();

        $this->assertDatabaseHas('posts', ['id' => $p->id, 'title' => 'orig']);
    }

    public function test_search_and_render_work_in_demo(): void
    {
        Post::create(['title' => 'laravel']);
        Post::create(['title' => 'php']);
        $this->enableDemo();

        Livewire::test(PostForm::class)
            ->set('search', 'lara')
            ->assertSee('laravel')
            ->assertDontSee('php');
    }

    public function test_other_exceptions_still_propagate(): void
    {
        $this->expectException(\RuntimeException::class);
        Livewire::test(PostForm::class)->call('boom');
    }
}

class PostForm extends Component
{
    public string $title = '';

    public string $search = '';

    public function save(): void
    {
        Post::create(['title' => $this->title]);
    }

    public function rename(int $id): void
    {
        Post::findOrFail($id)->update(['title' => 'changed']);
    }

    public function remove(int $id): void
    {
        Post::findOrFail($id)->delete();
    }

    public function bulkRename(): void
    {
        DemoMode::preventWrites();
        DB::table('posts')->update(['title' => 'changed']);
    }

    public function boom(): void
    {
        throw new \RuntimeException('başka hata');
    }

    public function render(): string
    {
        $posts = Post::where('title', 'like', "%{$this->search}%")->pluck('title')->implode(', ');

        return "<div>{$posts}</div>";
    }
}
