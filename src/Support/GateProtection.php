<?php

namespace MaliSahin89\DemoMode\Support;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Demo modunda veri değiştiren yetkileri (create, update, delete...) Gate::before ile reddeder.
 *
 * - Filament: Resource'lar trait eklemeden korunur. Filament, policy olsun ya da olmasın
 *   her yetki kontrolünde Gate::before callback'lerini çağırır.
 * - Klasik uygulamalar: @can('update', $post), $this->authorize('delete', $post),
 *   Gate::allows('create', Post::class) demo modunda false döner.
 *
 * Yalnızca config('demo-mode.blocked_abilities') listesindeki yetki adları etkilenir;
 * 'view', 'viewAny' ve uygulamaya özel yetkiler aynen çalışır.
 */
class GateProtection
{
    public function __construct(
        protected DemoModeManager $manager
    ) {}

    public function register(): void
    {
        Gate::before(function (?Authenticatable $user, string $ability) {
            if ($this->manager->canWrite()) {
                return null;
            }

            if (! in_array($ability, (array) config('demo-mode.blocked_abilities', []), true)) {
                return null;
            }

            return Response::deny(config('demo-mode.message'));
        });
    }
}
