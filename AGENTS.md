# Agent guidelines — dept-of-scrapyard-robotics/gc9a01

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist). Read [`.okf/index.md`](.okf/index.md) before changing code. When you learn something durable, update the concept, bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/gc9a01` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Displays\GC9A01\` → `src/`.
- **The package stands alone.** It holds its own panel, configuration, transports, `spi()` factory, `GC9A01Orientation`, `GC9A01ColorMode`, `GC9A01MADControl` and `GC9A01Exception`. It never requires or extends another chip package; a chip that takes the same commands carries its own code for them.
- **Requires** `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts` and `venusian-voyager/vessel` only. Requires follow imports. `gpio/digital`, `gpio/spi` and the adapters are `suggest`. No graphics package.
- **Everything is a transaction.** The transport records into a `Transaction` and runs it with `TransactionRunner`; a conversation of several commands goes in `batch()`. Never call the bus's own `write()`, never sleep in PHP: `pause()`. The package never copies memory and never names a bus kind or driver.
- **Reach the framework through the container.** 0.12 has no protocol aliases or facades. The factory resolves `gpio.spi` / `gpio.digital` from `ControlPanel::getInstance()`; apps call `app('circuit')->conjure()`.
- **Registers are named for what they do.** The three voltage commands are one `GC9A01GrayscaleVoltage`; two gamma commands are one `GC9A01Gamma`. A register read from bytes gives the same bytes back, and a test proves it.
- **Undocumented commands stay bytes.** They live in `GC9A01VendorSequence`, in the order the makers send them. `tests/BootTest.php` pins the whole boot.
- Config merges under `circuits.gc9a01`; publish tag `gc9a01-config`. Defaults are `driver => 'none'`.
- Enums int-backed, FULLY UPPERCASE cases. No class constants. `is_null($x)`.

## Verification

`vendor/bin/pest` as `.okf/runbooks/testing.md` describes, under NTS and ZTS PHP before every commit; CI runs it on Ubuntu and macOS, PHP 8.4 to 8.6, NTS and ZTS. Suites stay hardware-free. A picture is proven only when someone watched the panel show it.
