<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use Closure;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01GrayscaleVoltage;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01MADControl;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01OutputDirection;
use DeptOfScrapyardRobotics\Displays\GC9A01\Concerns\ConjuresOverSPI;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01InversionMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01OpCode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01TearingEffect;
use DeptOfScrapyardRobotics\Displays\GC9A01\Transports\GC9A01DataTransport;
use DeptOfScrapyardRobotics\Displays\GC9A01\Transports\KernelFirmwareTransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PanelLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\PipeablePanel;
use GeneralPurposeIO\Contracts\IntegratedCircuits\StatesLayout;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Switchable;
use GeneralPurposeIO\Contracts\IntegratedCircuits\TransmitsFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * A round color TFT of 240×240 pixels. Pixels go out as layout() says; conjure('gc9a01') or the spi() factory builds a
 * wired, booted panel from config. The glass shows the circle inside the square it is sent. A setting is written to
 * the chip, then kept in the configuration under its key.
 */
class GC9A01 extends Bootable implements PipeablePanel, StatesLayout, Switchable, TransmitsFromMemory
{
    use ConjuresOverSPI;

    public function __construct(
        protected readonly GC9A01DataTransport $transport,
        protected GC9A01Configuration $props,
        bool $boot_now = false,
    ) {
        parent::__construct($boot_now);
    }

    /**
     * The boot sequence as the file the kernel's panel-mipi-dbi driver loads from /lib/firmware, for a panel the
     * kernel drives. Nothing is opened or sent.
     *
     * @param  array<string, mixed>  $panel  the configuration's arguments by name, as in a config entry
     *
     * @throws GC9A01Exception for a setting the chip has no place for, or a depth other than 16-bit
     */
    public static function kernelFirmware(array $panel = []): string
    {
        $config = GC9A01Configuration::fromArray($panel);
        $mode = $config->get('color_mode');

        if ($mode !== GC9A01ColorMode::COLOR16) {
            throw GC9A01Exception::kernelFirmwareDepth($mode->bitsPerPixel());
        }

        $firmware = new KernelFirmwareTransport;
        new static($firmware, $config, boot_now: true);

        return $firmware->file();
    }

    /** @return array<string, string> each run-time setting's configuration key, and the method that writes it */
    protected static function settings(): array
    {
        return [
            'display_on' => 'setDisplay',
            'sleep_mode_on' => 'setSleepMode',
            'invert_display' => 'setDisplayInversion',
            'orientation' => 'setOrientation',
            'mad_ctrl' => 'setMADControl',
            'color_mode' => 'setPixelFormat',
            'output_direction' => 'setOutputDirection',
            'grayscale_voltage' => 'setGrayscaleVoltage',
            'inversion_mode' => 'setInversionMode',
            'tearing_effect' => 'setTearingEffect',
            'gamma_positive' => 'setGammaPositive',
            'gamma_negative' => 'setGammaNegative',
        ];
    }

    /** @return array{0: int, 1: int} controller RAM as [columns, rows], in the NORMAL orientation */
    protected static function ramGeometry(): array
    {
        return [240, 240];
    }

    /**
     * Every run-time setting under its config key: reads come from config(), writes go to the chip and then config().
     *
     * @throws GC9A01Exception
     */
    public function __get(string $name): mixed
    {
        return match (true) {
            ! isset(static::settings()[$name]) => throw GC9A01Exception::invalidProperty($name, static::class),
            $name === 'orientation' => $this->props->get('mad_ctrl')->orientation,
            default => $this->props->get($name),
        };
    }

    /** @throws GC9A01Exception */
    public function __set(string $name, mixed $value): void
    {
        $setter = static::settings()[$name] ?? throw GC9A01Exception::invalidProperty($name, static::class);

        $this->$setter($value);
    }

    public function width(): int
    {
        return $this->props->get('width');
    }

    public function height(): int
    {
        return $this->props->get('height');
    }

    public function layout(): PanelLayout
    {
        return $this->props->get('color_mode')->layout();
    }

    public function transport(): GC9A01DataTransport
    {
        return $this->transport;
    }

    public function config(): GC9A01Configuration
    {
        return $this->props;
    }

    /** Release DC and RST; the bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->transport->close();
    }

    /**
     * Write bytes into the rectangle at (x, y), row by row, as layout() says.
     *
     * @throws GC9A01Exception when the window or the byte count is wrong, before anything is sent; or the bus refuses
     */
    public function transmit(int $origin_x, int $origin_y, array $raw_data, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $this->sendWindow($origin_x, $origin_y, $frame_width, $frame_height, count($raw_data), fn () => $this->transport->data($raw_data));
    }

