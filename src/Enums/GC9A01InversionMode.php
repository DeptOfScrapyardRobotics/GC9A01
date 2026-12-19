<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Enums;

/** How the drive polarity alternates across the glass: command 0xE8, bits 7-4. */
enum GC9A01InversionMode: int
{
    case COLUMN = 0;
    case ONE_DOT = 1;
    case TWO_DOT = 2;
    case FOUR_DOT = 3;
    case EIGHT_DOT = 4;

    /** The register's byte. Its low half is undocumented and keeps the value the chip powers on with. */
    public function toByte(): int
    {
        return $this->value << 4 | 0x04;
    }
}
