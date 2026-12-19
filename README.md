# gc9a01

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/gc9a01.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/gc9a01)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/gc9a01.svg)](LICENSE)

Drive GC9A01 round color TFT displays from PHP over SPI, using the ScrapyardIO GPIO framework.

`dept-of-scrapyard-robotics/gc9a01` boots the controller with its makers' init sequence and writes frames into its RAM, whole or a window at a time. Describe the wiring in a config file, ask the circuit catalog for the panel, and send it bytes packed the way its `layout()` says, as a list or straight from memory. Orientation, color mode, inversion and the chip's voltage, gamma and timing registers are typed settings.

```
ext-chardev, ext-gpiod / ext-ftdi      1:1 kernel, libgpiod and libftdi calls
  → microscrap/scrapyard-linux | -ftdi   the `native` and `ftdi` drivers
    → scrapyard-io/framework             protocol managers, transactions, the circuit catalog
      → dept-of-scrapyard-robotics/gc9a01   ← this package
```

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/spi`, `gpio/digital`, `gpio/integrated-circuits`)
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

No graphics package and no other chip package is needed.

## Installation

```bash
composer require dept-of-scrapyard-robotics/gc9a01
php computer vendor:publish --tag=gc9a01-config
```

The service provider is discovered automatically. It merges the wiring config under `circuits.gc9a01` and registers the panel with the circuit catalog. Publishing writes `config/circuits/gc9a01.php`, with `driver => 'none'` until you fill in your bench.

## Quick start

A module on an FT232H: chip select on D4, DC on D5, RST on D6.

```php
// config/circuits/gc9a01.php
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'ftdi',
            'device' => 'ft232h',
            'chip_select' => 0,
            'speed' => 30_000_000,
            'dc' => ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 1],
            'rst' => ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 2],
        ],
    ],
];
```

```php
$panel = app('circuit')->conjure('gc9a01');   // connected, reset and booted

$panel->fill(0, 0, 255);                       // solid blue

// 16-bit, high byte first: a magenta 64×64 block in the middle
$magenta = array_merge(...array_fill(0, 64 * 64, [0xF8, 0x1F]));
$panel->transmit(88, 88, $magenta, 64, 64);

// a whole frame already in memory, at $address
$panel->transmitFrom(0, 0, [[$address, 240 * 240 * 2]]);
```

You send a 240×240 square; the glass shows the circle inside it.

## Connecting

`conjure('gc9a01')` reads `circuits.gc9a01`, picks `default_config` (or the config you name), and calls the `spi()` factory with that entry's keys. You can call `spi()` directly too. Either way you get a booted panel unless you pass `boot_now: false`.

```php
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;

$panel = GC9A01::spi(
    'ftdi', 'ft232h',
    dc: ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 1],
    rst: ['driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 2],
    chip_select: 0,
    speed: 30_000_000,
);
```

A bus or pin device that isn't connected yet is connected by the factory. One your app already connected is shared as it is, so the panel can sit on a bus with other chips. The factory opens an unconnected bus in `mode` (0 by default) and refuses a bus your app already opened in a different mode. It sets this chip select's clock to `speed`, 10 MHz by default, whatever the bus runs at. DC and RST are opened after the bus, so on an FT232H they ride the same USB context as its SPI engine. The FT232H's `chip_select` numbers are its GPIO pins: 0–3 are D4–D7, 4–11 are C0–C7.

### Building the transport yourself

```php
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01;
use DeptOfScrapyardRobotics\Displays\GC9A01\GC9A01Configuration;
use DeptOfScrapyardRobotics\Displays\GC9A01\Transports\GC9A01SPITransport;

$spi = app('gpio.spi')->driver('native')->connectTo(0)->mode(0)->speed(10_000_000)->register()->device(0, 0);
$pins = app('gpio.digital')->driver('native')->connectTo(0)->register();

