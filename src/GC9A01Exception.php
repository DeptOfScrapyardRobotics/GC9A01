<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

class GC9A01Exception extends CircuitException
{
    public static function incompletePin(string $name): static
    {
        return new static("The panel needs its {$name} pin as driver, device and pin.");
    }

    public static function notConnected(string $protocol, string $driver, string|int $device): static
    {
        return new static("The panel could not get a {$protocol} connection from driver [{$driver}] on device [{$device}].");
    }

    public static function invalidSpiMode(int $mode): static
    {
        return new static("SPI mode {$mode} does not exist; use 0 to 3.");
    }

    public static function invalidSpiClock(int $hz): static
    {
        return new static("The panel SPI clock {$hz} Hz must be at least 1 Hz.");
    }

    public static function wrongSpiMode(string|int $device, int $bus_mode, int $mode): static
    {
        return new static("SPI bus [{$device}] runs in mode {$bus_mode}; this panel is configured for mode {$mode}.");
    }

    public static function writeFailed(string $what): static
    {
        return new static("The panel {$what} write failed: the bus did not take it. Check the SPI device and its permissions.");
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("The panel cannot send this on its bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function kernelFirmwareDepth(int $bits): static
    {
        return new static("The kernel's panel-mipi-dbi driver sends 16-bit color, and this panel is configured for {$bits}-bit.");
    }

    public static function firmwareHoldsNoPixels(): static
    {
        return new static('A firmware file holds start-up commands only; it has no place for pixel data.');
    }

    public static function invalidPacketSize(int $size): static
    {
        return new static("The panel max_packet_size {$size} must be at least 1.");
    }

    public static function invalidColorMode(int $bits): static
    {
        return new static("The panel has no {$bits}-bit color mode over SPI.");
    }

    public static function wrongByteCount(int $expected, int $given): static
    {
        return new static("The panel needs {$expected} bytes for its window in this color mode, and was given {$given}.");
    }

    public static function windowOutsidePanel(int $x, int $y, int $width, int $height): static
    {
        return new static("The window {$width}×{$height} at ({$x}, {$y}) does not fit on the panel.");
    }

    public static function windowNotWholeUnits(int $width, int $unit, int $bits): static
    {
        return new static("The window width {$width} must be a multiple of {$unit} pixels in {$bits}-bit color.");
    }

    public static function wrongParameterCount(string $register, int $expected, int $given): static
    {
        return new static("The panel {$register} takes {$expected} bytes, and was given {$given}.");
    }

    /** @throws static when $value is outside $least to $most */
    public static function ensureBetween(string $what, int $value, int $least, int $most): void
    {
        if ($value < $least || $value > $most) {
            throw new static("The panel {$what} {$value} is outside {$least} to {$most}.");
        }
    }

    public static function invalidProperty(string $name, string $class): static
    {
        return new static("Invalid property '{$name}' on {$class}.");
    }
}
