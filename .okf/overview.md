---
type: Module
title: Package
description: PN532 NFC controller driver for scrapyard-io/framework 0.12 — identity, requires, classes, boot, errors.
resource: src/
tags: [overview, nfc, pn532, spi, i2c, uart]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: base
    resource: src/PN532.php
    title: PN532
  - id: exception
    resource: src/PN532Exception.php
    title: PN532Exception
---

# Identity

`dept-of-scrapyard-robotics/pn532` 0.12.0, namespace `DeptOfScrapyardRobotics\Sensors\PN532\`, catalog slug `pn532`. Requires `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts` ^0.12.0 and `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel` ^0.12.0. `gpio/spi`, `gpio/i2c`, `gpio/uart` (the bus), `gpio/digital` (the pins) and `venusian-voyager/io-pools` (the loop) are suggested.

# Classes

| Class | Role |
|---|---|
| `PN532` | `Bootable` + `Sensor`: `scan()`, `exchange()`, `mifare()`, `release()`, `field()`, `gpio()`, `writeGPIO()`, `attach()`, `detach()`, `close()`, and the four command traits[^base] |
| `Concerns\PN532Controller` | the chip's own commands: status, self-tests, SAM, parameters, power-down, RF timings and retries |
| `Concerns\PN532Initiator` | other tag kinds and peers: `listPassiveTargets()`, `autoPoll()`, `select()`, `exchangePart()`, `jump()`, `atr()` |
| `Concerns\PN532TargetMode` | the chip as a card or DEP target |
| `Concerns\PN532Registers` | `readRegisters()`, `writeRegisters()`, `pinMode()`, the CIU timer; see [registers](/registers.md) |
| `PN532Mifare` | Classic and Ultralight commands for the selected tag; see [tags](/tags.md) |
| `PN532Tag`, `PN532Target`, `PN532Peer` | what was found: a Type A tag, a target of any kind, a DEP peer |
| `PN532Watch`, `PN532Event` | the reader on a loop and its mail; see [event loop](/event-loop.md) |
| `PN532Firmware`, `PN532Status`, `PN532GPIO`, `PN532Exchange`, `PN532Activation` | replies, field by field |
| `Transports\PN532Transport` | one command through its ACK to its reply; `PN532SPITransport`, `PN532I2CTransport`, `PN532HSUTransport`; see [host link](/host-link.md) |
| `Transports\PN532Frame` | host frames: building, taking off a stream, checking |
| `Breakouts\*` | `PN532Port3` and a breakout for each register |

# Boot

1. The transport wakes the chip: NSS held low on SPI, a long preamble on HSU, the address itself on I2C.
2. SAMConfiguration: normal mode, IRQ on.
3. GetFirmwareVersion must answer as IC `0x32`.
4. RFConfiguration bounds passive activation to `retries` tries, so a scan of an empty field returns.

The constructor does not boot unless told to; the factories do. Every command boots the reader first when it has not been. On the FT232H the chip answers as firmware 1.6.

# Errors

`PN532Exception` (→ `CircuitException`)[^exception]: `notConnected`, `wrongSpiSettings`, `spiClockOutOfRange`, `noEventLoop`, `nothingToWatch`, `busy`, `timedOut`, `invalidAck`, `rejected`, `unexpectedReply`, `badFrame`, `busFailed`, `wrongChip`, `status`, `malformed`, `outOfRange`, `unsupported`, `wrongLength`, `readOnly`, `notOnThisHost`, `tooManyParts`. `status()` is a command the chip ran and reported an error for: the exception's code is the chip's, named by `PN532Error`.

# Related

* [tags](/tags.md) · [host link](/host-link.md) · [event loop](/event-loop.md) · [wiring config](/wiring-config.md)

[^base]: PN532
[^exception]: PN532Exception
