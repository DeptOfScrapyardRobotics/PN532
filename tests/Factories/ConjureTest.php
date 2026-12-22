<?php

use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\Providers\PN532ServiceProvider;
use GeneralPurposeIO\Contracts\Digital\LineBias;
use GeneralPurposeIO\Contracts\SPI\SPIEndianness;
use GeneralPurposeIO\Contracts\SPI\SPIMode;

/** The provider's config with the app's spi entry over it, and the provider booted onto the bench's catalog. */
function conjureBench(array $spi = []): array
{
    $bench = fakeBench(['circuits' => ['pn532' => ['configs' => ['spi' => ['driver' => 'fake', 'device' => 'spi0', 'boot_now' => false, ...$spi]]]]]);
    $provider = new PN532ServiceProvider($bench['app']);
    $provider->register();
    $provider->boot();

    return $bench;
}

it('conjures a reader from config, opening the bus in mode 0, LSB first, and no pin', function (): void {
    $bench = conjureBench();

    $reader = $bench['app']->make('circuit')->conjure('pn532');
    $link = $reader->transport();

    expect($reader)->toBeInstanceOf(PN532::class)
        ->and($reader->hasBooted())->toBeFalse()
        ->and($bench['spi']->opened)->toBe(['spi0'])
        ->and($bench['spi']->settingsOf('spi0')->mode)->toBe(SPIMode::MODE_0)
        ->and($bench['spi']->settingsOf('spi0')->endianness)->toBe(SPIEndianness::LSB)
        ->and($link->bus->clock())->toBe(1_000_000)
        ->and($link->bus->chipSelect())->toBe(0)
        ->and([$link->irq, $link->rsto, $link->int0])->toBe([null, null, null])
        ->and($bench['digital']->opened)->toBe([]);
});

it('boots the reader it conjures unless the config says not to', function (): void {
    $bench = conjureBench(['boot_now' => true, 'retries' => 3]);
    $bench['spi']->connectTo('spi0')->endianness(SPIEndianness::LSB)->register();
    $bus = $bench['spi']->device('spi0', 0);
    $bus->bootReplies();

    $reader = $bench['app']->make('circuit')->conjure('pn532');

    expect($reader->hasBooted())->toBeTrue()
        ->and($bench['spi']->opened)->toBe(['spi0'])
        ->and($bus->writes[2])->toContain('d43205ff0103');
});

it('takes IRQ, RSTO and INT0 as inputs with no bias when they are enabled, from one device', function (): void {
    $line = fn (int $pin): array => ['enabled' => true, 'driver' => 'fake', 'device' => 'gpiochip0', 'pin' => $pin];
    $bench = conjureBench(['irq' => $line(5), 'rsto' => $line(6), 'int0' => $line(7), 'speed' => 2_000_000, 'chip_select' => 1]);

    $link = $bench['app']->make('circuit')->conjure('pn532')->transport();

    expect($bench['digital']->opened)->toBe(['gpiochip0'])
        ->and([$link->irq->offset(), $link->rsto->offset(), $link->int0->offset()])->toBe([5, 6, 7])
        ->and($bench['digital']->biases)->toBe(['gpiochip0:5' => LineBias::AS_IS, 'gpiochip0:6' => LineBias::AS_IS, 'gpiochip0:7' => LineBias::AS_IS])
        ->and($link->bus->clock())->toBe(2_000_000)
        ->and($link->bus->chipSelect())->toBe(1);
});

it('takes a config under another name by its protocol key', function (): void {
    $bench = conjureBench();
    config(['circuits.pn532.configs.door' => ['protocol' => 'spi', 'driver' => 'fake', 'device' => 'spi1', 'boot_now' => false]]);

    $bench['app']->make('circuit')->conjure('pn532', 'door');

    expect($bench['spi']->opened)->toBe(['spi1']);
});

it('refuses a bus the app opened MSB first, and a clock past 5 MHz, before it touches the chip', function (): void {
    $bench = conjureBench();
    $bench['spi']->connectTo('spi0')->register();

    expect(fn () => PN532::spi('fake', 'spi0'))->toThrow(PN532Exception::class, 'LSB first')
        ->and(fn () => PN532::spi('fake', 'spi1', speed: 6_000_000))->toThrow(PN532Exception::class, '5 MHz')
        ->and($bench['spi']->selects)->toBeEmpty();
});

it('puts the reader on the app\'s event loop when the config says on_loop', function (): void {
    $bench = conjureBench(['boot_now' => true, 'on_loop' => true, 'name' => 'door', 'tags' => false, 'gpio' => true, 'interval_s' => 0.001]);
    $mail = [];
    $bench['app']->registerInstance('event-loop', $loop = testLoop($mail));
    $bench['spi']->connectTo('spi0')->endianness(SPIEndianness::LSB)->register();
    $bus = $bench['spi']->device('spi0', 0);
    $bus->bootReplies();
    $bus->reply('d50d3f0202');
    $bus->reply('d50d3e0202');

    $reader = $bench['app']->make('circuit')->conjure('pn532');
    $loop->run();

    expect($mail[0]->name())->toBe('door.gpio')
        ->and($mail[0]->changed)->toBe(1)
        ->and($reader->attached())->toBeFalse();
});

it('refuses on_loop in an app with no event loop', function (): void {
    $bench = conjureBench(['on_loop' => true]);

    expect(fn () => $bench['app']->make('circuit')->conjure('pn532'))->toThrow(PN532Exception::class, 'no event loop');
});
