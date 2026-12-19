<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use GeneralPurposeIO\Contracts\SPI\SPIMode;

it('conjures a booted panel: bus in mode 0, then DC and RST on the same device', function (): void {
    $bench = gc9a01Bench();

    $panel = $bench['app']->make('circuit')->conjure('gc9a01');

    expect($panel)->toBeInstanceOf(GC9A01::class)
        ->and($panel->hasBooted())->toBeTrue()
        ->and($bench['spi']->settingsOf('ft232h')->mode)->toBe(SPIMode::MODE_0)
        ->and($bench['spi']->opened)->toBe(['ft232h'])
        ->and($bench['digital']->opened)->toBe(['ft232h'])
        ->and($bench['digital']->outputs['ft232h:2']->levels)->toBe([true, false, true]);
});

it('clocks its chip select at the configured speed and opens the configured mode', function (): void {
    $bench = gc9a01Bench(spi: ['speed' => 32_000_000, 'mode' => 3]);

    $bench['app']->make('circuit')->conjure('gc9a01');

    expect($bench['spi']->slaves['ft232h:0']->clock())->toBe(32_000_000)
        ->and($bench['spi']->settingsOf('ft232h')->mode)->toBe(SPIMode::MODE_3);
});

it('builds the configuration from the panel settings', function (): void {
    $bench = gc9a01Bench(['width' => 200, 'x_offset' => 10, 'y_offset' => 20, 'invert_display' => false, 'orientation' => GC9A01Orientation::ROTATED_180]);
    $bench['app']->make('config')->set('circuits.gc9a01.configs.spi.panel.height', 160);

    $panel = $bench['app']->make('circuit')->conjure('gc9a01');

    expect([$panel->width(), $panel->height(), $panel->config()->get('x_offset'), $panel->config()->get('y_offset')])->toBe([200, 160, 10, 20])
        ->and($panel->invert_display)->toBeFalse()
        ->and($panel->mad_ctrl->toByte())->toBe(0xC8);
});

it('refuses a panel setting the chip does not have before touching the bus', function (): void {
    $bench = gc9a01Bench(['widht' => 240]);

    expect(fn () => $bench['app']->make('circuit')->conjure('gc9a01'))->toThrow(GC9A01Exception::class, "'widht'")
        ->and($bench['spi']->opened)->toBe([]);
});

it('shares a bus the app opened in the same mode and refuses one in another', function (int $bus_mode, bool $shared): void {
    $bench = gc9a01Bench();
    $bench['app']->make('gpio.spi')->driver('fake')->connectTo('ft232h')->mode($bus_mode)->register();

    $conjure = fn () => $bench['app']->make('circuit')->conjure('gc9a01');

    $shared
        ? expect($conjure())->toBeInstanceOf(GC9A01::class)
        : expect($conjure)->toThrow(GC9A01Exception::class, "runs in mode {$bus_mode}; this panel is configured for mode 0");
})->with([
    'mode 0' => [0, true],
    'mode 3' => [3, false],
]);

it('refuses a mode that does not exist and a clock below 1 Hz before touching the bus', function (array $spi, string $message): void {
    $bench = gc9a01Bench(spi: $spi);

    expect(fn () => $bench['app']->make('circuit')->conjure('gc9a01'))->toThrow(GC9A01Exception::class, $message)
        ->and($bench['spi']->opened)->toBe([]);
})->with([
    'mode 4' => [['mode' => 4], 'SPI mode 4 does not exist'],
    'clock 0' => [['speed' => 0], 'SPI clock 0 Hz'],
]);

it('names a DC or RST pin config missing its driver, device or pin', function (string $line): void {
    $bench = gc9a01Bench(spi: [$line => ['driver' => 'fake', 'pin' => 1]]);

    expect(fn () => $bench['app']->make('circuit')->conjure('gc9a01'))->toThrow(GC9A01Exception::class, "needs its {$line} pin");
})->with(['dc', 'rst']);

it('builds without booting when boot_now is false', function (): void {
    $bench = gc9a01Bench(boot_now: false);

    $panel = $bench['app']->make('circuit')->conjure('gc9a01');

    expect($panel->hasBooted())->toBeFalse()
        ->and($bench['spi']->slaves['ft232h:0']->writes)->toBe([]);
});
