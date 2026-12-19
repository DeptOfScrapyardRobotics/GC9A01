<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts;

use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Exception;

/**
 * One polarity's gamma curve, over two commands of six bytes: 0xF0 and 0xF1 negative, 0xF2 and 0xF3 positive. It is the
 * voltage picked for each listed gray level, and two shape selectors between them: 18 fields in 12 bytes.
 */
readonly class GC9A01Gamma
{
    /** @throws GC9A01Exception for a value its field has no room for */
    public function __construct(
        public int $v0,
        public int $v1,
        public int $v2,
        public int $v4,
        public int $v6,
        public int $v13,
        public int $v20,
        public int $v27,
        public int $v36,
        public int $v43,
        public int $v50,
        public int $v57,
        public int $v59,
        public int $v61,
        public int $v62,
        public int $v63,
        public int $j0,
        public int $j1,
    ) {
        $most = [
            'v0' => 0x0F, 'v1' => 0x3F, 'v2' => 0x3F, 'v4' => 0x1F, 'v6' => 0x1F, 'v13' => 0x0F, 'v20' => 0x7F, 'v27' => 0x07, 'v36' => 0x07,
            'v43' => 0x7F, 'v50' => 0x0F, 'v57' => 0x1F, 'v59' => 0x1F, 'v61' => 0x3F, 'v62' => 0x3F, 'v63' => 0x0F, 'j0' => 0x03, 'j1' => 0x03,
        ];

        foreach ($most as $field => $limit) {
            GC9A01Exception::ensureBetween("gamma {$field}", $this->$field, 0, $limit);
        }
    }

    /** @return list<int> the first command's six bytes, then the second's */
    public function toBytes(): array
    {
        return [
            $this->j0 << 6 | $this->v1, $this->j1 << 6 | $this->v2, $this->v4, $this->v6, $this->v0 << 4 | $this->v13, $this->v20,
            $this->v43, $this->v27 << 5 | $this->v57, $this->v36 << 5 | $this->v59, $this->v61, $this->v62, $this->v50 << 4 | $this->v63,
        ];
    }

    /**
     * @param  list<int>  $bytes  both commands' bytes in a row, as a vendor's init code lists them
     *
     * @throws GC9A01Exception for another count, or a bit outside the fields
     */
    public static function fromBytes(array $bytes): static
    {
        if (count($bytes) !== 12) {
            throw GC9A01Exception::wrongParameterCount('gamma', 12, count($bytes));
        }

        [$b1, $b2, $b3, $b4, $b5, $b6, $b7, $b8, $b9, $b10, $b11, $b12] = $bytes;

        return new static(
            v0: $b5 >> 4, v1: $b1 & 0x3F, v2: $b2 & 0x3F, v4: $b3, v6: $b4, v13: $b5 & 0x0F, v20: $b6,
            v27: $b8 >> 5, v36: $b9 >> 5, v43: $b7, v50: $b12 >> 4, v57: $b8 & 0x1F, v59: $b9 & 0x1F, v61: $b10, v62: $b11, v63: $b12 & 0x0F,
            j0: $b1 >> 6, j1: $b2 >> 6,
        );
    }
}
