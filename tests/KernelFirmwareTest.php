<?php

use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Configuration;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;

/*
| The file format is the one panel-mipi-dbi.c reads: magic, version, then opcode, count, parameters.
*/

/** @return list<array{0: int, 1: list<int>}> the file's commands, walked as the kernel walks them */
function firmwareCommands(string $file): array
{
    $commands = [];

    for ($at = 16; $at < strlen($file); $at += 2 + $count) {
        $count = ord($file[$at + 1]);
        $commands[] = [ord($file[$at]), array_values(unpack('C*', substr($file, $at + 2, $count)) ?: [])];
    }

    return $commands;
}

it('writes what the chip is sent on its own bus, without the reset the kernel does itself', function (): void {
    [$transport, $spi] = gc9a01Wire();
    new GC9A01($transport, new GC9A01Configuration, boot_now: true);

    $sent = array_values(array_filter(firmwareCommands(GC9A01::kernelFirmware()), fn (array $command): bool => $command[0] !== 0));

    expect($sent)->toBe($spi->commands());
});

it('starts the file with the kernel\'s header and ends it with the wake pause and display on', function (): void {
    $file = GC9A01::kernelFirmware();

    expect(bin2hex(substr($file, 0, 16)))->toBe('4d495049204442490000000000000001')
        ->and(array_slice(firmwareCommands($file), 0, 2))->toBe([[0xEF, []], [0xEB, [0x14]]])
        ->and(array_slice(firmwareCommands($file), -3))->toBe([[0x11, []], [0x00, [120]], [0x29, []]]);
});

it('refuses a depth the kernel driver does not send', function (): void {
    GC9A01::kernelFirmware(['color_mode' => GC9A01ColorMode::COLOR18]);
})->throws(GC9A01Exception::class, 'configured for 18-bit');
