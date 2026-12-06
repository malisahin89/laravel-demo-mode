<?php

namespace MaliSahin89\DemoMode;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use MaliSahin89\DemoMode\Contracts\DemoModeManager as DemoModeManagerContract;
use MaliSahin89\DemoMode\Filesystem\DemoFilesystemManager;
use MaliSahin89\DemoMode\Livewire\LivewireProtection;
use MaliSahin89\DemoMode\Middleware\BlockUploads;
use MaliSahin89\DemoMode\Middleware\PreventWrites;
use MaliSahin89\DemoMode\Support\DatabaseProtection;
use MaliSahin89\DemoMode\Support\GateProtection;
use MaliSahin89\DemoMode\Support\ModelProtection;

class DemoModeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/demo-mode.php', 'demo-mode');

        $this->app->singleton(DemoModeManager::class);
        $this->app->alias(DemoModeManager::class, DemoModeManagerContract::class);
        $this->app->alias(DemoModeManager::class, 'demo-mode');
        $this->app->singleton(DatabaseProtection::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/demo-mode.php' => config_path('demo-mode.php'),
            ], 'demo-mode-config');
        }

        // Dinleyiciler her zaman kaydedilir; demo durumu her işlemde anlık kontrol edilir.
        if (config('demo-mode.protection.eloquent', true)) {
            $this->app->make(ModelProtection::class)->register();
        }

        if (config('demo-mode.protection.database', false)) {
            $this->app->make(DatabaseProtection::class)->register();
        }

        if (config('demo-mode.protection.gate', true)) {
            $this->app->make(GateProtection::class)->register();
        }

        if (config('demo-mode.protection.filesystem', true)) {
            $this->registerFilesystemProtection();
        }

        if (config('demo-mode.protection.uploads', true)) {
            $this->registerUploadProtection();
        }

        if (config('demo-mode.protection.livewire', true) && function_exists('Livewire\on')) {
            $this->app->make(LivewireProtection::class)->register();
        }

        // @demomode ... @enddemomode  (demo modu açıkken gösterilecek içerik, ör. bilgi çubuğu)
        $this->callAfterResolving('blade.compiler', function ($blade) {
            $blade->if('demomode', fn () => $this->app->make(DemoModeManager::class)->enabled());
        });

        if (config('demo-mode.protection.middleware', true)) {
            $this->app->make(Router::class)->aliasMiddleware('demo.readonly', PreventWrites::class);
        }
    }

    /**
     * Yükleme kontrolü session başladıktan sonra çalışmalı ki klasik formlar
     * hata mesajıyla geri dönebilsin. Bu yüzden web/api gruplarının sonuna eklenir.
     *
     * Ekleme RouteMatched anında yapılır: bu olay route middleware'leri toplanmadan hemen
     * önce tetiklenir ve o ana kadar bootstrap/app.php'deki withMiddleware() ayarları
     * uygulanmış olur (önceden eklenen middleware o ayarlar tarafından ezilebilir).
     * web/api grubunda olmayan route'larda kontrol doğrudan yapılır.
     */
    protected function registerUploadProtection(): void
    {
        Event::listen(RouteMatched::class, function (RouteMatched $event) {
            $router = $this->app->make(Router::class);
            $groups = $router->getMiddlewareGroups();

            foreach (BlockUploads::GROUPS as $group) {
                if (isset($groups[$group]) && ! in_array(BlockUploads::class, $groups[$group], true)) {
                    $router->pushMiddlewareToGroup($group, BlockUploads::class);
                }
            }

            if (array_intersect(BlockUploads::GROUPS, $event->route->gatherMiddleware()) === []) {
                $this->app->make(BlockUploads::class)->check($event->request);
            }
        });
    }

    protected function registerFilesystemProtection(): void
    {
        $this->app->extend('filesystem', function (FilesystemManager $manager, $app) {
            return $manager instanceof DemoFilesystemManager
                ? $manager
                : DemoFilesystemManager::fromExisting($manager, $app);
        });

        // Daha önce çözümlenmiş disk örnekleri korumasız olabilir.
        $this->app->forgetInstance('filesystem.disk');
        $this->app->forgetInstance('filesystem.cloud');
        Storage::clearResolvedInstance('filesystem');
    }
}
