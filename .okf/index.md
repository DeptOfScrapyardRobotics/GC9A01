---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/gc9a01

GC9A01 round 240×240 color TFT driver for `scrapyard-io/framework` 0.12. SPI + DC/RST, conjured from config, boot and windows as single transactions, registers as named breakouts, `layout()` per color mode, sends from memory. It requires no other chip package.

# Concepts

* [Controller](controller.md) - The panel's classes and commands, its registers, the boot sequence, live timings.

# Runbooks

* [Testing](runbooks/testing.md) - The suite, the CI workflow, and the live check on an FT232H.

# Log

* [log.md](log.md)
