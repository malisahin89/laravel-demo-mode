<?php

namespace MaliSahin89\DemoMode\Filesystem;

use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use MaliSahin89\DemoMode\DemoModeManager;

/**
 * Flysystem adapter sarmalayıcı. Okuma işlemlerini aynen iletir,
 * demo modunda yazma/silme/taşıma işlemlerinde DemoModeException fırlatır.
 * Demo durumu her işlemde anlık kontrol edilir.
 */
class GuardedAdapter implements FilesystemAdapter
{
    public function __construct(
        protected FilesystemAdapter $adapter,
        protected DemoModeManager $manager,
    ) {}

    protected function guard(): void
    {
        $this->manager->preventWrites();
    }

    public function getInnerAdapter(): FilesystemAdapter
    {
        return $this->adapter;
    }

    // --- Yazma işlemleri ---

    public function write(string $path, string $contents, Config $config): void
    {
        $this->guard();
        $this->adapter->write($path, $contents, $config);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->guard();
        $this->adapter->writeStream($path, $contents, $config);
    }

    public function delete(string $path): void
    {
        $this->guard();
        $this->adapter->delete($path);
    }

    public function deleteDirectory(string $path): void
    {
        $this->guard();
        $this->adapter->deleteDirectory($path);
    }

    public function createDirectory(string $path, Config $config): void
    {
        $this->guard();
        $this->adapter->createDirectory($path, $config);
    }

    public function setVisibility(string $path, string $visibility): void
    {
        $this->guard();
        $this->adapter->setVisibility($path, $visibility);
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->guard();
        $this->adapter->move($source, $destination, $config);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->guard();
        $this->adapter->copy($source, $destination, $config);
    }

    // --- Okuma işlemleri ---

    public function fileExists(string $path): bool
    {
        return $this->adapter->fileExists($path);
    }

    public function directoryExists(string $path): bool
    {
        return $this->adapter->directoryExists($path);
    }

    public function read(string $path): string
    {
        return $this->adapter->read($path);
    }

    public function readStream(string $path)
    {
        return $this->adapter->readStream($path);
    }

    public function visibility(string $path): FileAttributes
    {
        return $this->adapter->visibility($path);
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->adapter->mimeType($path);
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->adapter->lastModified($path);
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->adapter->fileSize($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return $this->adapter->listContents($path, $deep);
    }
}
