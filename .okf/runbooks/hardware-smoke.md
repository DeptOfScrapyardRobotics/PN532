---
type: Runbook
title: Hardware smoke
description: The reader on an FT232H over SPI, and a tag read and written by hand, through a bench app outside the package.
tags: [hardware, smoke, ft232h, spi, tags]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: base
    resource: src/PN532.php
    title: PN532
---

# Rule

The Pest suite stays hardware-free. The reader is proven by a script in a bench app, never committed here.

# Bench

| Adapter | Bus | Chip select | IRQ | RSTO | INT0 | Driver |
|---|---|---|---|---|---|---|
| FT232H on the Mac | SPI: SCK D0, MOSI D1, MISO D2 | D4 (0) | D5 (pin 1) | D6 (pin 2) | D7 (pin 3) | `ftdi` (`microscrap/scrapyard-ftdi`) |

The breakout's interface selectors are set to SPI.

# The app

A small project with `microscrap/scrapyard-ftdi`, `gpio/spi`, `gpio/digital`, `venusian-voyager/config` and this package from a path repository. It registers the `ftdi` drivers on the SPI and digital managers and calls `PN532::spi('ftdi', 'ft232h', chip_select: 0, irq: ..., rsto: ..., int0: ...)`.

1. The reader alone: `firmware()`, `communicationTest()`, and the three pins' levels. Firmware 1.6, the echo comes back, all three high.
2. `scan()` with nothing on the antenna: null.
3. `scan()` with a tag: its UID, ATQA and SAK.
4. An Ultralight or NTAG: `mifare()->read(4)`, `writePage(4, ...)`, read again, and the old bytes written back.
5. A Classic: `authenticate(4, $key, $tag)`, `read(4)`, `writeBlock(4, ...)`, read again, and the old bytes written back. Never block 0 or a sector's last block.
6. `attach()` on a loop: `present` as the tag is laid down, `removed` as it is lifted.
7. `close()`: the field is off.

Steps 1, 2 and 7 passed on 2026-12-22. Steps 3 to 6 have not been run.

# Related

* [tags](/tags.md) · [host link](/host-link.md)
