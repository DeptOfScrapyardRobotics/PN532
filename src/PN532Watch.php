<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Notice;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Timing;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532Transport;
use GeneralPurposeIO\Contracts\Digital\WakesOnEdges;
use Throwable;
use Voyager\Contracts\IOPools\Loop as LoopInterface;
use Voyager\Contracts\IOPools\LoopResources\Timer;
use Voyager\Contracts\IOPools\LoopResources\Wakeable;
use WeakReference;

/**
 * A reader on a loop. Every interval it scans for a tag, reads the P3 pins, or both in turn, and posts what changed
 * as mail. Sending a command, taking its ACK and taking its reply are each one turn of the loop, so no turn waits on
 * the chip, and the reader is idle while the mail is handled.
 *
 * A wired IRQ pin that can wake the loop announces the reply, and the timer then only keeps the command's timeout. A
 * pin that cannot, such as one on an FT232H, or no pin, has the timer look every two milliseconds. A failure is
 * mailed as <name>.failed and stops the watch; the bus stays open.
 */
final class PN532Watch implements Wakeable
{
    private bool $active = false;

    private ?Timer $timer = null;

    private ?PN532Command $pending = null;

    private ?PN532Tag $present = null;

    /** P3 as last read; null before the first reading, which changes nothing. */
    private ?int $previous = null;

    /** Whether the next command reads the pins, when both tags and pins are watched. */
    private bool $read_gpio;

    /** @throws PN532Exception when the interval is not a positive time, or nothing is to be watched */
    public function __construct(
        private readonly PN532Transport $transport,
        private readonly LoopInterface $loop,
        public readonly string $name,
        private readonly float $interval_s = 0.1,
        private readonly bool $tags = true,
        private readonly bool $gpio = false,
    ) {
        if (! is_finite($interval_s) || $interval_s <= 0) {
            throw PN532Exception::unsupported('watch interval_s', is_nan($interval_s) ? 'NAN' : $interval_s, 'a time above 0');
        }

        if (! $tags && ! $gpio) {
            throw PN532Exception::nothingToWatch();
        }

        $this->read_gpio = ! $tags;
    }

    /** Puts the watch on the loop. Its first command goes out on the loop's next turn. */
    public function start(): static
    {
        $this->active = true;
        $this->loop->resource($this->name, $this);
        $weak = WeakReference::create($this);
        $this->loop->onStop(static fn () => $weak->get()?->stop());
        $this->timer = $this->loop->at(0, $this->tick(...));

        return $this;
    }

    /** Whether the watch is on its loop. */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Takes the watch off the loop and gives up the command that is out.
     *
     * @throws PN532Exception when the bus does not take the abort
     */
    public function stop(): void
    {
        $this->timer?->cancel();
        $this->timer = null;

        if (! $this->active) {
            return;
        }

        $this->active = false;
        $this->loop->forget($this->name);

        if (! is_null($this->pending)) {
            $this->pending = null;
            $this->transport->abort();
        }
    }

    public function wakes(): array
    {
        $irq = $this->transport->irq;

        return $this->active && $irq instanceof WakesOnEdges ? $irq->wakes() : [];
    }

    public function woke(array $fired): void
    {
        // read, or the wake fires again at once
        $this->transport->irq->pollEdges(true, true);

        if (! is_null($this->pending)) {
            $this->turn();
        }
    }

    private function tick(): void
    {
        $this->timer = null;
        $this->turn();
    }

    /** One stage of one command, then the timer for the next. */
    private function turn(): void
    {
        try {
            is_null($this->pending) ? $this->send() : $this->collect();
            $this->timer?->cancel();
            $this->timer = $this->loop->at($this->delay(), $this->tick(...));
        } catch (Throwable $failure) {
            $this->halt();
            $this->loop->post(new PN532Event($this->name, PN532Notice::FAILED, hrtime(true), reason: $failure->getMessage()));
        }
    }

    private function send(): void
    {
        $command = $this->read_gpio ? PN532Command::READ_GPIO : PN532Command::IN_LIST_PASSIVE_TARGET;
        $this->transport->start($command, $this->read_gpio ? '' : "\x01\0");
        $this->pending = $command;
    }

    private function collect(): void
    {
        if (is_null($response = $this->transport->poll())) {
            return;
        }

        $this->pending = null;

        if ($this->read_gpio) {
            $this->sample(PN532GPIO::fromResponse($response));
        } else {
            $this->detect(PN532Tag::fromResponse($response));
        }

        $this->read_gpio = $this->gpio && (! $this->tags || ! $this->read_gpio);
    }

    /** How long until the timer looks again. */
    private function delay(): float
    {
        if (is_null($this->pending)) {
            return $this->interval_s;
        }

        $irq = $this->transport->irq;
        $announced = $this->transport->announcesReply() && $irq instanceof WakesOnEdges && $irq->wakes() !== [];

        return match (true) {
            ! $announced => PN532Timing::WATCH_POLL->microseconds() / 1_000_000,
            // already low: the reply is there, and no edge is coming to say so
            ! $irq->read() => 0.0,
            default => $this->transport->remaining(),
        };
    }

    /** Stops after a failure, whatever the bus says to the abort. */
    private function halt(): void
    {
        try {
            $this->stop();
        } catch (Throwable) {
            // the failure being mailed is the one to report
        }
    }

    private function detect(?PN532Tag $tag): void
    {
        if ($this->present?->uid === $tag?->uid) {
            return;
        }

        if (! is_null($this->present)) {
            $this->loop->post(new PN532Event($this->name, PN532Notice::REMOVED, hrtime(true), $this->present));
        }

        $this->present = $tag;

        if (! is_null($tag)) {
            $this->loop->post(new PN532Event($this->name, PN532Notice::PRESENT, hrtime(true), $tag));
        }
    }

    private function sample(PN532GPIO $pins): void
    {
        $value = $pins->p3->toByte();
        $changed = ($this->previous ?? $value) ^ $value;
        $this->previous = $value;

        if ($changed !== 0) {
            $this->loop->post(new PN532Event($this->name, PN532Notice::GPIO, hrtime(true), port: $pins->p3, changed: $changed));
        }
    }
}
