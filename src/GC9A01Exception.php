<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use Fabricate\Contracts\Circuits\CircuitException;

class GC9A01Exception extends CircuitException
{
    public static function transportMissingProtocol(): static
    {
        return new static('GC9A01 Displays require an SPI capable connection.');
    }

    public static function missingDigitalPins(): static
    {
        return new static('GC9A01 Displays require SPI connections to enable DC and RST DigitalOutput pins.');
    }

    public static function invalidRegisterValue(string $field, int $value, int $min, int $max): static
    {
        return new static("Valid $field values are between $min and $max, you input $value.");
    }
}
