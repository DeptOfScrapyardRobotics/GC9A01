# dept-of-scrapyard-robotics/gc9a01 Update Log

## 2026-12-19
* **Version**: 0.12.0 with the scrapyard-io 0.12 ecosystem: `version` 0.12.0, `dev-main` → `0.12.x-dev`; `gpio/*`, `venusian-voyager/*` and the `microscrap/*` suggestions `^0.12.0`; PHP `~8.4.27||^8.5.12`, the framework's floor; Pest v5, since Pest 4 does not install on PHP 8.6. The rebuild logged below as 0.11.5 was never tagged: 0.12.0 is its first release. CI is new: Ubuntu 24.04 and macOS 15, PHP 8.4, 8.5 and 8.6, NTS and ZTS. [testing](/runbooks/testing.md): the suite installs from Packagist, with no path repository.
* **Update**: the package stands alone. The 0.11.5 rebuild had `GC9A01` extend `st77xx`'s panel and required that package; a chip package never requires or extends another. [controller](/controller.md): its own `GC9A01` panel, `GC9A01Configuration`, transports, `spi()` factory, `GC9A01MADControl` and `GC9A01Exception`; `GC9A01OpCode` lists every documented command. Requires are `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts` and `venusian-voyager/vessel`.
* **Update**: names, against the untagged 0.11.5: `ST77xxOrientation` → `GC9A01Orientation`, `ST77xxColorMode` → `GC9A01ColorMode`, `ST77xxException` → `GC9A01Exception`. Behavior and every byte sent are unchanged: `tests/BootTest.php` pins the same boot.
* **Creation**: tests for the code now held here: the transport, windows and offsets, sends from memory, turns of a glass smaller than its RAM, the kernel firmware file, and conjuring.
* **Verified**: 81 passed on PHP 8.4, 8.5 and 8.6, each NTS and ZTS, on macOS, and on Ubuntu 24.04 with PHP 8.4 NTS, 8.4 ZTS and 8.5 ZTS, on `gpio/*` 0.12.1, `venusian-voyager/*` 0.12.0 and Pest 5.4.0 from Packagist, with no other chip package installed.
* **Verified**: live on the FT232H at 30 MHz with `scrapyard-ftdi` 0.12.0 and ext-ftdi 0.12.0, conjured through the real providers: boot 310.6 ms, `fill()` red, green and blue 36 ms each. Angel saw the three colors right on the glass.
* **Pending**: the same live run refused the frame sent from memory at its first command, and the FT232H was off USB afterwards. Which came first is not known. The pictures, the turns and 18-bit color have not been run on 0.12.

## 2026-12-15
* **Creation**: 0.11.5, rebuilt on `st77xx`'s panel and the 0.11.5 transactions. [controller](/controller.md): registers from the datasheet; `E8` is the inversion mode, not a frame rate; gamma 1 and 2 are the negative curve, 3 and 4 the positive.
* **Verified**: 31 passed on PHP 8.4 NTS, 8.4 ZTS and 8.5. The FT232H took every send live, and Angel saw the picture on the glass.
