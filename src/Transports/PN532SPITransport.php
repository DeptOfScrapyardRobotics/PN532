<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Transports;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Timing;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\Contracts\Digital\DigitalInTransport;
use GeneralPurposeIO\Contracts\SPI\SPITransport;

/**
 * The PN532 on SPI: mode 0, LSB first. Every transfer starts with what it is: 1 to write a frame, 2 to read the
 * status byte, 3 to read a frame. A frame is read whole under one assertion of NSS, since letting it go drops the
 * rest.
 */
final class PN532SPITransport extends PN532Transport
{
    public function __construct(
        public readonly SPITransport $bus,
        ?DigitalInTransport $irq = null,
        ?DigitalInTransport $rsto = null,
        ?DigitalInTransport $int0 = null,
        int $timeout_ms = 1000,
    ) {
        parent::__construct($irq, $rsto, $int0, $timeout_ms);
    }

    /** NSS held low wakes the chip. An FT232H asserts it on the first transfer, so a status read opens the hold. */
    public function wake(): void
    {
        $this->bus->select(function (): void {
            $this->ready();
            usleep(PN532Timing::WAKE->microseconds());
        });
    }

    protected function readFrame(bool $ack): ?string
    {
        if (! $this->ready()) {
            return null;
        }

        return $this->bus->select(function () use ($ack): string {
            $bytes = $this->receive(4, true);

            while (is_null($frame = PN532Frame::take($bytes, $ack, $needed))) {
                $bytes .= $this->receive($needed);
            }

            return $frame;
        });
    }

    protected function write(string $frame): void
    {
        if ($this->bus->write("\x01".$frame) !== strlen($frame) + 1) {
            throw PN532Exception::busFailed('SPI write of a frame');
        }
    }

    /** The status byte: bit 0 says a frame is ready. */
    private function ready(): bool
    {
        $status = $this->bus->writeRead("\x02", 1);

        if ($status === false || count($status) !== 1) {
            throw PN532Exception::busFailed('SPI read of the status byte');
        }

        return (bool) (array_values($status)[0] & 1);
    }

    private function receive(int $length, bool $first = false): string
    {
        $bytes = $first ? $this->bus->writeRead("\x03", $length) : $this->bus->read($length);

        if ($bytes === false || count($bytes) !== $length) {
            throw PN532Exception::busFailed("SPI read of {$length} frame bytes");
        }

        return pack('C*', ...array_values($bytes));
    }
}
