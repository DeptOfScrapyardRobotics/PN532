# Agent guidelines — dept-of-scrapyard-robotics/pn532

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport, loop and adapter semantics belong to `scrapyard-io/framework`'s and Venusian's bundles; point there, do not restate them here.

## Where this package sits

`ext-posi` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, the circuit catalog) → **`dept-of-scrapyard-robotics/pn532`** (NFC controller driver) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/pn532` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Sensors\PN532\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/contracts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/spi`, `gpio/i2c`, `gpio/uart`, `gpio/digital`, `venusian-voyager/io-pools` and the adapters are `suggest`.
- **Chip = `Bootable` + `Sensor`.** Boot wakes the chip, sets normal SAM mode with IRQ on, checks GetFirmwareVersion says IC `0x32`, and bounds passive activation. The constructor boots only when told to; every command boots first when the reader has not been.
- **Framing lives in `PN532Frame`, the conversation in `PN532Transport`.** One command owns the reader through its ACK to its reply; a second `start()` throws. A failure aborts, so the reader is free again. Never talk to the bus from the reader class.
- **SPI is mode 0, LSB first, ≤ 5 MHz**, and a frame is read whole under one NSS. `spi()` refuses a shared bus with other settings. I2C clocks status and frame in one read. HSU puts a stream back together.
- **IRQ, RSTO and INT0 are host inputs**, null when not wired. After the ACK a wired, enabled IRQ keeps `poll()` off the bus while it is high. On SPI, P71 and P72 are the bus and are never written.
- **The package checks lengths and ranges, not meaning.** It does not know a Classic sector trailer from a data block; an app, or the bench, decides what is safe to write.
- **`scan()` is one Type A tag**; `mifare()` is that tag's Classic and Ultralight commands; everything else the chip does is a method named after its host command, in the four traits.
- **On a loop every stage is one turn**: send, ACK, reply. `PN532Watch` is a `Wakeable` resource that posts `PN532Event`s; an IRQ pin that `WakesOnEdges` announces the reply, otherwise a timer looks every 2 ms. It throws nothing on the loop: a failure is mailed as `<name>.failed` and the watch stops, with the bus left open.
- **Registers**: one `readonly` breakout per host register in `Breakouts\Registers`; `fromByte()` then `toByte()` gives every byte back, and a test proves it for all 98.
- **Factories are the config shape.** `ConjuresPN532::spi()`, `i2c()` and `uart()` parameters are exactly a `circuits.pn532.configs.*` entry's keys. A new config key = a new factory parameter, and the reverse.
- **Config** merges under `circuits.pn532`; publish tag `pn532-config` → `config/circuits/pn532.php`. Package defaults are `driver => 'none'` and no pin enabled; bench wiring belongs to the app.
- **Exceptions** are named constructors on `PN532Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`. `status()` carries the chip's error code.
- Enums FULLY UPPERCASE cases. No class constants. `is_null($x)` over comparing with null.

## Verification

```bash
vendor/bin/pest            # RecordingSPI, RecordingI2C, RecordingUART and FakeInterruptPin; no hardware, no tag
```

Run it as `.okf/runbooks/testing.md` describes, in a fresh copy with every dependency from Packagist, on PHP 8.4, 8.5 and 8.6 before every commit; CI runs the same three on Ubuntu 24.04. Suites stay hardware-free; `.okf/runbooks/hardware-smoke.md` has the live check.

Hardware truth: a PN532 breakout on an FT232H over SPI on the Mac, chip select on D4, IRQ on D5, RSTO on D6 and INT0 on D7. A tag read or written is proven only by that reader and a tag on its antenna.
