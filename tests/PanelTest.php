<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01GrayscaleVoltage;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01MADControl;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01OutputDirection;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01InversionMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01TearingEffect;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Configuration;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PipeablePanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\RefreshesOnCommand;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;

it('is a panel that states its layout, switches, takes memory and pipes, and needs no refresh', function (): void {
    [$panel, $spi] = gc9a01Panel();

    expect($panel)->toBeInstanceOf(StatesLayout::class)
        ->toBeInstanceOf(Switchable::class)
        ->toBeInstanceOf(TransmitsFromMemory::class)
        ->toBeInstanceOf(PipeablePanel::class)
        ->not->toBeInstanceOf(RefreshesOnCommand::class)
        ->and($panel->layout())->toBe(PanelLayout::RGB565_HIGH_BYTE_FIRST)
        ->and($panel->pixelBus())->toBe($spi);
});

it('writes a window from a list and from memory', function (): void {
    [$panel, $spi] = gc9a01Panel();

    $panel->transmit(10, 20, [0xF8, 0x00, 0x07, 0xE0], 2, 1);
    $panel->transmitFrom(0, 0, [[0x1000, 240 * 240 * 2]]);

    expect(array_slice($spi->commands(), 0, 3))->toBe([[0x2A, [0, 10, 0, 11]], [0x2B, [0, 20, 0, 20]], [0x2C, [0xF8, 0x00, 0x07, 0xE0]]])
        ->and(array_sum(array_column(array_merge(...array_column($spi->spans, 1)), 1)))->toBe(240 * 240 * 2);
});

it('writes bytes into a window, the offsets added', function (): void {
    [$panel, $spi] = gc9a01Panel(['width' => 100, 'height' => 100, 'x_offset' => 2, 'y_offset' => 20]);

    $panel->transmit(10, 20, [0xF8, 0x00, 0x07, 0xE0], 2, 1);

    expect($spi->commands())->toBe([...gc9a01Window(12, 40, 13, 40), [0x2C, [0xF8, 0x00, 0x07, 0xE0]]]);
});

it('opens a window and leaves DC high for the pixels to come', function (): void {
    [$panel, $spi] = gc9a01Panel();

    $panel->openWindow(10, 20, 100, 50);
    $panel->pixelBus()->writeFrom([[0x1000, 10000]]);

    expect($spi->wire)->toBe([
        ['cmd', [0x2A]], ['data', [0, 10, 0, 109]],
        ['cmd', [0x2B]], ['data', [0, 20, 0, 69]],
        ['cmd', [0x2C]],
        ['memory', [[0x1000, 10000]]],
    ]);
});

it('fills in the color mode it runs in', function (int $bits, array $pixels): void {
    [$panel, $spi] = gc9a01Panel(['width' => 2, 'height' => 2]);
    $panel->setPixelFormat($bits);
    $spi->forget();

    $panel->fill(0xFF, 0x80, 0x10);

    expect($spi->commands())->toBe([...gc9a01Window(0, 0, 1, 1), [0x2C, $pixels]]);
})->with([
    '12-bit' => [12, [0xF8, 0x1F, 0x81, 0xF8, 0x1F, 0x81]],
    '16-bit' => [16, [0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02, 0xFC, 0x02]],
    '18-bit' => [18, [0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10, 0xFC, 0x80, 0x10]],
]);

it('states the layout of each color depth', function (int $bits, int $byte, PanelLayout $layout): void {
    [$panel, $spi] = gc9a01Panel();

    $panel->setPixelFormat($bits);

    expect($spi->commands())->toBe([[0x3A, [$byte]]])->and($panel->layout())->toBe($layout);
})->with([
    [12, 0x03, PanelLayout::RGB444_PACKED],
    [16, 0x05, PanelLayout::RGB565_HIGH_BYTE_FIRST],
    [18, 0x06, PanelLayout::RGB666_PADDED],
]);

it('refuses a color depth the chip does not take', function (): void {
    [$panel, $spi] = gc9a01Panel();

    expect(fn () => $panel->setPixelFormat(24))->toThrow(GC9A01Exception::class, 'no 24-bit color mode')
        ->and($spi->wire)->toBe([])
        ->and($panel->color_mode)->toBe(GC9A01ColorMode::COLOR16);
});

it('reads and writes the settings every panel has through properties', function (): void {
    [$panel, $spi] = gc9a01Panel(['bgr' => false]);

    $panel->display_on = false;
    $panel->sleep_mode_on = true;
    $panel->invert_display = false;
    $panel->orientation = GC9A01Orientation::MIRRORED_LEFT_RIGHT;

    expect($spi->commands())->toBe([[0x28, []], [0x10, []], [0x20, []], [0x36, [0x40]]])
        ->and([$panel->display_on, $panel->sleep_mode_on, $panel->invert_display])->toBe([false, true, false])
        ->and($panel->orientation)->toBe(GC9A01Orientation::MIRRORED_LEFT_RIGHT)
        ->and($panel->mad_ctrl)->toEqual(new GC9A01MADControl(GC9A01Orientation::MIRRORED_LEFT_RIGHT))
        ->and(fn () => $panel->nope)->toThrow(GC9A01Exception::class, "Invalid property 'nope'")
        ->and(fn () => $panel->nope = 1)->toThrow(GC9A01Exception::class, "Invalid property 'nope'");
});

it('writes its own settings through properties', function (string $setting, mixed $value, array $commands): void {
    [$panel, $spi] = gc9a01Panel();

    $panel->$setting = $value;

    expect($spi->commands())->toBe($commands)->and($panel->$setting)->toBe($value);
})->with([
    'output direction' => fn () => ['output_direction', new GC9A01OutputDirection(rows_reversed: true, columns_reversed: false), [[0xB6, [0x00, 0x40]]]],
    'grayscale voltage' => fn () => ['grayscale_voltage', new GC9A01GrayscaleVoltage(60, 61, 40), [[0xC3, [60]], [0xC4, [61]], [0xC9, [40]]]],
    'inversion mode' => fn () => ['inversion_mode', GC9A01InversionMode::ONE_DOT, [[0xE8, [0x14]]]],
    'no tearing effect' => fn () => ['tearing_effect', GC9A01TearingEffect::OFF, [[0x34, []]]],
    'tearing effect each line' => fn () => ['tearing_effect', GC9A01TearingEffect::EACH_LINE, [[0x35, [0x01]]]],
    'positive gamma' => fn () => ['gamma_positive', GC9A01Gamma::fromBytes(gc9a01PowerOnGamma()), [[0xF2, array_slice(gc9a01PowerOnGamma(), 0, 6)], [0xF3, array_slice(gc9a01PowerOnGamma(), 6)]]],
    'negative gamma' => fn () => ['gamma_negative', GC9A01Gamma::fromBytes(gc9a01PowerOnGamma()), [[0xF0, array_slice(gc9a01PowerOnGamma(), 0, 6)], [0xF1, array_slice(gc9a01PowerOnGamma(), 6)]]],
]);

it('releases DC and RST on close', function (): void {
    [$transport, , $dc, $rst] = gc9a01Wire();

    (new GC9A01($transport, new GC9A01Configuration))->close();

    expect($dc->closed())->toBeTrue()->and($rst->closed())->toBeTrue();
});

it('roots its exception at the framework\'s circuit exception', function (): void {
    expect(GC9A01Exception::invalidProperty('x', 'y'))->toBeInstanceOf(CircuitException::class);
});
