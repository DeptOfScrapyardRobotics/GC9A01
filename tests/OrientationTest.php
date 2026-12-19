<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;

/** @return array{0: int, 1: int, 2: int, 3: int} width, height, x offset, y offset */
function geometry(object $panel): array
{
    return [$panel->width(), $panel->height(), $panel->config()->get('x_offset'), $panel->config()->get('y_offset')];
}

it('keeps a glass that fills the RAM on the same window in every orientation', function (GC9A01Orientation $orientation): void {
    [$panel, $spi] = gc9a01Panel();
    $panel->orientation = $orientation;
    $spi->forget();

    $panel->fill(0, 0, 0);

    expect(geometry($panel))->toBe([240, 240, 0, 0])
        ->and(array_slice($spi->commands(), 0, 2))->toBe(gc9a01Window(0, 0, 239, 239));
})->with(GC9A01Orientation::cases());

/*
| A 200×160 glass covering RAM columns 10 to 209 and rows 20 to 179 of the chip's 240×240. MX counts columns from the
| far end, which puts the glass at column 240 - 210 = 30; MY counts rows from the far end, which puts it at row
| 240 - 180 = 60; MV lays the rows across the picture.
*/
it('moves size and offsets with each rotation of a glass smaller than its RAM', function (GC9A01Orientation $orientation, array $expected): void {
    [$panel] = gc9a01Panel(['width' => 200, 'height' => 160, 'x_offset' => 10, 'y_offset' => 20]);

    $panel->orientation = $orientation;
    $turned = geometry($panel);
    $panel->orientation = GC9A01Orientation::NORMAL;

    expect($turned)->toBe($expected)->and(geometry($panel))->toBe([200, 160, 10, 20]);
})->with([
    'as configured' => [GC9A01Orientation::NORMAL, [200, 160, 10, 20]],
    '90°' => [GC9A01Orientation::ROTATED_90, [160, 200, 20, 30]],
    '180°' => [GC9A01Orientation::ROTATED_180, [200, 160, 30, 60]],
    '270°' => [GC9A01Orientation::ROTATED_270, [160, 200, 60, 10]],
]);

it('addresses the turned window of a glass smaller than its RAM', function (): void {
    [$panel, $spi] = gc9a01Panel(['width' => 200, 'height' => 160, 'x_offset' => 10, 'y_offset' => 20]);

    $panel->orientation = GC9A01Orientation::ROTATED_180;
    $spi->forget();
    $panel->fill(0, 0, 0);

    expect(array_slice($spi->commands(), 0, 2))->toBe(gc9a01Window(30, 60, 229, 219));
});

it('keeps the glass\'s own wiring when the picture turns', function (): void {
    [$panel, $spi] = gc9a01Panel(['bgr' => true, 'refresh_bottom_to_top' => true]);

    $panel->orientation = GC9A01Orientation::ROTATED_90;

    expect($spi->commands())->toBe([[0x36, [0x78]]]);
});
