<?php

namespace MaliSahin89\DemoMode\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Eloquent model olaylarını dinleyerek yazma işlemlerini engeller.
 *
 * - saving:    create(), save(), update(), touch()
 * - updating:  increment()/decrement() (bunlar "saving" tetiklemez)
 * - deleting:  delete(), forceDelete()
 * - restoring: restore()
 *
 * saveQuietly(), toplu Builder işlemleri ve DB::table() olay tetiklemez;
 * bunlar için "protection.database" veya DemoMode::preventWrites() kullanın.
 */
class ModelProtection
{
    public function __construct(
        protected DemoModeManager $manager
    ) {}

    public function register(): void
    {
        foreach (['saving', 'updating', 'deleting', 'restoring'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $payload) use ($event) {
                $this->check($event, $payload[0] ?? null);
            });
        }
    }

    protected function check(string $event, mixed $model): void
    {
        // Normal modda maliyet: tek bir config okuması.
        if ($this->manager->canWrite()) {
            return;
        }

        if ($model instanceof Model) {
            if ($this->manager->isExcluded($model)) {
                return;
            }

            // Ör. "Beni hatırla" girişi: yalnızca remember_token değişiyor.
            if (in_array($event, ['saving', 'updating'], true)
                && $model->exists
                && $this->manager->onlyAllowedAttributes(array_keys($model->getDirty()))) {
                return;
            }
        }

        $this->manager->preventWrites();
    }
}
