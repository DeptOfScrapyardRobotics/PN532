<?php

use DeptOfScrapyardRobotics\Sensors\PN532\PN532Event;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support\FakeInterruptPin;
use Voyager\IOPools\EventLoop;

/**
 * Whether the watch's own timer is due before a second from now: it looks again every two milliseconds while it has
 * to find the reply itself, and only at the command's timeout, a second off, while a pin will tell it. A timer set
 * here half a second off is the soonest thing due only in the second case. No clock is read.
 */
function watchPolls(EventLoop $loop): bool
{
    $mark = $loop->at(0.5, fn () => null);
    $polls = $loop->registry->soonestDue() !== $mark->dueAt();
    $mark->cancel();

    return $polls;
}

it('mails a tag once as it arrives and once as it leaves, however long it stays', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01010004080411223344');
    $bus->reply('d54b01010004080411223344');
    $bus->reply('d54b00');
    $mail = [];
    $loop = testLoop($mail, 2);

    $reader->attach($loop, 'desk', 0.001);
    $loop->run();

    expect(array_map(fn (PN532Event $event): string => $event->name(), $mail))->toBe(['desk.present', 'desk.removed'])
        ->and($mail[1]->tag->uid)->toBe('11223344')
        ->and(PN532Event::fromData($mail[0]->toData()))->toEqual($mail[0])
        ->and($reader->attached())->toBeFalse();
});

it('mails one tag taking another\'s place as a removal, then an arrival', function (): void {
    [$reader, $bus] = reader();
    $bus->reply('d54b01010004080411223344');
    $bus->reply('d54b01010004080455667788');
    $mail = [];
    $loop = testLoop($mail, 3);

    $reader->attach($loop, interval_s: 0.001);
    $loop->run();

    expect($mail[1]->name())->toBe('pn532.removed')
        ->and($mail[1]->tag->uid)->toBe('11223344')
        ->and($mail[2]->name())->toBe('pn532.present')
        ->and($mail[2]->tag->uid)->toBe('55667788');
});

it('reads P3 between scans, and mails a pin that changed but not its first reading', function (): void {
    [$reader, $bus] = reader();

    foreach (['d54b00', 'd50d3f0202', 'd54b00', 'd50d3b0602'] as $reply) {
        $bus->reply($reply);
    }

    $mail = [];
    $loop = testLoop($mail);

    $reader->attach($loop, interval_s: 0.001, gpio: true);
    $loop->run();

    expect($mail[0]->name())->toBe('pn532.gpio')
        ->and($mail[0]->changed)->toBe(4)
        ->and($mail[0]->port->p32)->toBeFalse()
        ->and(PN532Event::fromData($mail[0]->toData()))->toEqual($mail[0]);
});

it('mails a failure and stops watching, without throwing on the loop', function (): void {
    [$reader, $bus] = reader();
    $bus->frames[] = hex2bin('0000ffff0000');
    $mail = [];
    $loop = testLoop($mail);

    $reader->attach($loop);
    $loop->run();

    expect($mail[0]->name())->toBe('pn532.failed')
        ->and($mail[0]->reason)->toContain('ACK')
        ->and($reader->attached())->toBeFalse()
        ->and($reader->transport()->busy())->toBeFalse();
});

it('gives up the scan that is out on detach', function (): void {
    [$reader, $bus] = reader();
    $mail = [];
    $loop = testLoop($mail);
    $reader->attach($loop);
    $loop->at(0, function () use ($reader, $loop): void {
        $reader->detach();
        $loop->stop();
    });

    $loop->run();

    expect($mail)->toBeEmpty()
        ->and($reader->attached())->toBeFalse()
        ->and($reader->transport()->busy())->toBeFalse()
        ->and(end($bus->writes))->toBe('010000ff00ff00');
});

it('is woken by an IRQ pin that can wake the loop, and looks for the reply itself with one that cannot', function (bool $wakes): void {
    [$reader, $bus] = reader($irq = new FakeInterruptPin(5, $wakes));
    $bus->holding = true;
    $bus->reply('d54b01010004080411223344');
    $mail = [];
    $loop = testLoop($mail);

    $reader->attach($loop);
    $loop->until(fn (): bool => $reader->transport()->announcesReply());
    $polls = watchPolls($loop);
    $bus->finish();
    $loop->run();

    expect($polls)->toBe(! $wakes)
        ->and($mail[0]->name())->toBe('pn532.present')
        ->and($irq->level)->toBeTrue();
})->with(['a Linux line' => true, 'a sampled pin' => false]);

it('refuses a watch of nothing, and one with no time between scans', function (): void {
    [$reader] = reader();
    $mail = [];
    $loop = testLoop($mail);

    expect(fn () => $reader->attach($loop, tags: false))->toThrow(PN532Exception::class, 'nothing to do')
        ->and(fn () => $reader->attach($loop, interval_s: 0.0))->toThrow(PN532Exception::class, 'interval_s')
        ->and($reader->attached())->toBeFalse();
});
