<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Transports;

use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\Contracts\Digital\DigitalInTransport;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;

/**
 * The PN532 on I2C, at 0x24. A read gives a status byte, then the frame when bit 0 says one is ready. A STOP after a
 * ready status drops the frame, so the status and the longest reply are clocked in one read.
 */
final class PN532I2CTransport extends PN532Transport
{
    public function __construct(
        public readonly I2CTransport $bus,
        ?DigitalInTransport $irq = null,
        ?DigitalInTransport $rsto = null,
        ?DigitalInTransport $int0 = null,
        int $timeout_ms = 1000,
    ) {
        parent::__construct($irq, $rsto, $int0, $timeout_ms);
    }

    /** Its own address wakes the chip, which then stretches the clock: the adapter has to allow that. */
    public function wake(): void {}

    protected function readFrame(bool $ack): ?string
    {
        $bytes = $this->bus->read($ack ? 7 : 276);

        if (! $bytes) {
            throw PN532Exception::busFailed('I2C read of the status byte and frame');
        }

        if (! (array_shift($bytes) & 1)) {
            return null;
        }

        $buffer = pack('C*', ...array_values($bytes));

        return PN532Frame::take($buffer, $ack, $needed) ?? throw PN532Exception::badFrame('fewer bytes than its length says');
    }

    protected function write(string $frame): void
    {
        if ($this->bus->write($frame) !== strlen($frame)) {
            throw PN532Exception::busFailed('I2C write of a frame');
        }
    }
}
