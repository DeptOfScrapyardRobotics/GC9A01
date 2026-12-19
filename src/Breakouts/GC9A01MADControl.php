<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts;

use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/**
 * Memory access control, command 0x36: bits 7-5 the orientation, bit 4 the vertical refresh order, bit 3 the glass's
 * color order, bit 2 the horizontal refresh order.
 */
readonly class GC9A01MADControl extends DataRegister
{
    /**
     * @param  bool  $bgr  the glass has its blue and red filters swapped
     * @param  bool  $refresh_bottom_to_top  the order the glass is refreshed in; the picture does not move
     * @param  bool  $refresh_right_to_left  likewise
     */
    public function __construct(
        public GC9A01Orientation $orientation = GC9A01Orientation::NORMAL,
        public bool $bgr = false,
        public bool $refresh_bottom_to_top = false,
        public bool $refresh_right_to_left = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('%03b%b%b%b00', $this->orientation->value, $this->refresh_bottom_to_top, $this->bgr, $this->refresh_right_to_left);
    }

    public static function fromByte(int $byte): static
    {
        return new static(GC9A01Orientation::from($byte >> 5 & 0x07), ($byte & 0x08) !== 0, ($byte & 0x10) !== 0, ($byte & 0x04) !== 0);
    }

    public static function none(): static
    {
        return new static;
    }

    /** The same register with the picture turned. */
    public function turnedTo(GC9A01Orientation $orientation): static
    {
        return new static($orientation, $this->bgr, $this->refresh_bottom_to_top, $this->refresh_right_to_left);
    }
}
