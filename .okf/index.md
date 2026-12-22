---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/pn532

PN532 NFC controller driver for `scrapyard-io/framework` 0.12. SPI, I2C or HSU, conjured from config; Type A scans, MIFARE blocks and pages, every host command and register, and each tag as mail on the event loop.

Read this index first, open only concepts task needs. Every concept `status: draft` until human verifies.

# Concepts

* [Package](overview.md) - identity, requires, classes, boot, errors.
* [Tags](tags.md) - scan(), exchange(), MIFARE Classic and Ultralight, the other tag kinds, peers and target mode.
* [Host link](host-link.md) - frames, one command at a time, ACK and reply, IRQ, SPI, I2C and HSU, what is proven on which.
* [Event loop](event-loop.md) - attach(), the watch's turns, its mail, the IRQ pin as a wake.
* [Commands](commands.md) - every host command and the method that sends it; the chip's own settings and tests.
* [Registers](registers.md) - the 98 host registers, their breakouts and fields.
* [Wiring config](wiring-config.md) - circuits.pn532 keys, the three pins, the spi(), i2c() and uart() factories, provider merge, publish tag.

# Runbooks

* [Testing](runbooks/testing.md) - the suite from Packagist on PHP 8.4, 8.5 and 8.6, and the CI workflow.
* [Hardware smoke](runbooks/hardware-smoke.md) - the reader on an FT232H, and a tag read and written by hand, through a bench app.

# Log

* [log.md](log.md)
