<?php

namespace MaliSahin89\DemoMode\Tests\Feature;

use MaliSahin89\DemoMode\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_config_is_merged(): void
    {
        $this->assertTrue(config('demo-mode.readonly'));
        $this->assertSame(403, config('demo-mode.response_code'));
        $this->assertSame([], config('demo-mode.except_models'));
    }

    public function test_config_is_publishable(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'demo-mode-config', '--force' => true])->assertSuccessful();
        $this->assertFileExists(config_path('demo-mode.php'));
        @unlink(config_path('demo-mode.php'));
    }
}
