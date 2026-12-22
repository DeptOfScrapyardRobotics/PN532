# pn532

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/pn532.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/pn532)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/pn532.svg)](LICENSE)

Read and write NFC tags from PHP with NXP's PN532 controller, over SPI, I2C or its UART, using the ScrapyardIO GPIO framework.

Describe the wiring in a config file, ask the circuit catalog for the reader, and call `scan()` for the tag on its antenna. Read and write a MIFARE Classic, Ultralight or NTAG tag through `mifare()`. Or put the reader on your event loop and have each tag mailed to you as it arrives and leaves.

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/integrated-circuits`, one of `gpio/spi`, `gpio/i2c` or `gpio/uart`, and `gpio/digital` for the IRQ, RSTO and INT0 pins)
- An adapter for your hardware:
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
- The breakout's interface selectors set to the bus you wire, before it is powered

## Installation

```bash
composer require dept-of-scrapyard-robotics/pn532
php computer vendor:publish --tag=pn532-config
```

The service provider is discovered automatically. It merges a wiring config under `circuits.pn532` and registers the reader with the circuit catalog. Publishing writes `config/circuits/pn532.php`, with `driver => 'none'` until you fill in your bench.

## Quick start

A PN532 on an FT232H over SPI: SCK on D0, MOSI on D1, MISO on D2, chip select on D4, IRQ on D5, RSTO on D6 and INT0 on D7. The adapter numbers its pins from D4, so those four are 0 to 3. The published file lists every setting; these are the ones you have to fill in, and the three pins are optional:

```php
// config/circuits/pn532.php
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'ftdi',
            'device' => 'ft232h',
            'chip_select' => 0,
            'irq' => ['enabled' => true, 'driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 1],
            'rsto' => ['enabled' => true, 'driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 2],
            'int0' => ['enabled' => true, 'driver' => 'ftdi', 'device' => 'ft232h', 'pin' => 3],
        ],
    ],
];
```

```php
$reader = app('circuit')->conjure('pn532');   // connected, woken, identified

$tag = $reader->scan();   // null when no tag is on the antenna
$tag->uid;                // '04A1B2C3D4E5F6'
$tag->sak;                // 0x00: an Ultralight or NTAG; 0x08: a MIFARE Classic 1K
```

`scan()` finds one ISO 14443 Type A tag, which covers MIFARE and NTAG tags, and selects it for what follows.

## Reading and writing a tag

`mifare()` holds the commands for the tag `scan()` selected. Data and keys are binary strings.

An Ultralight or NTAG tag has four-byte pages and needs no key. Pages 0 to 3 hold its UID, lock bits and capability container; yours start at 4:

```php
$tag = $reader->scan();

$reader->mifare()->read(4);               // 16 bytes: pages 4 to 7
$reader->mifare()->writePage(4, 'PHP!');  // one page is four bytes
```

A MIFARE Classic tag has 16-byte blocks in sectors, each sector behind a key. Open the sector first, then read or write its blocks:

```php
$tag = $reader->scan();
$key = "\xFF\xFF\xFF\xFF\xFF\xFF";   // what tags leave the factory with

