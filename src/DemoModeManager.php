<?php

namespace MaliSahin89\DemoMode;

use Illuminate\Database\Eloquent\Model;
use MaliSahin89\DemoMode\Contracts\DemoModeManager as DemoModeManagerContract;
use MaliSahin89\DemoMode\Exceptions\DemoModeException;

class DemoModeManager implements DemoModeManagerContract
{
    protected int $bypassDepth = 0;

    protected bool $logging = false;

    public function enabled(): bool
    {
        return (bool) config('demo-mode.enabled', false);
    }

    public function readonly(): bool
    {
        if (! $this->enabled() || ! config('demo-mode.readonly', true)) {
            return false;
        }

        if (! config('demo-mode.protect_console', true)
            && app()->runningInConsole()
            && ! app()->runningUnitTests()) {
            return false;
        }

        return true;
    }

    public function canWrite(): bool
    {
        return $this->bypassDepth > 0 || ! $this->readonly();
    }

    public function preventWrites(): void
    {
        if (! $this->canWrite()) {
            $this->logBlockedAttempt();

            throw DemoModeException::make();
        }
    }

    /**
     * Engellenen yazma denemesini log_channel ayarlıysa kaydeder.
     * Laravel HttpException'ları raporlamadığı için bu kayıt paket tarafından yazılır.
     */
    protected function logBlockedAttempt(): void
    {
        $channel = config('demo-mode.log_channel');

        if (blank($channel) || $this->logging) {
            return;
        }

        $this->logging = true;
        $this->bypassDepth++; // log kanalı veritabanına/diske yazıyorsa engellenmesin

        try {
            $context = [];

            $isHttp = ! app()->runningInConsole() || app()->runningUnitTests();

            if ($isHttp && app()->bound('request')) {
                $request = app('request');
                $context = [
                    'method' => $request->method(),
                    'url' => $request->fullUrl(),
                    'ip' => $request->ip(),
                    'user_id' => $request->user()?->getAuthIdentifier(),
                ];
            }

            \Illuminate\Support\Facades\Log::channel($channel)
                ->notice('Demo modunda yazma denemesi engellendi.', $context);
        } catch (\Throwable) {
            // Loglama hatası asıl korumayı asla engellememeli.
        } finally {
            $this->bypassDepth--;
            $this->logging = false;
        }
    }

    public function allowWrites(callable $callback): mixed
    {
        $this->bypassDepth++;

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
        }
    }

    public function isExcluded(Model $model): bool
    {
        foreach ((array) config('demo-mode.except_models', []) as $class) {
            if ($model instanceof $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Yalnızca izin verilen kolonları değiştiren bir güncelleme mi?
     *
     * @param  array<int, string>  $columns
     */
    public function onlyAllowedAttributes(array $columns): bool
    {
        $allowed = (array) config('demo-mode.allowed_attributes', []);

        return $columns !== [] && array_diff($columns, $allowed) === [];
    }
}