    /**
     * transmit(), with the bytes read at [address, length] spans. No byte passes through PHP. The memory must stay
     * valid until this returns.
     *
     * @param  list<array{0: int, 1: int}>  $spans
     *
     * @throws GC9A01Exception as transmit(), and when the bus cannot send from memory
     */
    public function transmitFrom(int $origin_x, int $origin_y, array $spans, ?int $frame_width = null, ?int $frame_height = null): void
    {
        $this->sendWindow($origin_x, $origin_y, $frame_width, $frame_height, array_sum(array_column($spans, 1)), fn () => $this->transport->dataFrom($spans));
    }

    /**
     * The whole panel in one color, given as 8-bit channels and scaled to the color mode.
     *
     * @throws GC9A01Exception for a channel outside 0 to 255, or when the bus refuses
     */
    public function fill(int $red, int $green, int $blue): void
    {
        foreach (['red' => $red, 'green' => $green, 'blue' => $blue] as $channel => $value) {
            GC9A01Exception::ensureBetween($channel, $value, 0, 0xFF);
        }

        $mode = $this->props->get('color_mode');
        $units = (int) ceil($this->width() * $this->height() / $mode->pixelsPerUnit());

        $this->transport->batch(function () use ($mode, $units, $red, $green, $blue): void {
            $this->startWindow(0, 0, $this->width(), $this->height());
            $this->transport->data(str_repeat($mode->unitOf($red, $green, $blue), $units));
        });
    }

    /** Set the window, start the memory write and leave DC high: the next bytes on pixelBus() fill the window row by row. */
    public function openWindow(int $x, int $y, int $width, int $height): void
    {
        $this->transport->batch(function () use ($x, $y, $width, $height): void {
            $this->startWindow($x, $y, $width, $height);
            $this->transport->beginData();
        });
    }

    public function pixelBus(): ?WritesFromMemory
    {
        return $this->transport->memoryBus();
    }

    public function softwareReset(): void
    {
        $this->sendCommand(GC9A01OpCode::SOFTWARE_RESET);
    }

    public function setDisplay(bool $on): void
    {
        $this->sendCommand($on ? GC9A01OpCode::TOGGLE_DISPLAY_ON : GC9A01OpCode::TOGGLE_DISPLAY_OFF);
        $this->props->set('display_on', $on);
    }

    public function displayOn(): void
    {
        $this->setDisplay(true);
    }

    public function displayOff(): void
    {
        $this->setDisplay(false);
    }

    /** Waits out the 120 ms the controller needs after it wakes. */
    public function setSleepMode(bool $on): void
    {
        $this->transport->batch(function () use ($on): void {
            $this->sendCommand($on ? GC9A01OpCode::ENTER_SLEEP_MODE : GC9A01OpCode::EXIT_SLEEP_MODE);

            if (! $on) {
                $this->transport->pause(120_000);
            }
        });

        $this->props->set('sleep_mode_on', $on);
    }

    public function sleepModeOn(): void
    {
        $this->setSleepMode(true);
    }

    public function sleepModeOff(): void
    {
        $this->setSleepMode(false);
    }

    public function setDisplayInversion(bool $on): void
    {
        $this->sendCommand($on ? GC9A01OpCode::DISPLAY_INVERSION_ON : GC9A01OpCode::DISPLAY_INVERSION_OFF);
        $this->props->set('invert_display', $on);
    }

    /** Normal mode shows the whole panel; partial mode only its partial area. */
    public function setNormalDisplayMode(bool $on): void
    {
        $this->sendCommand($on ? GC9A01OpCode::NORMAL_MODE_ON : GC9A01OpCode::PARTIAL_MODE_ON);
    }

    /** Which way the picture sits. Width, height and offsets turn with it; send the frame again after it. */
    public function setOrientation(GC9A01Orientation $orientation): void
    {
        $this->setMADControl($this->props->get('mad_ctrl')->turnedTo($orientation));
    }

    public function setMADControl(GC9A01MADControl $control): void
    {
        $this->sendCommand(GC9A01OpCode::MEMORY_ACCESS_CONTROL, [$control->toByte()]);
        $this->turnWindow($this->props->get('mad_ctrl')->orientation, $control->orientation);
        $this->props->set('mad_ctrl', $control);
    }