$panel = new GC9A01(new GC9A01SPITransport($spi, $pins->output(0, 25), $pins->output(0, 27)), new GC9A01Configuration, boot_now: true);
```

## Panel configuration

A config entry's `panel` array holds `GC9A01Configuration`'s arguments by name. Every key is optional; the defaults drive the usual 240×240 module.

| Key | Default | Meaning |
|---|---|---|
| `width`, `height` | 240, 240 | the picture's size as the configured orientation shows it |
| `x_offset`, `y_offset` | 0, 0 | controller columns left of the glass and rows above it |
| `max_packet_size` | 2048 | bytes per data packet |
| `orientation` | `GC9A01Orientation::NORMAL` | which way the picture sits: eight cases, the four rotations and their mirrors |
| `bgr` | `true` | the glass has its blue and red filters swapped |
| `refresh_bottom_to_top`, `refresh_right_to_left` | `false` | the order the glass is refreshed in; the picture does not move |
| `color_mode` | `GC9A01ColorMode::COLOR16` | `COLOR12`, `COLOR16` or `COLOR18` |
| `invert_display` | `true` | display inversion, on for the usual module |
| `output_direction` | `GC9A01OutputDirection` | which end of the glass the row and column drivers start from |
| `grayscale_voltage` | `GC9A01GrayscaleVoltage` | the voltages gray levels are made between |
| `inversion_mode` | `GC9A01InversionMode::FOUR_DOT` | how the drive polarity alternates: `COLUMN`, or every `ONE_DOT` to `EIGHT_DOT` |
| `tearing_effect` | `GC9A01TearingEffect::EACH_REFRESH` | what the TE pin reports: `OFF`, `EACH_REFRESH` or `EACH_LINE` |
| `gamma_positive`, `gamma_negative` | the curve this package ships | one `GC9A01Gamma` per polarity |

The init sequence also holds 31 commands the datasheet does not describe. `GC9A01VendorSequence` lists them as the makers publish them.

## Drawing

`layout()` says how the bytes are packed, and changes with `color_mode`. Rows run top to bottom and pixels left to right:

| Mode | `layout()` | Packing |
|---|---|---|
| 12-bit | `PanelLayout::RGB444_PACKED` | two pixels in three bytes |
| 16-bit | `PanelLayout::RGB565_HIGH_BYTE_FIRST` | two bytes a pixel |
| 18-bit | `PanelLayout::RGB666_PADDED` | three bytes a pixel, each channel in the top six bits |

`transmit($x, $y, $bytes, $width, $height)` writes those bytes into the rectangle at `($x, $y)`. Width and height default to the whole panel. The window must fit on the panel and the bytes must fill it exactly, with an even width in 12-bit color; anything else is refused before a byte goes out. To redraw part of the screen, send only that window. The window and its bytes go out as one transaction, in packets of `max_packet_size` bytes.

`fill($red, $green, $blue)` paints the whole panel one color. Channels are 0 to 255, scaled to the color mode in force.

Measured on an FT232H at 30 MHz, in 16-bit color:

| | Time |
|---|---|
| Boot | 292 ms |
| `fill()` | 35 ms |
| Full frame, from memory | 37 ms |
| 64×64 window | 2.8 ms |

About 260 ms of a boot is the waits the chip needs after a reset and after waking.

### From memory

`transmitFrom($x, $y, $spans, $width, $height)` takes the same bytes as `transmit()`, already in memory in this process, as `[address, length]` spans. No PHP string or array holds them. Both adapters can send from memory; a bus that can't is refused with `busCannotSend()` before anything goes out. The memory must stay valid until the call returns.

### Piping

`openWindow($x, $y, $width, $height)` sets the window, starts the memory write and leaves DC high. The window's bytes then go out on `pixelBus()`, the SPI connection itself:

```php
$panel->openWindow(0, 0, 240, 240);
$panel->pixelBus()->writeFrom([[$address, 240 * 240 * 2]]);
```

`pixelBus()` is `null` when the connection can't send from memory.

## Settings

Every setting that can change on a running panel is a property under its configuration key. Reading it returns what the driver last wrote, and assigning it writes the chip and then the configuration:

```php
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01Gamma;
use DeptOfScrapyardRobotics\Displays\GC9A01\Breakouts\GC9A01GrayscaleVoltage;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01ColorMode;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01Orientation;
use DeptOfScrapyardRobotics\Displays\GC9A01\Enums\GC9A01TearingEffect;

