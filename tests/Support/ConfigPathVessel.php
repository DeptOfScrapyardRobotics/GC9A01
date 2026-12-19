<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support;

use Voyager\Contracts\Core\FrameworkCore;
use Voyager\NutsAndBolts\ServiceProvider;
use Voyager\Vessel\ControlPanel;

/** A bare container a provider can be handed: paths under one root, providers registered on the spot, boot callbacks run at once. */
final class ConfigPathVessel extends ControlPanel implements FrameworkCore
{
    public function __construct(public readonly string $config_root = '/app/config') {}

    public function version(): string
    {
        return '0.12.0';
    }

    public function basePath(string $path = ''): string
    {
        return dirname($this->config_root).($path === '' ? '' : '/'.$path);
    }

    public function configPath(string $path = ''): string
    {
        return $this->config_root.($path === '' ? '' : '/'.$path);
    }

    public function databasePath(string $path = ''): string
    {
        return $this->basePath('database'.($path === '' ? '' : '/'.$path));
    }

    public function storagePath(string $path = ''): string
    {
        return $this->basePath('storage'.($path === '' ? '' : '/'.$path));
    }

    public function register(string|ServiceProvider $provider, bool $force = false): ServiceProvider
    {
        $provider = is_string($provider) ? $this->resolveProvider($provider) : $provider;
        $provider->register();

        return $provider;
    }

    public function resolveProvider(string $provider): ServiceProvider
    {
        return new $provider($this);
    }

    public function booted(callable $callback): void
    {
        $callback($this);
    }

    public function runningUnitTests(): bool
    {
        return true;
    }

    public function isRocketRunning(): bool
    {
        return false;
    }

    public function markRocketRunning(): void {}

    public function isApplicationRunning(): bool
    {
        return false;
    }

    public function markApplicationRunning(): void {}

    public function registerConfiguredProviders(): void {}

    public function bootstrapWith(array $bootstrappers): void {}

    public function boot(): void {}

    public function hasBeenBootstrapped(): bool
    {
        return true;
    }

    public function environment(string|array ...$environments): bool|string
    {
        return $environments === [] ? 'testing' : in_array('testing', array_merge(...array_map(fn (string|array $e): array => (array) $e, $environments)), true);
    }

    public function getNamespace(): string
    {
        return 'App\\';
    }

    public function path(string $path = ''): string
    {
        return $this->basePath('app'.($path === '' ? '' : '/'.$path));
    }

    public function bootstrapPath(string $path = ''): string
    {
        return $this->basePath('bootstrap'.($path === '' ? '' : '/'.$path));
    }

    public function environmentPath(): string
    {
        return $this->basePath();
    }

    public function environmentFile(): string
    {
        return '.env';
    }

    public function environmentFilePath(): string
    {
        return $this->environmentPath().'/'.$this->environmentFile();
    }

    public function loadEnvironmentFrom(string $file): static
    {
        return $this;
    }

    public function detectEnvironment(callable $callback): string
    {
        return 'testing';
    }

    public function resolveEnvironmentUsing(?callable $callback): void {}

    public function getCachedConfigPath(): string
    {
        return $this->bootstrapPath('cache/config.php');
    }

    public function getCachedSignalsPath(): string
    {
        return $this->bootstrapPath('cache/signals.php');
    }

    public function configurationIsCached(): ?bool
    {
        return false;
    }

    public function signalsAreCached(): bool
    {
        return false;
    }

    public function shouldMergeFrameworkConfiguration(): bool
    {
        return true;
    }

    public function getBootstrapProvidersPath(): string
    {
        return $this->bootstrapPath('providers.php');
    }

    public function getProviders(string|ServiceProvider $provider): array
    {
        return [];
    }

    public function addDeferredServices(array $services): void {}

    public function loadDeferredProviders(): void {}

    public function terminate(): void {}
}
