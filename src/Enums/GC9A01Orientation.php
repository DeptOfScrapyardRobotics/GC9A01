<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Enums;

/**
 * The eight ways the picture can sit on the glass, over MADCTL's top three bits: MY turns rows around, MX turns
 * columns around, MV exchanges the two. Named from the chip's own order after reset; which one reads upright depends
 * on how the glass sits on its board.
 */
enum GC9A01Orientation: int
{
    case NORMAL = 0b000;
    case TRANSPOSED = 0b001;
    case MIRRORED_LEFT_RIGHT = 0b010;
    case ROTATED_90 = 0b011;
    case MIRRORED_TOP_BOTTOM = 0b100;
    case ROTATED_270 = 0b101;
    case ROTATED_180 = 0b110;
    case TRANSPOSED_180 = 0b111;

    /** MY: row addresses run from the last row to the first. */
    public function reversesRows(): bool
    {
        return ($this->value & 0b100) !== 0;
    }

    /** MX: column addresses run from the last column to the first. */
    public function reversesColumns(): bool
    {
        return ($this->value & 0b010) !== 0;
    }

    /** MV: the panel's width runs along the controller's rows. */
    public function exchangesAxes(): bool
    {
        return ($this->value & 0b001) !== 0;
    }
}
