<?php

/*
| conjure('pn532') builds the reader from default_config, or the config named.
| Each config holds the parameters of PN532::spi(), i2c() or uart(); one named
| otherwise says which with a 'protocol' key. IRQ, RSTO and INT0 are host inputs,
| each read only when enabled. timeout_ms is how long a command may take, and
| retries how often a scan tries again before it calls the field empty, 0 to 254.
| 'on_loop' puts the reader on the app's event loop as 'name': with 'tags' it
| scans every interval_s and mails each tag as it arrives and leaves, and with
| 'gpio' it mails each change of the chip's P3 pins.
*/

$line = fn (): array => ['enabled' => false, 'driver' => 'none', 'device' => '', 'pin' => 0];
$reader = ['timeout_ms' => 1000, 'retries' => 1];
$watch = ['on_loop' => false, 'name' => 'pn532', 'interval_s' => 0.1, 'tags' => true, 'gpio' => false];

return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'none',
            'device' => '',
            'chip_select' => 0,
            'speed' => 1_000_000,
            'irq' => $line(),
            'rsto' => $line(),
            'int0' => $line(),
            ...$reader,
            ...$watch,
        ],
        'i2c' => [
            'driver' => 'none',
            'device' => '',
            'slave' => 0x24,
            'irq' => $line(),
            'rsto' => $line(),
            'int0' => $line(),
            ...$reader,
            ...$watch,
        ],
        'uart' => [
            'driver' => 'none',
            'device' => '',
            'baud' => 115200,
            ...$reader,
            ...$watch,
        ],
    ],
];