    /** @throws GC9A01Exception for a depth other than 12, 16 or 18 */
    public function setPixelFormat(GC9A01ColorMode|int $color_mode): void
    {
        $color_mode = is_int($color_mode) ? GC9A01ColorMode::ofDepth($color_mode) : $color_mode;

        $this->sendCommand(GC9A01OpCode::SET_PIXEL_FORMAT, [$color_mode->value]);
        $this->props->set('color_mode', $color_mode);
    }

    /** Column and row window in panel coordinates; the configured offsets are added here. */
    public function setAddressWindow(int $x, int $y, int $width, int $height): void
    {
        $x += $this->props->get('x_offset');
        $y += $this->props->get('y_offset');

        $this->transport->batch(function () use ($x, $y, $width, $height): void {
            $this->sendCommand(GC9A01OpCode::SET_COLUMN_ADDRESS, static::addresses($x, $x + $width - 1));
            $this->sendCommand(GC9A01OpCode::SET_ROW_ADDRESS, static::addresses($y, $y + $height - 1));
        });
    }

    public function setOutputDirection(GC9A01OutputDirection $direction): void
    {
        $this->sendCommand(GC9A01OpCode::DISPLAY_FUNCTION_CONTROL, $direction->toBytes());
        $this->props->set('output_direction', $direction);
    }

    public function setGrayscaleVoltage(GC9A01GrayscaleVoltage $voltage): void
    {
        $this->transport->batch(function () use ($voltage): void {
            $this->sendCommand(GC9A01OpCode::GRAYSCALE_VOLTAGE_POSITIVE, [$voltage->positive]);
            $this->sendCommand(GC9A01OpCode::GRAYSCALE_VOLTAGE_NEGATIVE, [$voltage->negative]);
            $this->sendCommand(GC9A01OpCode::GRAYSCALE_VOLTAGE_AMPLITUDE, [$voltage->amplitude]);
        });

        $this->props->set('grayscale_voltage', $voltage);
    }

    public function setInversionMode(GC9A01InversionMode $mode): void
    {
        $this->sendCommand(GC9A01OpCode::INVERSION_MODE, [$mode->toByte()]);
        $this->props->set('inversion_mode', $mode);
    }

    public function setTearingEffect(GC9A01TearingEffect $effect): void
    {
        $effect === GC9A01TearingEffect::OFF
            ? $this->sendCommand(GC9A01OpCode::TEARING_EFFECT_LINE_OFF)
            : $this->sendCommand(GC9A01OpCode::TEARING_EFFECT_LINE_ON, [(int) ($effect === GC9A01TearingEffect::EACH_LINE)]);

        $this->props->set('tearing_effect', $effect);
    }

    public function setGammaPositive(GC9A01Gamma $gamma): void
    {
        $this->sendGamma(GC9A01OpCode::GAMMA_POSITIVE_1, GC9A01OpCode::GAMMA_POSITIVE_2, $gamma);
        $this->props->set('gamma_positive', $gamma);
    }

    public function setGammaNegative(GC9A01Gamma $gamma): void
    {
        $this->sendGamma(GC9A01OpCode::GAMMA_NEGATIVE_1, GC9A01OpCode::GAMMA_NEGATIVE_2, $gamma);
        $this->props->set('gamma_negative', $gamma);
    }

    /** The reset and the whole init sequence as one transaction. */
    protected function _boot(): void
    {
        $config = $this->props;

        $this->transport->batch(function () use ($config): void {
            $this->transport->reset();
            $this->sendCommand(GC9A01OpCode::INTER_REGISTER_ENABLE_2);
            $this->sendVendor(GC9A01VendorSequence::aroundUnlock());
            $this->unlock();
            $this->sendVendor(GC9A01VendorSequence::aroundUnlock());
            $this->sendVendor(GC9A01VendorSequence::afterUnlock());
            $this->setOutputDirection($config->get('output_direction'));
            $this->setMADControl($config->get('mad_ctrl'));
            $this->setPixelFormat($config->get('color_mode'));
            $this->sendVendor(GC9A01VendorSequence::beforeVoltages());
            $this->setGrayscaleVoltage($config->get('grayscale_voltage'));
            $this->sendVendor(GC9A01VendorSequence::beforeGamma());
            $this->setGammaNegative($config->get('gamma_negative'));
            $this->setGammaPositive($config->get('gamma_positive'));
            $this->sendVendor(GC9A01VendorSequence::afterGamma());
            $this->setInversionMode($config->get('inversion_mode'));
            $this->sendVendor(GC9A01VendorSequence::afterInversionMode());
            $this->setTearingEffect($config->get('tearing_effect'));
            $this->setDisplayInversion($config->get('invert_display'));
            $this->sleepModeOff();
            $this->displayOn();
        });
    }

