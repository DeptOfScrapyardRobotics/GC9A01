<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01GrayscaleVoltage;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01OutputDirection;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;

it('reads a register back as it was written', function (string $register, array $bytes): void {
    expect($register::fromBytes($bytes)->toBytes())->toBe($bytes);
})->with([
    [GC9A01OutputDirection::class, [0x00, 0x60]],
    [GC9A01Gamma::class, [0x80, 0x03, 0x08, 0x06, 0x05, 0x2B, 0x41, 0x97, 0x98, 0x13, 0x17, 0xCD]],
]);

it('puts each gamma byte in the field the datasheet gives it', function (): void {
    $gamma = GC9A01Gamma::fromBytes(gc9a01PowerOnGamma());

    expect([$gamma->j0, $gamma->j1, $gamma->v0, $gamma->v1, $gamma->v2, $gamma->v4, $gamma->v6, $gamma->v13, $gamma->v20])->toBe([1, 0, 0, 0, 3, 8, 0x0B, 8, 0x2E])
        ->and([$gamma->v43, $gamma->v27, $gamma->v57, $gamma->v36, $gamma->v59, $gamma->v61, $gamma->v62, $gamma->v50, $gamma->v63])->toBe([0x3F, 4, 0x18, 5, 0x14, 0x14, 0x18, 0x0C, 0x0D]);
});

it('says the voltages gray levels are made between', function (): void {
    $power_on = new GC9A01GrayscaleVoltage(0x3C, 0x3C, 0x28);

    expect($power_on->positiveVolts())->toBe([1.5, 6.0])
        ->and($power_on->negativeVolts())->toBe([1.5, -3.0]);
});

it('refuses a value its field has no room for', function (Closure $build, string $message): void {
    expect($build)->toThrow(GC9A01Exception::class, $message);
})->with([
    'amplitude' => [fn () => new GC9A01GrayscaleVoltage(amplitude: 64), 'grayscale amplitude 64 is outside 0 to 63'],
    'gamma count' => [fn () => GC9A01Gamma::fromBytes([0x45]), 'gamma takes 12 bytes, and was given 1'],
    'gamma field' => [fn () => GC9A01Gamma::fromBytes(array_fill(0, 12, 0xFF)), 'is outside'],
]);
