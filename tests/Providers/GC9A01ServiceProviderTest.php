<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\Providers\GC9A01ServiceProvider;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\ConfigPathVessel;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('merges its wiring config under circuits, keeping what the app set, and publishes it', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', $config = new Repository(['circuits' => ['gc9a01' => ['default_config' => 'left']]]));

    $provider = new GC9A01ServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect($config->get('circuits.gc9a01.default_config'))->toBe('left')
        ->and($config->get('circuits.gc9a01.configs.spi.speed'))->toBe(10_000_000)
        ->and(ServiceProvider::pathsToPublish(GC9A01ServiceProvider::class, 'gc9a01-config'))->toBe([
            dirname(__DIR__, 2).'/config/gc9a01.php' => '/app/config/circuits/gc9a01.php',
        ])
        ->and($app->isBound('circuit'))->toBeFalse();
});

it('conjures a booted panel from config', function (): void {
    $bench = gc9a01Bench();

    $panel = $bench['app']->make('circuit')->conjure('gc9a01');

    expect($panel)->toBeInstanceOf(GC9A01::class)
        ->and($panel->hasBooted())->toBeTrue()
        ->and([$panel->width(), $panel->height()])->toBe([240, 240])
        ->and($bench['spi']->slaves['ft232h:0']->clock())->toBe(30_000_000);
});
