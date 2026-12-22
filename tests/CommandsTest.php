<?php

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Analog;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532SAM;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532TargetType;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Wake;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;

it('tests the host link, its memory and its antenna, and reports the targets it holds', function (): void {
    [$reader, $bus] = reader();

    foreach (['d5010000ff', 'd50100', 'd50100', 'd50100', 'd50101', 'd50100', 'd5050001010101021000'] as $reply) {
        $bus->reply($reply);
    }

    expect($reader->communicationTest("\0\xFF"))->toBeTrue()
        ->and($reader->romTest())->toBeTrue()
        ->and($reader->ramTest())->toBeTrue()
        ->and($reader->antennaTest(2, 3))->toBe(0)
        ->and($reader->pollingTest())->toBe(1)
        ->and($reader->targetPresent())->toBeTrue()
        ->and($reader->status()->targets[0])->toBe(['target' => 1, 'rx' => 1, 'tx' => 2, 'type' => 16]);
});

it('sets the SAM, the protocol flags, and the RF timings, retries and analog values', function (): void {
    [$reader, $bus] = reader();

    foreach (['d515', 'd513', 'd533', 'd533', 'd533', 'd533', 'd533'] as $reply) {
        $bus->reply($reply);
    }

    $reader->sam(PN532SAM::VIRTUAL_CARD, 500, false);
    $reader->parameters(picc: true);
    $reader->timings();
    $reader->communicationRetries(3);
    $reader->retries(2, 1, 0);
    $reader->analog(PN532Analog::TYPE_B, 1, 2, 3);
    $reader->field(true, true);

    expect(array_map(fn (string $frame): string => substr($frame, 12, -4), array_slice($bus->writes, 3)))->toBe([
        'd414020a00', 'd41234', 'd43202000b0a', 'd4320403', 'd43205020100', 'd4320c010203', 'd4320103',
    ]);
});

it('refuses settings the chip does not have before it sends anything', function (Closure $call): void {
    [$reader, $bus] = reader();

    expect(fn () => $call($reader))->toThrow(PN532Exception::class)
        ->and($bus->writes)->toHaveCount(3);
})->with([
    'a SAM timeout between steps' => [fn (PN532 $reader) => $reader->sam(PN532SAM::VIRTUAL_CARD, 75)],
    'a polling test at 106' => [fn (PN532 $reader) => $reader->pollingTest(106)],
    'too few analog values' => [fn (PN532 $reader) => $reader->analog(PN532Analog::TYPE_A, 1, 2)],
    'a timeout code past 16' => [fn (PN532 $reader) => $reader->timings(17)],
    'power-down with nothing to wake it' => [fn (PN532 $reader) => $reader->powerDown(false)],
    'a serial rate on SPI' => [fn (PN532 $reader) => $reader->baud(9600)],
    'three Type A targets' => [fn (PN532 $reader) => $reader->listPassiveTargets(PN532TargetType::TYPE_A, 3)],
    'a passive poll for a DEP target' => [fn (PN532 $reader) => $reader->listPassiveTargets(PN532TargetType::DEP_106)],
    'an NFCID3 of nine bytes' => [fn (PN532 $reader) => $reader->atr(nfcid3: '123456789')],
    'a rate of 848 with a peer' => [fn (PN532 $reader) => $reader->negotiateSpeed(848, 106)],
    'target mode as both DEP and PICC only' => [fn (PN532 $reader) => $reader->initAsTarget(str_repeat('A', 6), str_repeat('B', 18), str_repeat('C', 10), dep_only: true, picc_only: true)],
]);

it('powers down for the wake sources named, and wakes with a firmware request', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d51700');
    $bus->reply('d50332010607');

    $reader->powerDown(true, PN532Wake::RF, PN532Wake::SPI);
    $reader->wake();

    expect($bus->writes[3])->toContain('d4162801')
        ->and($bus->writes[4])->toContain('d402');
});