    /** @param  list<int>  $command_data */
    protected function sendCommand(GC9A01OpCode $register, array $command_data = []): void
    {
        $this->transport->command($register->value, $command_data);
    }

    /** @return list<int> two 16-bit addresses, high byte first */
    private static function addresses(int $first, int $last): array
    {
        return [$first >> 8 & 0xFF, $first & 0xFF, $last >> 8 & 0xFF, $last & 0xFF];
    }

    private function startWindow(int $x, int $y, int $width, int $height): void
    {
        $this->setAddressWindow($x, $y, $width, $height);
        $this->sendCommand(GC9A01OpCode::WRITE_MEMORY_START);
    }

    /**
     * The window and its bytes as one transaction.
     *
     * @param  Closure(): void  $send
     */
    private function sendWindow(int $x, int $y, ?int $width, ?int $height, int $given, Closure $send): void
    {
        $width ??= $this->width();
        $height ??= $this->height();

        if ($x < 0 || $y < 0 || $width < 1 || $height < 1 || $x + $width > $this->width() || $y + $height > $this->height()) {
            throw GC9A01Exception::windowOutsidePanel($x, $y, $width, $height);
        }

        $mode = $this->props->get('color_mode');

        if ($width % $mode->pixelsPerUnit() !== 0) {
            throw GC9A01Exception::windowNotWholeUnits($width, $mode->pixelsPerUnit(), $mode->bitsPerPixel());
        }

        $expected = intdiv($width, $mode->pixelsPerUnit()) * $mode->bytesPerUnit() * $height;

        if ($given !== $expected) {
            throw GC9A01Exception::wrongByteCount($expected, $given);
        }

        $this->transport->batch(function () use ($x, $y, $width, $height, $send): void {
            $this->startWindow($x, $y, $width, $height);
            $send();
        });
    }

    /**
     * Keeps width, height and the offsets on the same glass when the orientation changes. The glass sits still in
     * controller RAM: its columns and rows are found there under the old orientation, then addressed under the new one.
     * MX always mirrors RAM columns and MY always RAM rows, whichever of them MV puts across the picture.
     */
    private function turnWindow(GC9A01Orientation $from, GC9A01Orientation $to): void
    {
        $config = $this->props;
        [$ram_columns, $ram_rows] = static::ramGeometry();
        $across = [$config->get('x_offset'), $config->get('width')];
        $down = [$config->get('y_offset'), $config->get('height')];

        $mirror = fn (array $span, bool $mirrored, int $length): array => $mirrored ? [$length - $span[1] - $span[0], $span[1]] : $span;

        [$columns, $rows] = $from->exchangesAxes() ? [$down, $across] : [$across, $down];
        $columns = $mirror($columns, $from->reversesColumns() !== $to->reversesColumns(), $ram_columns);
        $rows = $mirror($rows, $from->reversesRows() !== $to->reversesRows(), $ram_rows);
        [$across, $down] = $to->exchangesAxes() ? [$rows, $columns] : [$columns, $rows];

        $config->set('x_offset', $across[0]);
        $config->set('width', $across[1]);
        $config->set('y_offset', $down[0]);
        $config->set('height', $down[1]);
    }

    private function sendGamma(GC9A01OpCode $first, GC9A01OpCode $second, GC9A01Gamma $gamma): void
    {
        [$low, $high] = array_chunk($gamma->toBytes(), 6);

        $this->transport->batch(function () use ($first, $second, $low, $high): void {
            $this->sendCommand($first, $low);
            $this->sendCommand($second, $high);
        });
    }

    /** Opens the chip's own registers, which stay open until it is reset. The two commands have to follow each other. */
    private function unlock(): void
    {
        $this->sendCommand(GC9A01OpCode::INTER_REGISTER_ENABLE_1);
        $this->sendCommand(GC9A01OpCode::INTER_REGISTER_ENABLE_2);
    }

    /** @param  list<array{0: int, 1: list<int>}>  $commands */
    private function sendVendor(array $commands): void
    {
        foreach ($commands as [$command, $parameters]) {
            $this->transport->command($command, $parameters);
        }
    }
}
