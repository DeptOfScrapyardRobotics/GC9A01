<?php

/*
| Proven against recording fakes: every command and data byte the panel would see, tagged by the DC level it went out
| under, plus every RST level. Nothing here touches a bus.
*/

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\Providers\GC9A01ServiceProvider;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\FakeDigitalIOConnectionDriver;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\FakeMemorySPITransport;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\FakeOutputPin;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\FakeSPIConnectionDriver;
use DeptOfScrapyardRobotics\Displays\GC9A01\Tests\Support\FakeSPITransport;
use DeptOfScrapyardRobotics\Displays\GC9A01\Transports\GC9A01SPITransport;
use GeneralPurposeIO\Digital\DigitalOConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use GeneralPurposeIO\SPI\SPIConnectionManager;
use Voyager\Config\Repository;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up: config, the circuit catalog, and the two protocol managers, each
 * with a 'fake' driver.
 *
 * @return array{spi: FakeSPIConnectionDriver, digital: FakeDigitalIOConnectionDriver, app: ConfigPathVessel}
 */
function fakeBench(array $config = []): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository($config));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = [
        'spi' => new FakeSPIConnectionDriver,
        'digital' => new FakeDigitalIOConnectionDriver,
        'app' => $app,
    ];

    $app->registerInstance('gpio.spi', (new SPIConnectionManager($app))->extend('fake', fn () => $bench['spi']));
    $app->registerInstance('gpio.digital', (new DigitalOConnectionManager($app))->extend('fake', fn () => $bench['digital']));

    return $bench;
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);

/**
 * The bench with a GC9A01 wired in config and its provider booted. DC is pin 1, RST pin 2.
 *
 * @param  array<string, mixed>  $panel  GC9A01Configuration's arguments
 * @param  array<string, mixed>  $spi  keys of the config entry to set or replace
 */
function gc9a01Bench(array $panel = [], bool $boot_now = true, array $spi = []): array
{
    $bench = fakeBench(['circuits' => ['gc9a01' => ['default_config' => 'spi', 'configs' => ['spi' => array_replace([
        'driver' => 'fake',
        'device' => 'ft232h',
        'speed' => 30_000_000,
        'dc' => ['driver' => 'fake', 'device' => 'ft232h', 'pin' => 1],
        'rst' => ['driver' => 'fake', 'device' => 'ft232h', 'pin' => 2],
        'panel' => $panel,
        'boot_now' => $boot_now,
    ], $spi)]]]]);
    $bench['digital']->outputs['ft232h:1'] = $bench['spi']->dc = new FakeOutputPin(1);

    $provider = new GC9A01ServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

/** Everything the conjured panel was sent: [[command, [parameters...]], ...]. */
function gc9a01Commands(array $bench): array
{
    return $bench['spi']->slaves['ft232h:0']->commands();
}

/**
 * A conjured, booted panel on a bus that also sends from memory, with its boot traffic forgotten.
 *
 * @param  array<string, mixed>  $panel  GC9A01Configuration's arguments
 * @return array{0: GC9A01, 1: FakeMemorySPITransport}
 */
function gc9a01Panel(array $panel = []): array
{
    $bench = gc9a01Bench($panel);
    $booted = $bench['app']->make('circuit')->conjure('gc9a01');
    $spi = $bench['spi']->slaves['ft232h:0'];
    $spi->forget();

    return [$booted, $spi];
}

/**
 * The SPI transport alone, on a bus that cannot send from memory.
 *
 * @return array{0: GC9A01SPITransport, 1: FakeSPITransport, 2: FakeOutputPin, 3: FakeOutputPin}
 */
function gc9a01Wire(int $max_packet_size = 2048): array
{
    $dc = new FakeOutputPin(1);
    $rst = new FakeOutputPin(2);
    $spi = new FakeSPITransport($dc);

    return [new GC9A01SPITransport($spi, $dc, $rst, $max_packet_size), $spi, $dc, $rst];
}

/** Column and row window commands for a rectangle, 16-bit big-endian. */
function gc9a01Window(int $x0, int $y0, int $x1, int $y1): array
{
    return [
        [0x2A, [$x0 >> 8, $x0 & 0xFF, $x1 >> 8, $x1 & 0xFF]],
        [0x2B, [$y0 >> 8, $y0 & 0xFF, $y1 >> 8, $y1 & 0xFF]],
    ];
}

/** The positive curve the datasheet gives as the power-on default. */
function gc9a01PowerOnGamma(): array
{
    return [0x40, 0x03, 0x08, 0x0B, 0x08, 0x2E, 0x3F, 0x98, 0xB4, 0x14, 0x18, 0xCD];
}
