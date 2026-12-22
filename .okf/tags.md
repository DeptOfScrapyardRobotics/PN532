---
type: Module
title: Tags
description: scan(), exchange(), MIFARE Classic and Ultralight, the other tag kinds, peers and target mode.
resource: src/PN532Mifare.php
tags: [tags, mifare, ntag, type-a, exchange]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: base
    resource: src/PN532.php
    title: PN532
  - id: mifare
    resource: src/PN532Mifare.php
    title: PN532Mifare
  - id: initiator
    resource: src/Concerns/PN532Initiator.php
    title: PN532Initiator
  - id: target
    resource: src/Concerns/PN532TargetMode.php
    title: PN532TargetMode
---

# One Type A tag

`scan()` is InListPassiveTarget for one target at 106 kbit/s Type A.[^base] An empty field is `null`; a reply that is not one tag with a UID of four, seven or ten bytes throws. `PN532Tag` has `uid`, `atqa` and `ats` in uppercase hexadecimal, `sak` as a number, `uidBytes()`, and `target`, the chip's number for it. The tag stays selected until it is released or the next scan.

| SAK | Tag |
|---|---|
| `0x00` | MIFARE Ultralight or NTAG |
| `0x08`, `0x18`, `0x09` | MIFARE Classic 1K, 4K, Mini |
| `0x20` | an ISO 14443-4 card, which also has `ats` |

`exchange()` is InDataExchange with chained answers put together, up to `max_parts`; `exchangePart()` gives one part with its NAD and more flag.[^initiator] `release()` is InRelease.

# MIFARE

`mifare()` returns `PN532Mifare` for the selected target.[^mifare] Everything is binary.

| Method | Tag command | For |
|---|---|---|
| `authenticate($block, $key, $tag, key_b: false)` | `0x60` or `0x61` | Classic: opens the block's sector. `$tag` is the `PN532Tag`, whose UID's last four bytes are sent, or those four bytes |
| `read($block)` | `0x30` | 16 bytes: one Classic block, or four Ultralight pages |
| `writeBlock($block, $data)` | `0xA0` | Classic, 16 bytes |
| `writePage($page, $data)` | `0xA2` | Ultralight and NTAG, four bytes |
| `increment()`, `decrement()`, `restore()`, `transfer()` | `0xC1`, `0xC0`, `0xC2`, `0xB0` | Classic value blocks, through the tag's buffer |

The package checks lengths and nothing about what a block is for. Classic block 0 and each sector's last block (keys and access bits), and Ultralight pages 0 to 3 and the configuration pages at the end, are the caller's to leave alone. A key the tag refuses throws `status` with the chip's AUTHENTICATION or TIMEOUT code, and the tag is then silent until it is scanned again.

# Other kinds

`listPassiveTargets(PN532TargetType, $maximum, $initiator)` polls for Type A, Type B, FeliCa at 212 or 424, or Jewel, one or two at a time (Jewel one). `autoPoll($types, $rounds, $period)` is InAutoPoll, whose reply puts each target's type and length before it. Both return `PN532Target`: `type`, `number`, `identifier` in hexadecimal, the binary `activation` bytes, and `tag` or `peer` when it is one. `select()`, `deselect()` and `communicateThru()` work with what was found.

`jump()` (InJumpForDEP, or InJumpForPSL), `atr()` and `negotiateSpeed()` are the NFC-DEP peer commands.

# The chip as a target

`initAsTarget()` waits to be activated and returns `PN532Activation`; `getData()` and `setData()` are the exchanges the firmware manages, `initiatorCommand()` and `respondToInitiator()` the ones it does not, and `targetStatus()` the state.[^target] It takes the reader off its loop first.

# What is proven

Recording buses prove the frames each of these sends and how each reply is read. On hardware, 2026-12-22, the FT232H bench has scanned an empty field. A tag read and written by hand is the [hardware smoke](/runbooks/hardware-smoke.md) runbook; the other tag kinds, peers and target mode have not met hardware.

# Related

* [commands](/commands.md) · [event loop](/event-loop.md)

[^base]: PN532
[^mifare]: PN532Mifare
[^initiator]: PN532Initiator
[^target]: PN532TargetMode
