---
type: Component
title: GC9A01
description: The panel's classes and commands, its registers, the boot sequence, live timings.
resource: src/GC9A01.php
tags: [gc9a01, round, tft, spi]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-19T19:30:00Z }
sources:
  - id: datasheet
    resource: https://files.waveshare.com/wiki/common/GC9A01A.pdf
    title: GC9A01 datasheet V1.0 preliminary
  - id: chip
    resource: src/GC9A01.php
    title: GC9A01
  - id: vendor
    resource: src/GC9A01VendorSequence.php
    title: GC9A01VendorSequence
---

# The package stands alone

It requires no other chip package. Everything a GC9A01 needs is here:[^chip]

| Class | Role |
|---|---|
| `GC9A01` | the panel: windows, pixels, `fill()`, every setting, `_boot()`, `kernelFirmware()`; `spi()` from `Concerns\ConjuresOverSPI` |
| `GC9A01Configuration` | geometry and settings, built from a config entry's `panel` array by argument name |
| `Transports\GC9A01DataTransport` | commands, pixel bytes, pauses and reset recorded into one transaction; `batch()` |
| `Transports\GC9A01SPITransport` | 4-wire SPI: DC low for the command byte, high for parameters and pixels; RST pulse |
| `Transports\KernelFirmwareTransport` | keeps a boot as the file Linux's panel-mipi-dbi driver loads |
| `Enums\GC9A01OpCode` | every command the datasheet describes |
| `Enums\GC9A01Orientation`, `Breakouts\GC9A01MADControl` | MADCTL `36`: bits 7-5 MY, MX, MV; bit 4 vertical refresh order; bit 3 BGR; bit 2 horizontal refresh order |
| `Enums\GC9A01ColorMode` | COLMOD `3A`: 12, 16 or 18 bits, with each depth's `PanelLayout` |
| `GC9A01Exception` | every refusal; descends from the framework's `CircuitException` |

# The panel's commands

Sleep `10` / `11`, inversion `20` / `21`, display `28` / `29`, the `2A` / `2B` / `2C` window, MADCTL and COLMOD.[^datasheet] RAM is 240×240, so a glass that fills it needs no offsets in any orientation; a smaller glass keeps its place because a turn finds it in RAM under the old orientation and addresses it under the new one. COLMOD goes out as the bare interface field (`05`): the RGB interface's bits are ignored over SPI. Waking takes 120 ms, which `setSleepMode(false)` waits out inside its transaction.

# Its own registers

| Command | Setting | Fields |
|---|---|---|
| `B6` | `output_direction` | byte 1 ignored; byte 2: bit 6 GS rows, bit 5 SS columns |
| `C3`, `C4`, `C9` | `grayscale_voltage` | 7, 7 and 6 bits, 20 mV a step |
| `E8` | `inversion_mode` | bits 7-4; the low half is undocumented, `4` at power-on |
| `34` / `35` | `tearing_effect` | `35` takes one byte, bit 0 adds the line pulses |
| `F0` + `F1` | `gamma_negative` | 18 fields in 12 bytes |
| `F2` + `F3` | `gamma_positive` | the same |

VREG1A = 4 + 0.02 × (C9 + C3), VREG1B = 0.3 + 0.02 × C3, VREG2A = −3.4 + 0.02 × (C4 − C9), VREG2B = 0.3 + 0.02 × C4.[^datasheet]

The datasheet titles `E8` "Frame Rate" and documents only the inversion mode in it.

# Boot

One transaction: reset, `EF`, `EB`, unlock (`FE` then `EF`), `EB`, then the documented registers with `GC9A01VendorSequence`'s commands between them, `35`, `21`, `11` with its 120 ms, `29`.[^vendor] The unlock lasts until a reset, so a setter needs none of its own. `tests/BootTest.php` pins every byte.

# Live reference

2026-12-15, FT232H at 30 MHz, CS D4, DC D5, RST D6, driver `ftdi`: boot 292 ms, `fill()` 35 ms, frame from memory 37 ms, 64×64 window 2.8 ms, 18-bit fill 53 ms.

[^datasheet]: GC9A01 datasheet V1.0 preliminary
[^chip]: GC9A01
[^vendor]: GC9A01VendorSequence
