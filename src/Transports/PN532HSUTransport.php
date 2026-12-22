<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Transports;

use Closure;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Timing;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\Contracts\UART\UARTTransport;

/**
 * The PN532 on its high-speed UART, 115200 baud after reset. Frames arrive as a stream, in pieces or run together,
 * and are put back together here. HSU has no IRQ, RSTO or INT0 at the host.
 */
final class PN532HSUTransport extends PN532Transport
{
    private string $buffer = '';

    /** @param  (Closure(int): UARTTransport)|null  $reopen  opens the port again at a new rate, for baud() */
    public function __construct(
        public private(set) UARTTransport $port,
        private readonly ?Closure $reopen = null,
        int $timeout_ms = 1000,
    ) {
        parent::__construct(timeout_ms: $timeout_ms);
    }

    /** A long preamble wakes the chip and gives its oscillator time to start. */
    public function wake(): void
    {
        $this->write("\x55\x55".str_repeat("\0", 16));
        usleep(PN532Timing::WAKE->microseconds());
    }

    /**
     * Changes the rate on both ends: the chip is told at the old rate, acknowledged at the old rate, and the port is
     * then opened again at the new one.
     *
     * @throws PN532Exception when the chip has no such rate, or the transport was given no way to reopen the port
     */
    public function baud(int $rate): void
    {
        $rates = [9600, 19200, 38400, 57600, 115200, 230400, 460800, 921600, 1288000];
        $code = array_search($rate, $rates, true);

        if ($code === false) {
            throw PN532Exception::unsupported('baud rate', $rate, implode(', ', $rates));
        }

        if (is_null($this->reopen)) {
            throw PN532Exception::notOnThisHost('cannot change its baud rate on a port it was not given a way to reopen');
        }

        $this->command(PN532Command::SET_SERIAL_BAUD_RATE, chr($code));
        $this->write(PN532Frame::ack());
        usleep(PN532Timing::BAUD_CHANGE->microseconds());
        $this->port = ($this->reopen)($rate);
    }

    protected function readFrame(bool $ack): ?string
    {
        $this->buffer .= $this->port->pollBytes();

        return PN532Frame::take($this->buffer, $ack, $needed);
    }

    protected function write(string $frame): void
    {
        $this->buffer = '';

        if ($this->port->write($frame, 1000) !== strlen($frame)) {
            throw PN532Exception::busFailed('HSU write of a frame');
        }
    }
}
