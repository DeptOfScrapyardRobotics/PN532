---
type: Reference
title: Commands
description: Every host command and the method that sends it; the chip's own settings, tests and power-down.
resource: src/Concerns/
tags: [commands, diagnose, sam, rf-configuration, power-down]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: enum
    resource: src/Enums/PN532Command.php
    title: PN532Command
  - id: controller
    resource: src/Concerns/PN532Controller.php
    title: PN532Controller
  - id: manual
    resource: https://www.nxp.com/docs/en/user-guide/141520.pdf
    title: PN532 User Manual UM0701-02
---

# The 32

Codes are hexadecimal; the reply's code is one more.[^enum]

| Code | `PN532Command` | Methods |
|---|---|---|
| 00 | `DIAGNOSE` | `communicationTest`, `romTest`, `ramTest`, `pollingTest`, `startEchoTest`, `targetPresent`, `antennaTest` |
| 02 | `GET_FIRMWARE_VERSION` | `firmware` (kept from boot), `wake` |
| 04 | `GET_GENERAL_STATUS` | `status` |
| 06 | `READ_REGISTER` | `readRegister`, `readRegisters`, `pinMode`, `timerCounter` |
| 08 | `WRITE_REGISTER` | `writeRegister`, `writeRegisters`, `pinMode`, `configureTimer` |
| 0C | `READ_GPIO` | `gpio` |
| 0E | `WRITE_GPIO` | `writeGPIO` |
| 10 | `SET_SERIAL_BAUD_RATE` | `baud` (HSU only) |
| 12 | `SET_PARAMETERS` | `parameters` |
| 14 | `SAM_CONFIGURATION` | boot, `sam` |
| 16 | `POWER_DOWN` | `powerDown` |
| 32 | `RF_CONFIGURATION` | boot, `field`, `timings`, `communicationRetries`, `retries`, `analog` |
| 58 | `RF_REGULATION_TEST` | `startRegulationTest` |
| 56 | `IN_JUMP_FOR_DEP` | `jump` |
| 46 | `IN_JUMP_FOR_PSL` | `jump` with `psl: true` |
| 4A | `IN_LIST_PASSIVE_TARGET` | `scan`, `listPassiveTargets` |
| 50 | `IN_ATR` | `atr` |
| 4E | `IN_PSL` | `negotiateSpeed` |
| 40 | `IN_DATA_EXCHANGE` | `exchange`, `exchangePart`, everything on `mifare()` |
| 42 | `IN_COMMUNICATE_THRU` | `communicateThru` |
| 44 | `IN_DESELECT` | `deselect` |
| 52 | `IN_RELEASE` | `release` |
| 54 | `IN_SELECT` | `select` |
| 60 | `IN_AUTO_POLL` | `autoPoll` |
| 8C | `TG_INIT_AS_TARGET` | `initAsTarget` |
| 92 | `TG_SET_GENERAL_BYTES` | `setGeneralBytes` |
| 86 | `TG_GET_DATA` | `getData` |
| 8E | `TG_SET_DATA` | `setData` |
| 94 | `TG_SET_META_DATA` | `setData` with `more: true` |
| 88 | `TG_GET_INITIATOR_COMMAND` | `initiatorCommand` |
| 90 | `TG_RESPONSE_TO_INITIATOR` | `respondToInitiator` |
| 8A | `TG_GET_TARGET_STATUS` | `targetStatus` |

A reply that starts with a status byte is checked: anything but zero throws `status`, its code the chip's error, named by `PN532Error`.

# The chip's own

* **GPIO.** `gpio()` gives `PN532GPIO`: P30 to P35 as `PN532Port3`, P71, P72 and the two interface selectors. `writeGPIO($port, $p7)` writes P3, and P71 and P72 only off SPI, where they are MISO and SCK. P70 is IRQ and is never written.
* **SAM and parameters.** `sam(PN532SAM, $timeout_ms, $irq)` and `parameters()`; both default to what the chip has after reset.
* **RF.** `field()` turns the field on or off. `timings()`, `communicationRetries()`, `retries()` and `analog()` are RFConfiguration's other items.[^controller]
* **Power.** `powerDown($generate_irq, PN532Wake ...)` needs at least one wake source: name the host's own interface if the host is to wake it. `wake()` wakes it the transport's way and checks it answers. Both leave the watch off.
* **Tests.** The link, ROM and RAM tests return booleans, `pollingTest()` its count of failed polls, `antennaTest()` the chip's result byte. `startEchoTest()` and `startRegulationTest()` transmit until `stopTest()`: bench use only, with `stopTest()` in a `finally`.

# What is proven

Each method's frame and each reply's reading, against recording buses. On the FT232H, 2026-12-22: GetFirmwareVersion, SAMConfiguration and RFConfiguration at boot, the Diagnose echo, and the field off.

# Related

* [tags](/tags.md) · [registers](/registers.md) · [host link](/host-link.md)

[^enum]: PN532Command
[^controller]: PN532Controller
