<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts;

/**
 * Display function control (0xB6): which end of the glass the drivers start from, as the module's maker wired it. To
 * turn the picture use the orientation, which also turns the panel's size.
 */
readonly class GC9A01OutputDirection
{
    /**
     * @param  bool  $rows_reversed  GS, bit 6: gate line 32 first
     * @param  bool  $columns_reversed  SS, bit 5: source line 360 first
     */
    public function __construct(
        public bool $rows_reversed = false,
        public bool $columns_reversed = true,
    ) {}

    /** @return list<int> the first byte has to be sent and is ignored */
    public function toBytes(): array
    {
        return [0x00, (int) $this->rows_reversed << 6 | (int) $this->columns_reversed << 5];
    }

    /** @param  list<int>  $bytes */
    public static function fromBytes(array $bytes): static
    {
        return new static(($bytes[1] & 0x40) !== 0, ($bytes[1] & 0x20) !== 0);
    }
}
