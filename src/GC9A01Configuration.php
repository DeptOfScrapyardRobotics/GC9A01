<?php

namespace DeptOfScrapyardRobotics\Displays\GC9A01;

use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01GrayscaleVoltage;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01MADControl;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01OutputDirection;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01InversionMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01TearingEffect;
use ReflectionMethod;
use ReflectionParameter;

/**
 * A GC9A01's geometry and settings. The defaults drive the usual 240×240 round IPS module. Width, height and the
 * offsets describe the picture as the configured orientation shows it. A setting the panel can change at run time is
 * also a magic property on the panel under the same key.
 */
class GC9A01Configuration
{
    protected bool $display_on = false;

    protected bool $sleep_mode_on = false;

    protected GC9A01MADControl $mad_ctrl;

    protected GC9A01Gamma $gamma_positive;

    protected GC9A01Gamma $gamma_negative;

    /**
     * @param  int  $x_offset  controller columns left of the glass, in the configured orientation
     * @param  int  $y_offset  controller rows above it
     * @param  bool  $bgr  the glass has its blue and red filters swapped
     * @param  bool  $refresh_bottom_to_top  the order the glass is refreshed in; the picture does not move
     * @param  bool  $refresh_right_to_left  likewise
     * @param  ?GC9A01Gamma  $gamma_positive  null is the curve this package ships
     * @param  ?GC9A01Gamma  $gamma_negative  null is the curve this package ships
     *
     * @throws GC9A01Exception for a value the chip has no place for
     */
    public function __construct(
        protected int $width = 240,
        protected int $height = 240,
        protected int $x_offset = 0,
        protected int $y_offset = 0,
        protected int $max_packet_size = 2048,
        GC9A01Orientation $orientation = GC9A01Orientation::NORMAL,
        bool $bgr = true,
        bool $refresh_bottom_to_top = false,
        bool $refresh_right_to_left = false,
        protected GC9A01ColorMode $color_mode = GC9A01ColorMode::COLOR16,
        protected bool $invert_display = true,
        protected GC9A01OutputDirection $output_direction = new GC9A01OutputDirection,
        protected GC9A01GrayscaleVoltage $grayscale_voltage = new GC9A01GrayscaleVoltage,
        protected GC9A01InversionMode $inversion_mode = GC9A01InversionMode::FOUR_DOT,
        protected GC9A01TearingEffect $tearing_effect = GC9A01TearingEffect::EACH_REFRESH,
        ?GC9A01Gamma $gamma_positive = null,
        ?GC9A01Gamma $gamma_negative = null,
    ) {
        GC9A01Exception::ensureBetween('width', $width, 1, 0xFFFF);
        GC9A01Exception::ensureBetween('height', $height, 1, 0xFFFF);
        GC9A01Exception::ensureBetween('x_offset', $x_offset, 0, 0xFFFF);
        GC9A01Exception::ensureBetween('y_offset', $y_offset, 0, 0xFFFF);

        $this->mad_ctrl = new GC9A01MADControl($orientation, $bgr, $refresh_bottom_to_top, $refresh_right_to_left);

        $curve = GC9A01Gamma::fromBytes([0x45, 0x09, 0x08, 0x08, 0x26, 0x2A, 0x43, 0x70, 0x72, 0x36, 0x37, 0x6F]);
        $this->gamma_positive = $gamma_positive ?? $curve;
        $this->gamma_negative = $gamma_negative ?? $curve;
    }

    /**
     * Built from a config entry's `panel` array: constructor arguments by name.
     *
     * @param  array<string, mixed>  $panel
     *
     * @throws GC9A01Exception for a key the constructor does not take
     */
    public static function fromArray(array $panel): static
    {
        $known = array_map(
            static fn (ReflectionParameter $parameter): string => $parameter->getName(),
            (new ReflectionMethod(static::class, '__construct'))->getParameters(),
        );

        foreach (array_keys($panel) as $key) {
            if (! in_array($key, $known, true)) {
                throw GC9A01Exception::invalidProperty((string) $key, static::class);
            }
        }

        return new static(...$panel);
    }

    public function get(string $var): mixed
    {
        return property_exists($this, $var) ? $this->$var : throw GC9A01Exception::invalidProperty($var, static::class);
    }

    public function set(string $var, mixed $value): void
    {
        if (! property_exists($this, $var)) {
            throw GC9A01Exception::invalidProperty($var, static::class);
        }

        $this->$var = $value;
    }
}