$panel->display_on = false;             // blank; RAM keeps the picture
$panel->display_on = true;
$panel->sleep_mode_on = true;           // low power
$panel->sleep_mode_on = false;          // waits 120 ms
$panel->orientation = GC9A01Orientation::ROTATED_90;   // send the frame again after it
$panel->color_mode = GC9A01ColorMode::COLOR18;
$panel->tearing_effect = GC9A01TearingEffect::OFF;
$panel->grayscale_voltage = new GC9A01GrayscaleVoltage(positive: 0x3C, negative: 0x3C, amplitude: 0x28);
$panel->grayscale_voltage->positiveVolts();   // [1.5, 6.0]
$panel->gamma_positive = GC9A01Gamma::fromBytes([0x40, 0x03, 0x08, 0x0B, 0x08, 0x2E, 0x3F, 0x98, 0xB4, 0x14, 0x18, 0xCD]);
```

That covers `display_on`, `sleep_mode_on`, `invert_display`, `orientation`, `mad_ctrl`, `color_mode`, `output_direction`, `grayscale_voltage`, `inversion_mode`, `tearing_effect` and both gamma curves. The setter methods behind them, such as `setDisplay()` and `setPixelFormat()` (which also takes 12, 16 or 18), are public too.

Everything inside `batch()` goes out as one transaction:

```php
$panel->transport()->batch(function () use ($panel) {
    $panel->invert_display = false;
    $panel->orientation = GC9A01Orientation::ROTATED_180;
});
```

## A panel the Linux kernel drives

Linux's `panel-mipi-dbi` driver can own a panel instead, and loads the panel's start-up commands from a firmware file. `GC9A01::kernelFirmware($panel)` returns that file, written from the same boot sequence this package sends, without the reset the kernel does itself. Nothing is opened or sent. The kernel sends 16-bit color, so another `color_mode` is refused. The suite checks the file command for command against what the panel is sent on its own bus; no GC9A01 has been run under the kernel driver with it.

## Errors

Everything throws `GC9A01Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.

Every transaction is checked. A part the bus refuses throws `writeFailed`, naming it. SPI has no acknowledge, so a missing panel can't be detected from the bus.

| Factory | When |
|---|---|
| `notConnected` | the protocol driver handed back no bus or pin |
| `invalidSpiMode` | `mode` isn't 0 to 3 |
| `invalidSpiClock` | `speed` below 1 Hz |
| `wrongSpiMode` | the bus is already open in a different mode than configured |
| `incompletePin` | a `dc` or `rst` config is missing `driver`, `device` or `pin` |
| `writeFailed` | the bus did not take a part of what was sent |
| `busCannotSend` | the bus cannot perform it at all, such as a send from memory; nothing was sent |
| `windowOutsidePanel`, `windowNotWholeUnits`, `wrongByteCount` | a window is off the panel or ends inside a byte, or its bytes don't fill it |
| `invalidPacketSize` | `max_packet_size` below 1 |
| `invalidColorMode` | a color depth the chip doesn't take |
| `kernelFirmwareDepth` | a firmware file asked for in another depth than 16-bit |
| `invalidProperty` | an unknown property, configuration key or `panel` key |

A number outside its register's range throws, naming the setting and the range.

## Closing

```php
$panel->close();
```

`close()` releases the DC and RST pins. The SPI connection belongs to the protocol driver and stays open for other chips. The panel keeps showing its last frame; set `display_on = false` first to blank it.

## Upgrading from 0.6

| 0.6 | 0.12 |
|---|---|
| `GC9A01::spi(...)` with adapters and one argument per register | `conjure('gc9a01')`, or `spi()` with a config entry's keys |
| `formatSpec()`, the `fabricate/*` requirements | `layout()`, which returns a `PanelLayout` |
| `transmit(DumpedBuffer)` | `transmit($x, $y, $bytes, $width, $height)` or `transmitFrom()` |
| `GC9A01MADControl` | `orientation` and `bgr`; the class of that name now holds a `GC9A01Orientation` |
| `GC9A01DisplayFunctionControl` | `GC9A01OutputDirection` |
| `GC9A01PowerControl2`, `3` and `4` | `GC9A01GrayscaleVoltage` |
| `GC9A01FrameRate` | `GC9A01InversionMode`: the datasheet gives that command no frame rate |
| `GC9A01Gamma1` and `2`; `3` and `4` | `gamma_negative`; `gamma_positive` |
| `MYSTERY_REGISTER_1` to `31` | `GC9A01VendorSequence` |

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against recording fake buses and pins, so it needs no hardware.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
