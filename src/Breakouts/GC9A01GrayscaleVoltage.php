<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;

/**
 * The voltages gray levels are made between, over three commands: 0xC3 shifts the positive pair, 0xC4 the negative
 * pair, and 0xC9 moves the far end of both away from zero.
 */
readonly class GC9A01GrayscaleVoltage
{
    /**
     * @param  int  $positive  0-127, 20 mV a step
     * @param  int  $negative  0-127, 20 mV a step
     * @param  int  $amplitude  0-63, 20 mV a step
     *
     * @throws GC9A01Exception
     */
    public function __construct(
        public int $positive = 0x13,
        public int $negative = 0x13,
        public int $amplitude = 0x22,
    ) {
        GC9A01Exception::ensureBetween('positive grayscale voltage', $positive, 0, 0x7F);
        GC9A01Exception::ensureBetween('negative grayscale voltage', $negative, 0, 0x7F);
        GC9A01Exception::ensureBetween('grayscale amplitude', $amplitude, 0, 0x3F);
    }

    /** @return array{0: float, 1: float} VREG1B and VREG1A, nearest to zero first */
    public function positiveVolts(): array
    {
        return [round(0.3 + 0.02 * $this->positive, 2), round(4 + 0.02 * ($this->amplitude + $this->positive), 2)];
    }

    /** @return array{0: float, 1: float} VREG2B and VREG2A, nearest to zero first */
    public function negativeVolts(): array
    {
        return [round(0.3 + 0.02 * $this->negative, 2), round(-3.4 + 0.02 * ($this->negative - $this->amplitude), 2)];
    }
}
