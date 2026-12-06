<?php

namespace MaliSahin89\DemoMode\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool enabled()
 * @method static bool readonly()
 * @method static bool canWrite()
 * @method static void preventWrites()
 * @method static bool isExcluded(\Illuminate\Database\Eloquent\Model $model)
 * @method static mixed allowWrites(callable $callback)
 *
 * @see \MaliSahin89\DemoMode\DemoModeManager
 */
class DemoMode extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'demo-mode';
    }
}