$reader->mifare()->authenticate(4, $key, $tag);
$reader->mifare()->read(4);                              // block 4, 16 bytes
$reader->mifare()->writeBlock(4, str_pad('hello', 16, "\0"));
```

`authenticate()` takes key A, or key B with `key_b: true`. Block 0 holds the UID, and the last block of each sector holds its keys and access bits: a wrong write there locks the sector for good. `increment()`, `decrement()`, `restore()` and `transfer()` work on Classic value blocks.

For any other tag, `exchange()` sends bytes to the selected tag and returns its answer, and `release()` lets it go:

```php
$answer = $reader->exchange("\x00\xA4\x04\x00");   // an APDU to an ISO 14443-4 card
$reader->release();
```

A tag that is gone, or refuses, throws a `PN532Exception` whose code is the chip's error code.

## On an event loop

```php
$reader->attach($loop, 'door');
```

The reader scans every tenth of a second and mails a `PN532Event` named `door.present` when a tag arrives and `door.removed` when it leaves, each with its `$tag`. A tag that stays is mailed once. Nothing is thrown on the loop: a failure is mailed as `door.failed` with its `$reason`, and the watch stops.

```php
$reader->attach($loop, 'door', interval_s: 0.25, gpio: true);
```

With `gpio: true` the reader also reads the chip's own P30 to P35 pins and mails `door.gpio` when one changes; `tags: false` leaves only that. `detach()` takes the reader off the loop.

A wired IRQ pin on a Linux GPIO line wakes the loop when the chip has its answer. A pin that cannot, such as one on an FT232H, or no pin at all, is looked at by a timer every two milliseconds while a scan is out.

Setting `'on_loop' => true` in the config attaches the reader to the app's event loop as it is conjured, with the `name`, `interval_s`, `tags` and `gpio` beside it.

## Settings

Each is a key of the config, and a parameter of `PN532::spi()`, `i2c()` or `uart()`:

| Key | Default | |
|---|---|---|
| `driver`, `device` | `'none'`, `''` | the bus driver and the bus or port |
| `chip_select`, `speed` | `0`, `1000000` | SPI: 5 MHz at most |
| `slave` | `0x24` | I2C: the chip's only address |
| `baud` | `115200` | UART: the rate the chip is at |
| `irq`, `rsto`, `int0` | not enabled | the three host inputs, each a digital driver, device and pin |
| `timeout_ms` | `1000` | how long a command may take |
| `retries` | `1` | how often a scan tries again before it calls the field empty, 0 to 254 |
| `on_loop`, `name`, `interval_s`, `tags`, `gpio` | `false`, `'pn532'`, `0.1`, `true`, `false` | the event loop, as above |

A config named anything else says which factory builds it with a `protocol` key: `'door' => ['protocol' => 'spi', ...]`, conjured with `conjure('pn532', 'door')`.

SPI is mode 0, least significant bit first. The factory opens the bus that way, and refuses a bus the app already opened with other settings.

## Pins

| Pin | Direction | Use |
|---|---|---|
| IRQ (P70) | input | low while the chip has a frame ready; with it wired the bus is left alone until then |
| RSTO | input | follows the chip's reset; `$reader->transport()->rsto->read()` |
| INT0 (P32) | input | one of the chip's own pins, readable from the host |

All three are optional. Without IRQ the reader asks the bus whether a frame is ready. On UART there are none. `close()` takes the reader off its loop, turns the RF field off and releases the pins; the bus stays open for its other devices.

## The rest of the chip

Every host command of the chip is a method on the reader:

- **Other tags and peers:** `listPassiveTargets()` and `autoPoll()` find Type B, FeliCa and Jewel tags and NFC-DEP peers; `select()`, `deselect()`, `communicateThru()`, `jump()`, `atr()` and `negotiateSpeed()` work with them.
- **The chip as a card:** `initAsTarget()`, `getData()`, `setData()`, `initiatorCommand()`, `respondToInitiator()`, `targetStatus()`.
- **The chip itself:** `firmware()`, `status()`, `field()`, `gpio()`, `writeGPIO()`, `sam()`, `parameters()`, `powerDown()`, `wake()`, the RF timings and retries, and its self-tests.
- **Its registers:** `readRegisters()` and `writeRegisters()` with a typed breakout for each of the 98 registers, `pinMode()` and the CIU timer.

`$reader->transport()->start()` and `poll()` send any command without waiting, for a loop of your own.

## Errors

Everything throws `PN532Exception`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`:

- a bus that does not take a frame, or a command the chip does not answer in time: check its power, wiring and interface selectors
- another chip on the bus: GetFirmwareVersion does not answer as a PN532
- a frame with a wrong checksum, or an answer to another command
- a command the chip ran and reported an error for, such as a tag that is gone or a key it refuses: the exception's code is the chip's error code, named by `PN532Error`
- a second command while one is still out
- a setting, length or number the chip does not have

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against recording buses that answer with the frames a PN532 sends, so it needs no hardware and no tag.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
