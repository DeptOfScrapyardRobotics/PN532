---
type: Module
title: Wiring config
description: circuits.pn532 keys, the three pins, the spi(), i2c() and uart() factories, provider merge, publish tag.
resource: config/
tags: [config, conjure, catalog]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresPN532.php
    title: ConjuresPN532
  - id: provider
    resource: src/Providers/PN532ServiceProvider.php
    title: PN532ServiceProvider
---

# Keys

`config/pn532.php` has `default_config` (`spi`) and `configs.spi`, `configs.i2c` and `configs.uart`, each with exactly its factory's parameters[^factory]:

| Key | In | Default | Takes |
|---|---|---|---|
| `driver`, `device` | all | `'none'`, `''` | the bus driver, and its bus or port |
| `chip_select`, `speed` | spi | `0`, `1000000` | the chip select, and 1 Hz to 5 MHz |
| `slave` | i2c | `0x24` | the chip's address |
| `baud` | uart | `115200` | the rate the chip is at |
| `irq`, `rsto`, `int0` | spi, i2c | `['enabled' => false, 'driver' => 'none', 'device' => '', 'pin' => 0]` | the digital driver, its device and the pin; used only when enabled |
| `timeout_ms` | all | `1000` | how long a command may take, 1 at least |
| `retries` | all | `1` | passive activation retries, 0 to 254 |
| `on_loop`, `name`, `interval_s`, `tags`, `gpio` | all | `false`, `'pn532'`, `0.1`, `true`, `false` | the watch; see [event loop](/event-loop.md) |
| `boot_now` | all | `true` (not in the file) | whether conjuring boots it |

A config under another name carries a `protocol` key that names its factory, which the catalog takes off before it calls it.

# Factories

`spi()` opens the bus in mode 0, LSB first, at `speed`, when it is not connected, and sets this chip select's clock. A bus the app opened in another mode, bit order or word size throws `wrongSpiSettings`; a clock out of range throws before anything is opened. The bus is connected before the pins, so pins on an FT232H ride its context. The three lines are inputs with no bias: the chip drives them both ways.

`uart()` is given a way to open the port again at another rate, which `baud()` uses.

# FT232H

The adapter numbers its spare pins from D4: chip select 0 is D4, and digital pins 1, 2 and 3 are D5, D6 and D7. D0, D1 and D2 are SCK, MOSI and MISO. The bench has CS on D4, IRQ on D5, RSTO on D6 and INT0 on D7.

# Provider

`PN532ServiceProvider` merges the file under `circuits.pn532`, publishes it to `config/circuits/pn532.php` under the tag `pn532-config`, and adds `pn532` to the circuit catalog when one is bound.[^provider]

# Related

* [host link](/host-link.md) · [event loop](/event-loop.md)

[^factory]: ConjuresPN532
[^provider]: PN532ServiceProvider
