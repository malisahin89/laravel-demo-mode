<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use MaliSahin89\DemoMode\Exceptions\DemoModeException;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Facades\DemoMode;
use MaliSahin89\DemoMode\Tests\Fixtures\User;
use MaliSahin89\DemoMode\Tests\Fixtures\VisitorLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use MaliSahin89\DemoMode\Tests\TestCase;

class EloquentProtectionTest extends TestCase
{
    private function assertBlocked(callable $fn): void
    {
        try {
            $fn();
            $this->fail('DemoModeException bekleniyordu');
        } catch (DemoModeException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_normal_mode_crud_works(): void
    {
        $p = Post::create(['title' => 'a']);
        $p->update(['title' => 'b']);
        $p->delete();
        $p->restore();
        $p->forceDelete();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_create_blocked(): void
    {
        $this->enableDemo();
        $this->assertBlocked(fn () => Post::create(['title' => 'x']));
        $this->assertBlocked(fn () => (new Post(['title' => 'x']))->save());
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_update_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();
        $this->assertBlocked(fn () => $p->update(['title' => 'new']));
        $this->assertDatabaseHas('posts', ['id' => $p->id, 'title' => 'orig']);
    }

    public function test_delete_and_force_delete_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();
        $this->assertBlocked(fn () => $p->delete());
        $this->assertBlocked(fn () => $p->forceDelete());
        $this->assertDatabaseHas('posts', ['id' => $p->id, 'deleted_at' => null]);
    }

    public function test_restore_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $p->delete();
        $this->enableDemo();
        $this->assertBlocked(fn () => $p->restore());
        $this->assertSoftDeleted('posts', ['id' => $p->id]);
    }

    public function test_excluded_model_can_write(): void
    {
        $this->enableDemo();
        config(['demo-mode.except_models' => [VisitorLog::class]]);
        VisitorLog::create(['ip' => '1.1.1.1']);
        $this->assertDatabaseCount('visitor_logs', 1);
    }

    public function test_reads_work_in_demo(): void
    {
        Post::create(['title' => 'a']);
        $this->enableDemo();
        $this->assertSame(1, Post::where('title', 'a')->count());
    }

    public function test_increment_and_decrement_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();
        $this->assertBlocked(fn () => $p->increment('id'));
        $this->assertBlocked(fn () => $p->decrement('id'));
        $this->assertDatabaseHas('posts', ['id' => $p->id]);
    }

    public function test_touch_blocked(): void
    {
        $p = Post::create(['title' => 'orig']);
        $this->enableDemo();
        $this->assertBlocked(fn () => $p->touch());
    }

    public function test_remember_token_update_allowed(): void
    {
        $u = User::create(['name' => 'a', 'email' => 'a@a.test', 'password' => Hash::make('secret')]);
        $this->enableDemo();

        $this->assertTrue(Auth::attempt(['email' => 'a@a.test', 'password' => 'secret'], remember: true));
        $this->assertNotNull($u->fresh()->remember_token);

        Auth::logout(); // remember_token yenilenir
        $this->assertGuest();
    }

    public function test_remember_token_does_not_allow_other_columns(): void
    {
        $u = User::create(['name' => 'a', 'email' => 'a@a.test', 'password' => 'x']);
        $this->enableDemo();
        $this->assertBlocked(fn () => $u->forceFill(['remember_token' => 't', 'name' => 'hacked'])->save());
        $this->assertDatabaseHas('users', ['id' => $u->id, 'name' => 'a', 'remember_token' => null]);
    }

    public function test_new_model_with_only_allowed_attribute_still_blocked(): void
    {
        $this->enableDemo();
        $this->assertBlocked(fn () => (new User)->forceFill(['remember_token' => 't'])->save());
    }

    public function test_allow_writes_bypass(): void
    {
        $this->enableDemo();
        DemoMode::allowWrites(fn () => Post::create(['title' => 'ok']));
        $this->assertDatabaseCount('posts', 1);
        $this->assertBlocked(fn () => Post::create(['title' => 'no']));
    }
}
