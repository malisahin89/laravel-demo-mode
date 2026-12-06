<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use Illuminate\Support\Facades\Route;
use MaliSahin89\DemoMode\Tests\TestCase;

class MiddlewareTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::post('/protected', fn () => 'ok')->middleware('demo.readonly');
        Route::post('/open', fn () => 'ok');
    }

    public function test_protected_route_works_in_normal_mode(): void
    {
        $this->post('/protected')->assertOk();
    }

    public function test_protected_route_blocked_in_demo(): void
    {
        $this->enableDemo();
        $this->post('/protected')->assertForbidden();
    }

    public function test_json_response(): void
    {
        $this->enableDemo();
        $this->postJson('/protected')
            ->assertForbidden()
            ->assertExactJson(['message' => 'Demo modunda bu işlem gerçekleştirilemez.']);
    }

    public function test_unprotected_route_unaffected(): void
    {
        $this->enableDemo();
        $this->post('/open')->assertOk();
    }
}
