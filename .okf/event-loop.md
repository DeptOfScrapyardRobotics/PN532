---
type: Module
title: Event loop
description: attach(), the watch's turns, its mail, and the IRQ pin as a wake.
resource: src/PN532Watch.php
tags: [event-loop, mail, watch, irq]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: watch
    resource: src/PN532Watch.php
    title: PN532Watch
  - id: event
    resource: src/PN532Event.php
    title: PN532Event
  - id: tests
    resource: tests/LoopTest.php
    title: Loop tests
---

# attach()

`attach($loop, $name = 'pn532', $interval_s = 0.1, $tags = true, $gpio = false)` boots the reader, replaces a watch already there, and returns the `PN532Watch`.[^watch] `detach()` stops it and aborts a command that is out; a loop that stops does the same. `attached()` says whether it still watches. With `on_loop` in the config the factory attaches the reader to the app's `event-loop` as it is conjured, and throws `noEventLoop` in an app without one.

# Turns

Sending a command, taking its ACK and taking its reply are each one turn of the loop: no turn waits on the chip. With `tags` the command is the scan, with `gpio` it is ReadGPIO, and with both they alternate. `interval_s` passes between one reply and the next command, so the reader is idle while the mail is handled, and a handler may use it.

While a command is out, what looks for the reply depends on the IRQ pin:

| IRQ | Who looks |
|---|---|
| wired, and it can wake the loop (a Linux GPIO line) | the pin's edge wakes the watch; the timer is set only for the command's timeout |
| wired but sampled (an FT232H), or not wired | the timer, every 2 ms; with a wired pin the bus is still left alone while it is high |

The ACK is always looked for by the timer. A pin found low once the ACK is taken means the reply is already there, and the next turn takes it.

# Mail

`PN532Event` is a `NamedSignal` named `<name>.<notice>`, posted to the loop.[^event]

| Notice | When | Carries |
|---|---|---|
| `present` | a scan finds a tag that was not there | `tag` |
| `removed` | a scan no longer finds it | `tag`, the one that left |
| `gpio` | a P3 pin differs from the last reading; never the first | `port`, and a bit in `changed` for each pin |
| `failed` | the watch stopped | `reason` |

A tag that stays is mailed once. One tag in another's place is `removed` then `present`. Nothing is thrown on the loop: a command that fails is mailed as `failed`, the watch stops, and the bus stays open. `toData()` and `fromData()` carry an event across as data.

# What is proven

The suite runs a real `EventLoop` over a recording bus, with an IRQ pin that wakes the loop and with one that does not.[^tests] The watch has not run on hardware since this rework, and a pin that wakes the loop needs a Linux board: the FT232H bench only samples.

# Related

* [host link](/host-link.md) · [tags](/tags.md) · [wiring config](/wiring-config.md)

[^watch]: PN532Watch
[^event]: PN532Event
[^tests]: Loop tests
