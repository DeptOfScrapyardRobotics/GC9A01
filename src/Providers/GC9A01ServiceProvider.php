<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Providers;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use Voyager\NutsAndBolts\ServiceProvider;

/** The panel's wiring config lives at config('circuits.gc9a01'), published to config/circuits/gc9a01.php. */
class GC9A01ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/gc9a01.php', 'circuits.gc9a01');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/gc9a01.php' => $this->app->configPath('circuits/gc9a01.php'),
        ], 'gc9a01-config');

        // With the GPIO catalog installed, the panel is conjurable: app('circuit')->conjure('gc9a01').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('gc9a01', GC9A01::class);
        }
    }
}
