<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01DisplayFunctionControl;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01FrameRate;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma1;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma2;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma3;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma4;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01MADControl;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl2;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl3;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl4;
use DeptOfScrapyardRobotics\Displays\GC9A01\Concerns\GC9A01API;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01OpCode;
use Exception;
use Fabricate\Contracts\Circuits\Attributes\IntegratedCircuit;
use Fabricate\Contracts\Circuits\IntegratedCircuit as CircuitContract;
use Fabricate\Contracts\Displays\Interfaces\FullColorDisplay;
use Fabricate\Contracts\Displays\Interfaces\PartiallyRefreshable;
use Fabricate\Contracts\NutsAndBolts\BootSequence;
use Fabricate\Framebuffers\DataObjects\DumpedBuffer;
use Fabricate\Framebuffers\FormatSpec;
use GeneralPurposeIO\Digital\DigitalIO;
use GeneralPurposeIO\Digital\DigitalOutputPin;
use GeneralPurposeIO\SPI\SPI;
use GeneralPurposeIO\SPI\SPIDevice;

#[IntegratedCircuit('SPI', 'DigitalIO')]
class GC9A01 implements CircuitContract, BootSequence, FullColorDisplay, PartiallyRefreshable
{
    use GC9A01API;

    protected FormatSpec $format_spec;

    /**
     * @throws Exception
     */
    public function __construct(
        protected GC9A01CarrierTransport $transport,
        protected int $width,
        protected int $height,
        protected int $max_packet_size,
        protected GC9A01MADControl $_mad_ctrl,
        protected GC9A01ColorMode $_color_mode,
        protected GC9A01DisplayFunctionControl $_display_fn_ctrl,
        protected GC9A01PowerControl2 $_power_control_2,
        protected GC9A01PowerControl3 $_power_control_3,
        protected GC9A01PowerControl4 $_power_control_4,
        protected GC9A01FrameRate $_frame_rate,
        protected GC9A01Gamma1 $_gamma1,
        protected GC9A01Gamma2 $_gamma2,
        protected GC9A01Gamma3 $_gamma3,
        protected GC9A01Gamma4 $_gamma4,
        bool $boot_now = false,
    ) {
        $this->format_spec = $this->_generateFormatSpec();

        if ($boot_now) {
            $this->boot();
        }
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function formatSpec(): FormatSpec
    {
        return $this->format_spec;
    }

    public function generateFormatSpec(): FormatSpec
    {
        $this->format_spec = $this->_generateFormatSpec();

        return $this->format_spec;
    }

    /**
     * Frame the target rectangle with the column/row address registers, open
     * a RAM write, and stream the row-major pixel bytes; the transport chunks
     * them by max_packet_size.
     */
    public function transmit(DumpedBuffer $frame): void
    {
        $this->setAddressWindow(
            $frame->origin_x,
            $frame->origin_y,
            $frame->width ?? $this->width,
            $frame->height ?? $this->height
        );

        $this->command(GC9A01OpCode::WRITE_MEMORY_START);
        $this->data($frame->raw_data);
    }

    public function close(): void
    {
        $this->transport->close();
    }

    /**
     * @throws GC9A01Exception
     */
    public static function spi(
        string|int $spi_device,
        string|int $chip_select,
        string|int $digital_device,
        int $dc_pin,
        int $rst_pin,
        ?string $spi_adapter = null,
        ?string $digital_adapter = null,
        int $width = 240,
        int $height = 240,
        int $max_packet_size = 4092,
        ?GC9A01MADControl $mad_ctrl = null,
        GC9A01ColorMode $color_mode = GC9A01ColorMode::COLOR16,
        ?GC9A01DisplayFunctionControl $display_fn_ctrl = null,
        ?GC9A01PowerControl2 $power_control_2 = null,
        ?GC9A01PowerControl3 $power_control_3 = null,
        ?GC9A01PowerControl4 $power_control_4 = null,
        ?GC9A01FrameRate $frame_rate = null,
        ?GC9A01Gamma1 $gamma1 = null,
        ?GC9A01Gamma2 $gamma2 = null,
        ?GC9A01Gamma3 $gamma3 = null,
        ?GC9A01Gamma4 $gamma4 = null,
        bool $boot_now = true,
    ): static {
        $bus = SPI::adapter($spi_adapter)->device($spi_device)
            ->mode(0)->speed(40000000)->bus();

        $spi = $bus->select($chip_select);

        if (! $bus->canServeDigitalPins()) {
            $bus = DigitalIO::adapter($digital_adapter)->device($digital_device)->bus();
        }

        $dc = $bus->output($dc_pin);
        $rst = $bus->output($rst_pin);

        return static::fromSPIBus(
            $spi,
            $dc,
            $rst,
            $width,
            $height,
            $max_packet_size,
            $mad_ctrl,
            $color_mode,
            $display_fn_ctrl,
            $power_control_2,
            $power_control_3,
            $power_control_4,
            $frame_rate,
            $gamma1,
            $gamma2,
            $gamma3,
            $gamma4,
            $boot_now,
        );
    }

    /**
     * @throws GC9A01Exception
     * @throws Exception
     */
    public static function fromSPIBus(
        SPIDevice $spi,
        DigitalOutputPin $dc,
        DigitalOutputPin $rst,
        int $width = 240,
        int $height = 240,
        int $max_packet_size = 4092,
        ?GC9A01MADControl $mad_ctrl = null,
        GC9A01ColorMode $color_mode = GC9A01ColorMode::COLOR16,
        ?GC9A01DisplayFunctionControl $display_fn_ctrl = null,
        ?GC9A01PowerControl2 $power_control_2 = null,
        ?GC9A01PowerControl3 $power_control_3 = null,
        ?GC9A01PowerControl4 $power_control_4 = null,
        ?GC9A01FrameRate $frame_rate = null,
        ?GC9A01Gamma1 $gamma1 = null,
        ?GC9A01Gamma2 $gamma2 = null,
        ?GC9A01Gamma3 $gamma3 = null,
        ?GC9A01Gamma4 $gamma4 = null,
        bool $boot_now = true,
    ): static {
        $transport = new GC9A01CarrierTransport(spi: $spi, dc: $dc, rst: $rst);

        $mad_ctrl ??= new GC9A01MADControl;
        $display_fn_ctrl ??= new GC9A01DisplayFunctionControl;
        $power_control_2 ??= new GC9A01PowerControl2;
        $power_control_3 ??= new GC9A01PowerControl3;
        $power_control_4 ??= new GC9A01PowerControl4;
        $frame_rate ??= new GC9A01FrameRate;
        $gamma1 ??= new GC9A01Gamma1;
        $gamma2 ??= new GC9A01Gamma2;
        $gamma3 ??= new GC9A01Gamma3;
        $gamma4 ??= new GC9A01Gamma4;

        return new static(
            $transport,
            $width,
            $height,
            $max_packet_size,
            $mad_ctrl,
            $color_mode,
            $display_fn_ctrl,
            $power_control_2,
            $power_control_3,
            $power_control_4,
            $frame_rate,
            $gamma1,
            $gamma2,
            $gamma3,
            $gamma4,
            $boot_now,
        );
    }
}