it('starts a continuous test on its ACK, and ends it with the host\'s abort', function (): void {
    [$reader, $bus] = reader();
    $bus->frames[] = hex2bin('0000ff00ff00');
    $reader->startRegulationTest(212, true);
    $reader->stopTest();
    $bus->frames[] = hex2bin('0000ff00ff00');
    $reader->startEchoTest(0, 0x92, 0x92);
    $reader->stopTest();

    expect($bus->writes[3])->toContain('d45812')
        ->and($bus->writes[4])->toBe('010000ff00ff00')
        ->and($bus->writes[5])->toContain('d40005009292')
        ->and($bus->writes[6])->toBe('010000ff00ff00')
        ->and($reader->transport()->busy())->toBeFalse();
});

it('finds two Type A cards, keeps both numbers, and chooses between them', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b020100040804112233440200442007010203040506070275');
    $bus->reply('d54500');
    $bus->reply('d55500');
    $bus->reply('d54300aa');

    $targets = $reader->listPassiveTargets(PN532TargetType::TYPE_A, 2);
    $reader->deselect(1);
    $reader->select(2);

    expect($targets[0]->identifier)->toBe('11223344')
        ->and($targets[1]->tag->target)->toBe(2)
        ->and($targets[1]->tag->ats)->toBe('0275')
        ->and($reader->communicateThru("\x26"))->toBe("\xAA")
        ->and($bus->writes[5])->toContain('d45402');
});

it('polls for Type B, FeliCa and Jewel, each with its own initiator data', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01015012345678010203040506070100');
    $bus->reply('d54b0101120101fe0203040506070102030405060708');
    $bus->reply('d54b0101000c01020304');

    expect($reader->listPassiveTargets(PN532TargetType::TYPE_B)[0]->identifier)->toBe('12345678')
        ->and($reader->listPassiveTargets(PN532TargetType::PASSIVE_212)[0]->identifier)->toBe('01FE020304050607')
        ->and($reader->listPassiveTargets(PN532TargetType::JEWEL)[0]->identifier)->toBe('01020304')
        ->and($bus->writes[3])->toContain('d44a010300')
        ->and($bus->writes[4])->toContain('d44a010100ffff0000');
});

it('reads each target of an automatic poll by its own type and length', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d561021009010004080411223344040702000c01020304');

    $found = $reader->autoPoll([PN532TargetType::TYPE_A, PN532TargetType::JEWEL], 3, 2);

    expect($bus->writes[3])->toContain('d46003020004')
        ->and($found[0]->type)->toBe(PN532TargetType::MIFARE)
        ->and($found[0]->tag->uid)->toBe('11223344')
        ->and($found[1]->identifier)->toBe('01020304');
});

it('activates a DEP peer, and changes the rates with it', function (): void {
    [$reader, $bus] = reader();
    $atr = '0102030405060708090a01020304051122';
    $bus->reply('d5570001'.$atr);
    $bus->reply('d5470001'.$atr);
    $bus->reply('d55100'.$atr);
    $bus->reply('d54f00');

    expect($reader->jump(true, 106)->did)->toBe(1)
        ->and($reader->jump(false, 212, psl: true)->timeout)->toBe(4)
        ->and($reader->atr(general: 'A')->general)->toBe("\x11\x22");

    $reader->negotiateSpeed(212, 424);

    expect($bus->writes[4])->toContain('d44600010100ffff0000')
        ->and($bus->writes[5])->toContain('d450010241')
        ->and($bus->writes[6])->toContain('d44e010102');
});

it('waits to be activated as a target, then takes the initiator\'s data and answers it', function (): void {
    [$reader, $bus] = reader();

    foreach (['d58d16d400', 'd59300', 'd5874001', 'd59500', 'd58f00', 'd58900abcd', 'd59100', 'd58b0112'] as $reply) {
        $bus->reply($reply);
    }

    $activation = $reader->initAsTarget(str_repeat('A', 6), str_repeat('B', 18), str_repeat('C', 10), dep_only: true);
    $reader->setGeneralBytes('hello');

    expect($activation->dep)->toBeTrue()
        ->and($activation->kbps)->toBe(212)
        ->and($reader->getData()->more)->toBeTrue();

    $reader->setData('part', true);
    $reader->setData('end');

    expect($reader->initiatorCommand())->toBe("\xAB\xCD");

    $reader->respondToInitiator('reply');

    expect($reader->targetStatus())->toBe(['state' => 1, 'initiator_kbps' => 212, 'target_kbps' => 424]);
});
