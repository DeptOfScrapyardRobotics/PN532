<?php

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeInterruptPin;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\RecordingI2C;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\RecordingSPI;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\RecordingUART;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532HSUTransport;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532I2CTransport;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532SPITransport;

it('takes the ACK from the bus, then leaves the bus alone until IRQ falls', function (): void {
    $bus = new RecordingSPI(0);
    $bus->holding = true;
    $bus->reply('d50d3f0602');
    $bus->attach($irq = new FakeInterruptPin(5));
    $link = new PN532SPITransport($bus, $irq);

    $link->start(PN532Command::READ_GPIO);

    expect($link->busy())->toBeTrue()
        ->and($link->announcesReply())->toBeFalse()
        ->and($link->poll())->toBeNull()
        ->and($link->acknowledged())->toBeTrue()
        ->and($link->announcesReply())->toBeTrue()
        ->and($bus->frames)->toHaveCount(1)
        ->and($link->poll())->toBeNull()
        ->and($bus->frames)->toHaveCount(1);

    $bus->finish();

    expect($link->poll())->toBe("\x3F\x06\x02")
        ->and($link->busy())->toBeFalse();
});

it('lets one command own the reader until its reply, and frees it with an abort', function (): void {
    $bus = new RecordingSPI(0);
    $link = new PN532SPITransport($bus);
    $link->start(PN532Command::READ_GPIO);

    expect(fn () => $link->start(PN532Command::GET_FIRMWARE_VERSION))->toThrow(PN532Exception::class, 'READ_GPIO');

    $link->abort();

    expect($link->busy())->toBeFalse()
        ->and(end($bus->writes))->toBe('010000ff00ff00');
});

it('gives up a command that is not answered in time, and frees the reader', function (): void {
    $bus = new RecordingSPI(0);
    $link = new PN532SPITransport($bus, timeout_ms: 1);

    expect(fn () => $link->command(PN532Command::GET_FIRMWARE_VERSION))->toThrow(PN532Exception::class, 'timed out')
        ->and($link->busy())->toBeFalse();
});

it('refuses an answer that is no ACK, a rejected command, and the reply to another', function (string $ack, string $reply, string $message): void {
    $bus = new RecordingSPI(0);
    $bus->frames = [hex2bin($ack), hex2bin($reply)];
    $link = new PN532SPITransport($bus);

    expect(fn () => $link->command(PN532Command::GET_FIRMWARE_VERSION))->toThrow(PN532Exception::class, $message)
        ->and($link->busy())->toBeFalse();
})->with([
    'no ACK' => ['0000ffff0000', '', 'ACK'],
    'syntax error frame' => ['0000ff00ff00', '0000ff01ff7f8100', 'rejected'],
    'another reply' => ['0000ff00ff00', '0000ff02fed5151600', 'another command'],
]);

it('reads SPI frames that come without preamble and postamble', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d513');
    $reader->parameters(short_frames: true);
    $bus->frames[] = hex2bin('00ff00ff');
    $bus->frames[] = hex2bin('00ff03fdd54b00e0');

    expect($reader->scan())->toBeNull();
});

it('reads the I2C ready byte and the frame before one STOP', function (): void {
    $bus = new RecordingI2C(0x24);
    $bus->frames = [
        "\0",
        hex2bin('010000ff00ff00'),
        hex2bin('010000ff06fad50332010607e800'),
    ];
    $link = new PN532I2CTransport($bus);

    expect($link->command(PN532Command::GET_FIRMWARE_VERSION))->toBe(hex2bin('32010607'))
        ->and($bus->writes)->toBe(['0000ff02fed4022a00'])
        ->and($bus->reads)->toBe([7, 7, 276]);
});

it('puts HSU frames back together from pieces, and keeps a reply that came with the ACK', function (): void {
    $serial = new RecordingUART('reader', 115200);
    $serial->chunks = [hex2bin('0000ff'), hex2bin('00ff000000ff06fad503'), hex2bin('32010607e800')];
    $link = new PN532HSUTransport($serial);

    expect($link->command(PN532Command::GET_FIRMWARE_VERSION))->toBe(hex2bin('32010607'))
        ->and($serial->writes)->toBe(['0000ff02fed4022a00']);
});

it('changes the HSU rate on the old port, acknowledges it there, then opens the new one', function (): void {
    $serial = new RecordingUART('reader', 115200);
    $serial->chunks = [hex2bin('0000ff00ff000000ff02fed5111a00')];
    $link = new PN532HSUTransport($serial, fn (int $rate) => new RecordingUART('reader', $rate));

    $link->baud(57600);

    expect($serial->writes[0])->toContain('d41003')
        ->and($serial->writes[1])->toBe('0000ff00ff00')
        ->and($link->port->baud)->toBe(57600)
        ->and(fn () => $link->baud(12345))->toThrow(PN532Exception::class, 'baud rate')
        ->and(fn () => (new PN532HSUTransport($serial))->baud(9600))->toThrow(PN532Exception::class, 'reopen');
});
