<?php

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532Port3;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeInterruptPin;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\RecordingSPI;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532SPITransport;

it('boots into normal mode with IRQ on, identifies the chip and bounds passive activation', function (): void {
    [$reader, $bus] = reader();

    expect($reader->hasBooted())->toBeTrue()
        ->and($reader->firmware()->version)->toBe(1)
        ->and($reader->firmware()->revision)->toBe(6)
        ->and($bus->writes)->toBe([
            '010000ff05fbd4140114010200',
            '010000ff02fed4022a00',
            '010000ff06fad43205ff0101f400',
        ]);
});

it('boots on first use when it was not booted', function (): void {
    $bus = new RecordingSPI(0);
    $bus->bootReplies();
    $bus->reply('d54b00');
    $reader = new PN532(new PN532SPITransport($bus));

    expect($reader->hasBooted())->toBeFalse()
        ->and($bus->writes)->toBe([])
        ->and($reader->scan())->toBeNull()
        ->and($reader->hasBooted())->toBeTrue();
});

it('refuses another chip before it configures the RF field', function (): void {
    $bus = new RecordingSPI(0);
    $bus->reply('d515');
    $bus->reply('d50333010607');
    $reader = new PN532(new PN532SPITransport($bus));

    expect(fn () => $reader->boot())->toThrow(PN532Exception::class, 'identify')
        ->and($reader->hasBooted())->toBeFalse()
        ->and($bus->writes)->toHaveCount(2);
});

it('refuses a retry count that never ends', function (): void {
    expect(fn () => new PN532(new PN532SPITransport(new RecordingSPI(0)), retries: 255))->toThrow(PN532Exception::class, 'retries');
});

it('tells an empty field from a Type A tag, and keeps what the tag answered', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b00');
    $bus->reply('d54b01010044200704010203040506037577');

    expect($reader->scan())->toBeNull();

    $tag = $reader->scan();

    expect($tag->uid)->toBe('04010203040506')
        ->and($tag->uidBytes())->toBe(hex2bin('04010203040506'))
        ->and($tag->atqa)->toBe('0044')
        ->and($tag->sak)->toBe(32)
        ->and($tag->ats)->toBe('037577')
        ->and($bus->writes[3])->toBe('010000ff04fcd44a0100e100');
});

it('refuses a tag whose UID is cut short', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01010044000704010203');

    expect(fn () => $reader->scan())->toThrow(PN532Exception::class, 'UID length');
});

it('exchanges bytes with the selected tag and releases it', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01010004080411223344');
    $bus->reply('d54100010203049000');
    $bus->reply('d55300');

    expect($reader->scan()->uid)->toBe('11223344')
        ->and($reader->exchange(hex2bin('00b0000004')))->toBe(hex2bin('010203049000'));

    $reader->release();

    expect($bus->writes[4])->toContain('d4400100b0000004')
        ->and($bus->writes[5])->toContain('d45201');
});

it('reads an answer in an extended frame whole', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54100'.str_repeat('ab', 256).'9000');

    expect($reader->exchange(hex2bin('00b0000000')))->toBe(str_repeat("\xAB", 256)."\x90\0");
});

it('puts a chained answer together', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d541c005010203');
    $bus->reply('d541000405');

    expect($reader->exchange("\x12", 2))->toBe(hex2bin('0102030405'))
        ->and($bus->writes[4])->toContain('d44002')
        ->and(fn () => $reader->exchange("\x12", max_parts: 0))->toThrow(PN532Exception::class, 'chained parts');
});

it('throws the chip\'s error for a tag that is gone, and never gives it as data', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54129');

    expect(fn () => $reader->exchange("\x30\x04"))->toThrow(PN532Exception::class, 'status 29');
});

it('refuses a damaged frame, and scans again after it', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b00');
    $bus->frames[1][-2] = "\0";
    $bus->reply('d54b00');

    expect(fn () => $reader->scan())->toThrow(PN532Exception::class, 'checksum')
        ->and($reader->scan())->toBeNull();
});

it('reads a MIFARE block, and writes a Classic block and an Ultralight page', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54100'.str_repeat('aa', 16));
    $bus->reply('d54100');
    $bus->reply('d54100');
    $tag = $reader->mifare();

    $data = $tag->read(4);
    $tag->writeBlock(5, $data);
    $tag->writePage(6, 'TEST');

    expect($data)->toBe(str_repeat("\xAA", 16))
        ->and($bus->writes[3])->toContain('d440013004')
        ->and($bus->writes[4])->toContain('d44001a005'.str_repeat('aa', 16))
        ->and($bus->writes[5])->toContain('d44001a20654455354')
        ->and(fn () => $tag->writeBlock(4, 'short'))->toThrow(PN532Exception::class, 'Classic block')
        ->and(fn () => $tag->writePage(4, 'too long'))->toThrow(PN532Exception::class, 'Ultralight page');
});

it('opens a Classic sector with a key and the tag it scanned, by the last four bytes of its UID', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01010044080704010203040506');
    $bus->reply('d54100');
    $bus->reply('d54100');
    $bus->reply('d54114');
    $tag = $reader->scan();
    $key = str_repeat("\xFF", 6);

    $reader->mifare()->authenticate(4, $key, $tag);
    $reader->mifare()->authenticate(8, $key, hex2bin('a1b2c3d4'), key_b: true);

    expect($bus->writes[4])->toContain('d440016004ffffffffffff03040506')
        ->and($bus->writes[5])->toContain('d440016108ffffffffffffa1b2c3d4')
        ->and(fn () => $reader->mifare()->authenticate(4, $key, $tag))->toThrow(PN532Exception::class, 'AUTHENTICATION')
        ->and(fn () => $reader->mifare()->authenticate(4, 'short', $tag))->toThrow(PN532Exception::class, 'MIFARE key');
});

it('changes a Classic value block in the tag\'s buffer, then transfers it', function (): void {
    [$reader, $bus] = reader();

    foreach (range(1, 4) as $operation) {
        $bus->reply('d54100');
    }

    $card = $reader->mifare();
    $card->increment(4, 258);
    $card->decrement(4, 1);
    $card->restore(4);
    $card->transfer(5);

    expect($bus->writes[3])->toContain('d44001c10402010000')
        ->and($bus->writes[4])->toContain('d44001c00401000000')
        ->and($bus->writes[5])->toContain('d44001c204')
        ->and($bus->writes[6])->toContain('d44001b005');
});

it('reads the chip\'s pins, writes P3, and leaves SPI\'s own two alone', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d50d250602');
    $bus->reply('d50f');

    $pins = $reader->gpio();
    $reader->writeGPIO(PN532Port3::fromByte(0x25));
    $written = $bus->writes;

    expect($pins->p3->p32)->toBeTrue()
        ->and($pins->p3->p33)->toBeFalse()
        ->and($pins->p3->toByte())->toBe(0x25)
        ->and($pins->i1)->toBeTrue()
        ->and($pins->i0)->toBeFalse()
        ->and($bus->writes[4])->toContain('d40ea500')
        ->and(fn () => $reader->writeGPIO(PN532Port3::none(), 6))->toThrow(PN532Exception::class, 'non-SPI')
        ->and($bus->writes)->toBe($written);
});

it('turns the field off and releases its pins on close', function (): void {
    [$reader, $bus] = reader($irq = new FakeInterruptPin(5));
    $bus->reply('d533');

    $reader->close();

    expect(end($bus->writes))->toContain('d4320100')
        ->and($irq->closed())->toBeTrue();
});
