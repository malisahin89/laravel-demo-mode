<?php

namespace MaliSahin89\DemoMode\Filesystem;

use Illuminate\Filesystem\FilesystemManager;
use League\Flysystem\FilesystemAdapter as FlysystemAdapter;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Laravel'in FilesystemManager'ı; her diskin Flysystem adapter'ını GuardedAdapter ile sarar.
 * local, public, s3, ftp, sftp gibi tüm yerleşik sürücüler kapsanır.
 * Storage::extend() ile eklenen özel sürücüler kendi adapter'larını oluşturduğu için kapsam dışıdır.
 */
class DemoFilesystemManager extends FilesystemManager
{
    protected ?string $resolvingDisk = null;

    public static function fromExisting(FilesystemManager $existing, $app): static
    {
        $manager = new static($app);
        $manager->customCreators = $existing->customCreators;

        return $manager;
    }

    protected function resolve($name, $config = null)
    {
        $previous = $this->resolvingDisk;
        $this->resolvingDisk = $name;

        try {
            return parent::resolve($name, $config);
        } finally {
            $this->resolvingDisk = $previous;
        }
    }

    protected function createFlysystem(FlysystemAdapter $adapter, array $config)
    {
        $except = (array) $this->app['config']->get('demo-mode.except_disks', []);

        if ($this->resolvingDisk === null || ! in_array($this->resolvingDisk, $except, true)) {
            $adapter = new GuardedAdapter($adapter, $this->app->make(DemoModeManager::class));
        }

        return parent::createFlysystem($adapter, $config);
    }
}
