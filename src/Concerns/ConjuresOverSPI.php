<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Concerns;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Configuration;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use DeptOfScrapyardRobotics\Displays\GC9A01\Transports\GC9A01SPITransport;
use GeneralPurposeIO\Contracts\Digital\DigitalOutTransport;
use GeneralPurposeIO\Contracts\SPI\SPIMode;
use Voyager\Vessel\ControlPanel;

/**
 * The spi() protocol factory the circuit catalog calls. Its parameters are the
 * keys of a config/circuits/gc9a01.php entry, so app('circuit')->conjure('gc9a01')
 * builds a wired, booted panel from the app's config alone. A bus or pin device
 * that is not connected yet is connected here; one the app already connected is
 * shared as it is. $panel holds GC9A01Configuration's constructor arguments by
 * name.
 */
trait ConjuresOverSPI
{
    /**
     * Opens the bus in $mode when it is not connected yet and clocks this chip select at $speed whatever the bus
     * runs at; a bus the app already opened in another mode is refused. DC and RST are opened after the bus, so
     * pins on an FT232H ride the bus's own context.
     *
     * @param  array{driver: string, device: string|int, pin: int}  $dc
     * @param  array{driver: string, device: string|int, pin: int}  $rst
     * @param  array<string, mixed>  $panel
     *
     * @throws GC9A01Exception for a mode, clock, pin or panel setting that cannot be, before the bus is touched; or
     *                         when a connection cannot be had
     */
    public static function spi(
        string $driver,
        string|int $device,
        array $dc,
        array $rst,
        int $chip_select = 0,
        int $mode = 0,
        int $speed = 10_000_000,
        array $panel = [],
        bool $boot_now = true,
    ): static {
        $spi_mode = SPIMode::tryFrom($mode) ?? throw GC9A01Exception::invalidSpiMode($mode);

        if ($speed < 1) {
            throw GC9A01Exception::invalidSpiClock($speed);
        }

        $config = GC9A01Configuration::fromArray($panel);
        $bus = static::gpio('gpio.spi')->driver($driver);
        $spi = $bus->device($device, $chip_select)
            ?? $bus->connectTo($device)->mode($spi_mode)->speed($speed)->register()->device($device, $chip_select);

        if (is_null($spi)) {
            throw GC9A01Exception::notConnected('SPI', $driver, $device);
        }

        $bus_mode = $bus->settingsOf($device)?->mode;

        if (! is_null($bus_mode) && $bus_mode !== $spi_mode) {
            throw GC9A01Exception::wrongSpiMode($device, $bus_mode->value, $mode);
        }

        $spi->speed($speed);

        return new static(
            new GC9A01SPITransport($spi, static::line($dc, 'dc'), static::line($rst, 'rst'), $config->get('max_packet_size')),
            $config,
            $boot_now,
        );
    }

    /** @param  array{driver?: string, device?: string|int, pin?: int}  $line */
    protected static function line(array $line, string $name): DigitalOutTransport
    {
        if (! isset($line['driver'], $line['device'], $line['pin'])) {
            throw GC9A01Exception::incompletePin($name);
        }

        $pins = static::gpio('gpio.digital')->driver($line['driver']);
        $pin = $pins->output($line['device'], $line['pin'])
            ?? $pins->connectTo($line['device'])->register()->output($line['device'], $line['pin']);

        return $pin ?? throw GC9A01Exception::notConnected('DigitalIO', $line['driver'], $line['device']);
    }

    /** A protocol manager from the app's container: gpio.spi or gpio.digital. */
    protected static function gpio(string $manager): mixed
    {
        return ControlPanel::getInstance()->make($manager);
    }
}
