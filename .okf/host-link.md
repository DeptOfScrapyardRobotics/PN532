---
type: Module
title: Host link
description: Frames, one command at a time, ACK and reply, the IRQ pin, and the SPI, I2C and HSU transports.
resource: src/Transports/
tags: [transport, frames, spi, i2c, hsu, irq]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: transport
    resource: src/Transports/PN532Transport.php
    title: PN532Transport
  - id: frame
    resource: src/Transports/PN532Frame.php
    title: PN532Frame
  - id: spi
    resource: src/Transports/PN532SPITransport.php
    title: PN532SPITransport
  - id: manual
    resource: https://www.nxp.com/docs/en/user-guide/141520.pdf
    title: PN532 User Manual UM0701-02
---

# Frames

A frame is `00 00 FF LEN LCS`, then TFI (`D4` from the host, `D5` from the chip), the data, `DCS` and `00`.[^frame] LEN counts TFI; LCS and DCS make their sums zero. Past 255 bytes `FF FF` stands where LEN and LCS were, followed by a two-byte length and its checksum; 265 is the most. The ACK is `00 00 FF 00 FF 00`. `00 00 FF 01 FF 7F 81 00` says the chip did not understand the command. After `parameters(short_frames: true)` the chip leaves the preamble and postamble off, and `PN532Frame::take()` reads those too.

# One command at a time

`command()` sends a frame, takes the ACK, then takes the reply and returns the bytes after its code.[^transport] `start()` and `poll()` are the same in pieces that never wait: `poll()` takes one frame at most and returns null while there is nothing, and after the ACK. A second `start()` while one is out throws `busy`. `abort()` sends the host's ACK, which makes the chip drop the command. Any failure in `poll()` aborts, so the reader is free again.

Each command has `timeout_ms`, the transport's or its own. A reply checks its checksum, its postamble and that its code is the command's plus one.

`continuous()` starts RFRegulationTest or the Diagnose echo test, which answer nothing after the ACK and run until `stopTest()`.

# IRQ

P70 is low while the chip has a frame ready. The ACK is always asked for on the bus. After it, with IRQ wired and enabled, `poll()` does not touch the bus while the pin is high, until the command's time is up. SAMConfiguration turns the chip's IRQ on and off, and the transport follows what was sent. RSTO and INT0 are only read: `$reader->transport()->rsto->read()`.

# The three

| | SPI | I2C | HSU |
|---|---|---|---|
| Class | `PN532SPITransport`[^spi] | `PN532I2CTransport` | `PN532HSUTransport` |
| Bus | mode 0, LSB first, 5 MHz at most | `0x24`, clock stretching | 115200 8N1 after reset |
| Write | `01` then the frame | the frame | the frame |
| Ready | `02` then one status byte, bit 0 | the first byte of every read | bytes arriving |
| Read | `03` then the frame, under one NSS | status and frame in one read: 7 bytes for an ACK, 276 for a reply | pieces put back together |
| Wake | NSS held low 5 ms | the address | `55 55` and sixteen zeros, then 5 ms |
| Pins | IRQ, RSTO, INT0 | IRQ, RSTO, INT0 | none |

On SPI letting NSS go drops the rest of a frame, so a frame is read whole inside one `select()`: four bytes, then as many more as its length says. An FT232H asserts NSS on the first transfer, not on entering `select()`, so wake opens its hold with a status read. On I2C a STOP after a ready status drops the frame, hence the one long read. `baud()` on HSU tells the chip the new rate at the old one, acknowledges at the old one, then opens the port again.

# What is proven

SPI on an FT232H, 2026-12-22: wake, boot, firmware 1.6, the Diagnose echo, the pins' levels (IRQ, RSTO and INT0 all high at rest), a scan of an empty field, and the field off on close. I2C and HSU are proven against recording buses only.

# Related

* [event loop](/event-loop.md) · [wiring config](/wiring-config.md)

[^transport]: PN532Transport
[^frame]: PN532Frame
[^spi]: PN532SPITransport
