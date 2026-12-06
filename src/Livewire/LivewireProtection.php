<?php

namespace MaliSahin89\DemoMode\Livewire;

use MaliSahin89\DemoMode\Exceptions\DemoModeException;

/**
 * Livewire action'larında DemoModeException fırladığında 403 hata penceresi yerine
 * kullanıcıya bildirim gösterir.
 *
 * - Filament kuruluysa: kırmızı Filament bildirimi.
 * - Değilse: tarayıcıya "demo-mode-blocked" olayı ({ message }) gönderilir.
 *
 * İşlem yine engellenir; yalnızca hata gösterimi değişir.
 */
class LivewireProtection
{
    public function register(): void
    {
        \Livewire\on('exception', function ($component, \Throwable $e, callable $stopPropagation) {
            if (! $e instanceof DemoModeException) {
                return;
            }

            $stopPropagation();

            static::notify($component, $e->getMessage());
        });
    }

    public static function notify(object $component, string $message): void
    {
        if (class_exists(\Filament\Notifications\Notification::class)) {
            \Filament\Notifications\Notification::make()
                ->title($message)
                ->danger()
                ->send();

            return;
        }

        if (method_exists($component, 'dispatch')) {
            $component->dispatch('demo-mode-blocked', message: $message);
        }
    }
}
