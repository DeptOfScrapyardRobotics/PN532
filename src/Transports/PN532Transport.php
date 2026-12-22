<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Transports;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Timing;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\Contracts\Digital\DigitalInTransport;
use Throwable;

/**
 * The host link: one command owns the reader from its frame, through the chip's ACK, to its reply.
 *
 * command() does all of that and waits. start() and poll() are its halves, neither of which waits, for a watch on an
 * event loop: each poll() takes one frame at most. The three pins are the host's inputs, each null when not wired:
 * IRQ (P70) is low while the chip has a frame ready, RSTO follows its reset, and INT0 is P32.
 */
abstract class PN532Transport
{
    private ?PN532Command $pending = null;

    private bool $continuous = false;

    /** Whether the chip drives IRQ, which SAMConfiguration turns on and off. */
    private bool $irq_enabled = true;

    private bool $acknowledged = false;

    private int|float $deadline = 0;

    /** @throws PN532Exception when the timeout is not positive */
    public function __construct(
        public readonly ?DigitalInTransport $irq = null,
        public readonly ?DigitalInTransport $rsto = null,
        public readonly ?DigitalInTransport $int0 = null,
        private readonly int $timeout_ms = 1000,
    ) {
        if ($timeout_ms < 1) {
            throw PN532Exception::outOfRange('timeout_ms', $timeout_ms, 1, PHP_INT_MAX);
        }
    }

    /** Whether a command is out and its reply has not been taken. */
    public function busy(): bool
    {
        return ! is_null($this->pending);
    }

    /** Whether the chip has acknowledged the command that is out. */
    public function acknowledged(): bool
    {
        return $this->acknowledged;
    }

    /** Whether the reply to the command that is out is announced on a wired IRQ pin. */
    public function announcesReply(): bool
    {
        return $this->busy() && $this->acknowledged && $this->irq_enabled && ! is_null($this->irq);
    }

    /** Seconds until the command that is out times out; 0 when it has, or when none is out. */
    public function remaining(): float
    {
        return $this->busy() ? max(0.0, ($this->deadline - hrtime(true)) / 1_000_000_000) : 0.0;
    }

    /**
     * Sends a command and returns at once. Its reply is taken with poll().
     *
     * @param  int|null  $timeout_ms  for this command; the transport's own when null
     *
     * @throws PN532Exception when another command is out, the frame is too long, or the bus does not take it
     */
    public function start(PN532Command $command, string $parameters = '', ?int $timeout_ms = null): void
    {
        if ($this->busy()) {
            throw PN532Exception::busy($this->pending);
        }

        $timeout_ms ??= $this->timeout_ms;

        if ($timeout_ms < 1) {
            throw PN532Exception::outOfRange('timeout_ms', $timeout_ms, 1, PHP_INT_MAX);
        }

        $bytes = PN532Frame::command($command, $parameters);

        if ($command === PN532Command::SAM_CONFIGURATION) {
            $this->irq_enabled = ($parameters[2] ?? "\x01") !== "\0";
        }

        [$this->pending, $this->acknowledged, $this->continuous] = [$command, false, false];

        try {
            $this->write($bytes);
            $this->deadline = hrtime(true) + $timeout_ms * 1_000_000;
        } catch (Throwable $failure) {
            $this->pending = null;

            throw $failure;
        }
    }

    /**
     * Sends a command and waits for its reply: the bytes after the reply code.
     *
     * @throws PN532Exception when the chip does not acknowledge, answers something else, or does not answer in time
     */
    public function command(PN532Command $command, string $parameters = '', ?int $timeout_ms = null): string
    {
        $this->start($command, $parameters, $timeout_ms);

        while (is_null($response = $this->poll())) {
            usleep(PN532Timing::POLL->microseconds());
        }

        return $response;
    }

    /**
     * Takes one frame if the chip has one ready, and never waits. Null means still waiting: no command is out, the ACK
     * was only now taken, or the reply is not ready. An empty string is a whole reply with no data.
     *
     * While a wired IRQ pin is high after the ACK the bus is not read at all. A failure aborts the command, so the
     * reader is free again.
     *
     * @throws PN532Exception when the ACK or the reply is not one, or the command has timed out
     */
    public function poll(): ?string
    {
        $command = $this->pending;

        if (is_null($command)) {
            return null;
        }

        try {
            $expired = hrtime(true) >= $this->deadline;

            if (! $expired && $this->announcesReply() && $this->irq->read()) {
                return null;
            }

            $frame = $this->readFrame(! $this->acknowledged);

            if (is_null($frame)) {
                return $expired ? throw PN532Exception::timedOut($command) : null;
            }

            if (! $this->acknowledged) {
                if ($frame !== PN532Frame::ack()) {
                    throw PN532Exception::invalidAck($command);
                }

                $this->acknowledged = true;

                return null;
            }

            $header = substr($frame, 0, substr($frame, 3, 2) === "\xFF\xFF" ? 8 : 5);
            $response = PN532Frame::response($command, substr($frame, strlen($header)));
            $this->pending = null;

            return $response;
        } catch (Throwable $failure) {
            try {
                $this->abort();
            } catch (Throwable) {
                // the first failure is the one to report
            }

            throw $failure;
        }
    }

    /**
     * Gives up the command that is out: the host's ACK frame makes the chip drop it. Does nothing when none is out.
     *
     * @throws PN532Exception when the bus does not take the frame
     */
    public function abort(): void
    {
        if (! $this->busy()) {
            return;
        }

        try {
            $this->write(PN532Frame::ack());
        } finally {
            $this->pending = null;
        }
    }

    /**
     * Starts one of the two tests that run until the host aborts them, RFRegulationTest and Diagnose's echo, and
     * returns once the chip has acknowledged it. They send no reply; stopTest() ends them.
     *
     * @throws PN532Exception when the command is neither, or is not acknowledged in time
     */
    public function continuous(PN532Command $command, string $parameters): void
    {
        $runs_on = $command === PN532Command::RF_REGULATION_TEST
            || ($command === PN532Command::DIAGNOSE && str_starts_with($parameters, "\x05"));

        if (! $runs_on) {
            throw PN532Exception::unsupported('continuous test', $command->name, 'RF_REGULATION_TEST or the DIAGNOSE echo test');
        }

        $this->start($command, $parameters);

        while (! $this->acknowledged) {
            $this->poll();
            $this->acknowledged || usleep(PN532Timing::POLL->microseconds());
        }

        $this->continuous = true;
    }

    /** Ends a test continuous() started. Does nothing when none runs. */
    public function stopTest(): void
    {
        if ($this->continuous) {
            $this->abort();
        }
    }

    /** Releases the three pins. The bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->irq?->close();
        $this->rsto?->close();
        $this->int0?->close();
    }

    /** Brings the chip out of power-down, the way this host interface does. */
    abstract public function wake(): void;

    /** One whole frame when the chip has one ready, the ACK when $ack; null when it has none. */
    abstract protected function readFrame(bool $ack): ?string;

    abstract protected function write(string $frame): void;
}
