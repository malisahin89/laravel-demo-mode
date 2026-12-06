<?php

namespace MaliSahin89\DemoMode\Contracts;

use Illuminate\Database\Eloquent\Model;

interface DemoModeManager
{
    public function enabled(): bool;

    public function readonly(): bool;

    public function canWrite(): bool;

    public function preventWrites(): void;

    public function isExcluded(Model $model): bool;

    /**
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public function allowWrites(callable $callback): mixed;
}
