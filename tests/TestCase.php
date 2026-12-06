<?php

namespace MaliSahin89\DemoMode\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use MaliSahin89\DemoMode\DemoModeServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [DemoModeServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('demo-mode.enabled', false);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->text('payload');
        });
        Schema::create('visitor_logs', function (Blueprint $t) {
            $t->id();
            $t->string('ip');
            $t->timestamps();
        });
    }

    protected function enableDemo(bool $readonly = true): void
    {
        config(['demo-mode.enabled' => true, 'demo-mode.readonly' => $readonly]);
    }
}
