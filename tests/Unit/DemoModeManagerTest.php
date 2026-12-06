<?php

namespace MaliSahin89\DemoMode\Tests\Unit;

use MaliSahin89\DemoMode\DemoModeManager;
use MaliSahin89\DemoMode\Exceptions\DemoModeException;
use MaliSahin89\DemoMode\Facades\DemoMode;
use MaliSahin89\DemoMode\Tests\Fixtures\Post;
use MaliSahin89\DemoMode\Tests\Fixtures\VisitorLog;
use MaliSahin89\DemoMode\Tests\TestCase;

class DemoModeManagerTest extends TestCase
{
    public function test_disabled_by_default(): void
    {
        $this->assertFalse(DemoMode::enabled());
        $this->assertFalse(DemoMode::readonly());
        $this->assertTrue(DemoMode::canWrite());
        DemoMode::preventWrites(); // exception yok
    }

    public function test_enabled_readonly_blocks_writes(): void
    {
        $this->enableDemo();
        $this->assertTrue(DemoMode::enabled());
        $this->assertFalse(DemoMode::canWrite());

        try {
            DemoMode::preventWrites();
            $this->fail('Exception bekleniyordu');
        } catch (DemoModeException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame('Demo modunda bu işlem gerçekleştirilemez.', $e->getMessage());
        }
    }

    public function test_enabled_without_readonly_allows_writes(): void
    {
        $this->enableDemo(readonly: false);
        $this->assertTrue(DemoMode::enabled());
        $this->assertTrue(DemoMode::canWrite());
    }

    public function test_custom_message_and_code(): void
    {
        $this->enableDemo();
        config(['demo-mode.message' => 'Olmaz', 'demo-mode.response_code' => 423]);
        $this->expectException(DemoModeException::class);
        $this->expectExceptionMessage('Olmaz');
        DemoMode::preventWrites();
    }

    public function test_is_excluded(): void
    {
        config(['demo-mode.except_models' => [VisitorLog::class]]);
        $m = app(DemoModeManager::class);
        $this->assertTrue($m->isExcluded(new VisitorLog));
        $this->assertFalse($m->isExcluded(new Post));
    }

    public function test_container_bindings(): void
    {
        $this->assertSame(app(DemoModeManager::class), app('demo-mode'));
        $this->assertSame(app('demo-mode'), app(\MaliSahin89\DemoMode\Contracts\DemoModeManager::class));
    }
}
