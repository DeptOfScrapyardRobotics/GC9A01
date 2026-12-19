---
type: Runbook
title: Testing
description: The suite on the published 0.12 components, CI on Ubuntu and macOS, and the live check on an FT232H.
tags: [testing, pest, ci, hardware]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-19T19:30:00Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
---

# Suite

Recording fake buses and pins; no hardware.[^pest] `composer update`, then `vendor/bin/pest`, both with the PHP under test: a release covers PHP 8.4, 8.5 and 8.6, each NTS and ZTS, and Composer resolves for the PHP that runs it. Everything it needs, the `gpio/*` and `venusian-voyager/*` 0.12 components, comes from Packagist, so there is no path repository. Afterwards delete `vendor/` and `composer.lock`: the repo keeps neither. A scratch copy keeps them out of it; make the copy from the working tree (rsync or cp), not `git archive`: `.gitattributes` export-ignores `tests/`, so an archive has no suite.

# CI

`.github/workflows/tests.yml` runs the suite on every push and pull request: Ubuntu 24.04 and macOS 15, PHP 8.4, 8.5 and 8.6, NTS and ZTS, with no extension installed. On Ubuntu the PHP comes from packages.sury.org and the thread-safe one from the php-io-extensions apt repository; on macOS from Homebrew and, thread-safe, from shivammathur/php.

# Live

Bench: a module on an FT232H, CS D4, DC D5, RST D6, 30 MHz. A scratch script, never committed, conjures the panel through the real provider. Announce it with `say` first; someone watches.

1. `fill()` red, green, blue: colors right.
2. A red ring at the edge and a white F, from memory and from a list: the F reads upright and the ring is whole.
3. Each rotation, the frame sent again after it.
4. 18-bit color and back.

[^pest]: tests/Pest.php
