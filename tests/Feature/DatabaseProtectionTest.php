<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use MaliSahin89\DemoMode\Exceptions\DemoModeException;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\Fixtures\User;
use MaliSahin89\DemoMode\Tests\TestCase;

class DatabaseProtectionTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('demo-mode.protection.database', true);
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

    public function test_bulk_and_raw_writes_blocked(): void
    {
        Post::create(['title' => 'a']);
        $this->enableDemo();

        $this->assertBlocked(fn () => Post::where('id', '>', 0)->update(['title' => 'x']));
        $this->assertBlocked(fn () => Post::query()->delete());
        $this->assertBlocked(fn () => DB::table('posts')->insert(['title' => 'x']));
        $this->assertBlocked(fn () => DB::statement('delete from posts'));
        $this->assertBlocked(fn () => (new Post(['title' => 'q']))->saveQuietly());

        $this->assertDatabaseHas('posts', ['title' => 'a']);
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_reads_allowed(): void
    {
        Post::create(['title' => 'a']);
        $this->enableDemo();
        $this->assertSame(1, DB::table('posts')->count());
        $this->assertCount(1, DB::select('select * from posts'));
    }

    public function test_except_tables_writable(): void
    {
        $this->enableDemo();
        DB::table('sessions')->insert(['id' => 's1', 'payload' => 'p']);
        DB::table('sessions')->where('id', 's1')->update(['payload' => 'q']);
        DB::table('sessions')->delete();
        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_login_with_remember_works(): void
    {
        User::create(['name' => 'a', 'email' => 'a@a.test', 'password' => Hash::make('secret')]);
        $this->enableDemo();
        $this->assertTrue(Auth::attempt(['email' => 'a@a.test', 'password' => 'secret'], true));
        Auth::logout();
        $this->assertGuest();
    }

    public function test_normal_mode_unaffected(): void
    {
        DB::table('posts')->insert(['title' => 'x']);
        Post::query()->update(['title' => 'y']);
        $this->assertDatabaseHas('posts', ['title' => 'y']);
    }
}
