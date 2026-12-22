# dept-of-scrapyard-robotics/pn532 Update Log

## 2026-12-22
* **Creation**: 0.12.0, the first release, on `gpio/*` ^0.12.0: SPI, I2C and HSU transports, Type A scans, MIFARE, all 32 host commands, a breakout for each of the 98 host registers, and the watch on the event loop.
* **Change**: reworked into the 0.12 packages' shape. Errors are named constructors on `PN532Exception`. The published config has `spi`, `i2c` and `uart` with `driver => 'none'` and no pin enabled; the FT232H wiring is the README's example. The constructor no longer boots unless told to. `close()` turns the field off and releases the pins. `authenticate()` takes the scanned `PN532Tag`.
* **Change**: the watch is a `Wakeable` loop resource. An IRQ pin that can wake the loop announces each reply; the timer then only keeps the timeout.
* **Change**: the bench script left the package; the bundle replaces `COMMANDS.md`, `REGISTERS.md` and the two first concepts with [overview](/overview.md), [tags](/tags.md), [host link](/host-link.md), [event loop](/event-loop.md), [commands](/commands.md), [registers](/registers.md), [wiring config](/wiring-config.md) and both runbooks.
* **Verified**: 167 passed on PHP 8.4, 8.5 and 8.6 on macOS, each in a fresh copy on `gpio/*`, `venusian-voyager/*` and Pest from Packagist. On an FT232H over SPI: boot, firmware 1.6, the Diagnose echo, IRQ, RSTO and INT0 high at rest, a scan of an empty field, the field off on close. No tag has been read or written yet; I2C, HSU, the watch on hardware, the other tag kinds, peers and target mode have not met hardware.
