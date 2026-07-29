<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Concerns;

use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma1;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma2;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma3;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma4;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl2;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl3;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01PowerControl4;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01OpCode;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;
use Fabricate\Contracts\Framebuffers\Enums\BitDepth;
use Fabricate\Contracts\Framebuffers\Enums\Endianness;
use Fabricate\Contracts\Framebuffers\Enums\PixelFormat;
use Fabricate\Contracts\Framebuffers\Enums\ScanDirection;
use Fabricate\Contracts\NutsAndBolts\BootScaffolding;
use Fabricate\Framebuffers\FormatSpec;

trait GC9A01InternalAPI
{
    use BootScaffolding;

    protected function command(GC9A01OpCode $register, array $command_data = []): int
    {
        return $this->transport->command($register->value, $command_data);
    }

    protected function data(array $data = []): void
    {
        $this->transport->data($data);
    }

    protected function deviceReset(int $sleep_time = 3000): void
    {
        $this->transport->reset($sleep_time);
    }

    protected function mystery(GC9A01OpCode $register): void
    {
        $this->command($register, $register->mysteryPayload());
    }

    protected function setPowerControl(
        GC9A01PowerControl2 $pwr_ctrl2,
        GC9A01PowerControl3 $pwr_ctrl3,
        GC9A01PowerControl4 $pwr_ctrl4,
    ): void {
        $this->setPowerControl2($pwr_ctrl2);
        $this->setPowerControl3($pwr_ctrl3);
        $this->setPowerControl4($pwr_ctrl4);
    }

    protected function setColorControl(
        GC9A01Gamma1 $gamma1,
        GC9A01Gamma2 $gamma2,
        GC9A01Gamma3 $gamma3,
        GC9A01Gamma4 $gamma4,
    ): void {
        $this->setGamma1($gamma1);
        $this->setGamma2($gamma2);
        $this->setGamma3($gamma3);
        $this->setGamma4($gamma4);
    }

    protected function _generateFormatSpec(): FormatSpec
    {
        return new FormatSpec(
            PixelFormat::ROW_MAJOR,
            BitDepth::from($this->_color_mode->bitsPerPixel()),
            ScanDirection::TOP_TO_BOTTOM,
            endianness: Endianness::MSB,
        );
    }

    /**
     * @throws GC9A01Exception
     */
    protected function _boot(): void
    {
        $this->transport = $this->transport->maxPacketSize($this->max_packet_size);

        $this->deviceReset(3000);
        // Unlock the manufacturer register banks (revealed secret pair).
        $this->interRegisterEnable2();
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_1);
        $this->interRegisterEnable1();
        $this->interRegisterEnable2();
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_1);

        // Undocumented bring-up block 0x84..0x8F.
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_2);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_3);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_4);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_5);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_6);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_7);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_8);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_9);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_10);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_11);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_12);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_13);

        // Documented framing registers.
        $this->setDisplayFunctionControl($this->_display_fn_ctrl);
        $this->setMADControl($this->_mad_ctrl);
        $this->setPixelFormat($this->_color_mode);

        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_14);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_15);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_16);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_17);

        // Revealed secret power control registers.
        $this->setPowerControl($this->_power_control_2, $this->_power_control_3, $this->_power_control_4);

        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_18);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_19);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_20);

        // Revealed secret gamma banks.
        $this->setColorControl($this->_gamma1, $this->_gamma2, $this->_gamma3, $this->_gamma4);

        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_21);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_22);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_23);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_24);

        // Revealed secret frame rate.
        $this->setFrameRate($this->_frame_rate);

        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_25);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_26);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_27);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_28);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_29);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_30);
        $this->mystery(GC9A01OpCode::MYSTERY_REGISTER_31);

        $this->tearingEffectLineOn();
        $this->displayInversionOn();
        $this->sleepModeOff();
        $this->displayOn();
    }
}
