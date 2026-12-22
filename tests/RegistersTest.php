<?php

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers\PN532CiuRfCfg;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532PinMode;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;

it('gives every byte of every register back, and names each breakout by its register', function (PN532Register $register): void {
    $breakout = $register->breakout();
    $lost = array_filter(range(0, 255), fn (int $byte): bool => $register->decode($byte)->toByte() !== $byte);

    expect($breakout::none()::register())->toBe($register)
        ->and($lost)->toBe([]);
})->with(PN532Register::cases());

it('covers the 98 registers the host can reach', function (): void {
    expect(PN532Register::cases())->toHaveCount(98);
});

it('reads registers in the order asked for, and writes one by its fields', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d5072107');
    $bus->reply('d509');

    [$status, $port] = $reader->readRegisters(PN532Register::CIU_STATUS1, PN532Register::P7CFGA);
    $reader->writeRegisters(new PN532CiuRfCfg(rx_gain: 5, rf_level: 9));

    expect($bus->writes[3])->toContain('d4066337fff4')
        ->and($status->crc_ready)->toBeTrue()
        ->and($status->low)->toBeTrue()
        ->and($port->p72)->toBeTrue()
        ->and($bus->writes[4])->toContain('d408631659');
});

it('refuses a field too wide for its bits, and a write to a register the chip only reports through', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d50721');
    $status = $reader->readRegister(PN532Register::CIU_STATUS1);

    expect(fn () => new PN532CiuRfCfg(rx_gain: 8))->toThrow(PN532Exception::class, 'rx_gain')
        ->and(fn () => $reader->writeRegisters($status))->toThrow(PN532Exception::class, 'read-only')
        ->and($bus->writes)->toHaveCount(4);
});

it('changes one P3 pin\'s mode and leaves its neighbours as they were', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d507ff00');
    $bus->reply('d509');

    $reader->pinMode(33, PN532PinMode::INPUT);

    expect($bus->writes[3])->toContain('d406fffcfffd')
        ->and($bus->writes[4])->toContain('d408fffcf7fffd08')
        ->and(fn () => $reader->pinMode(36))->toThrow(PN532Exception::class, 'P3 pin');
});

it('sets the timer across its four registers, and reads its count high byte first', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d509');
    $bus->reply('d5070123');

    $reader->configureTimer(0xABC, 0x1234);

    expect($bus->writes[3])->toContain('d408631a8a631bbc631c12631d34')
        ->and($reader->timerCounter())->toBe(0x123);
});
