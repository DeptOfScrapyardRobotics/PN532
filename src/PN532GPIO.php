<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532Port3;

/**
 * What ReadGPIO answers: P30 to P35, P71 and P72, and the two interface selector pins. On SPI P71 and P72 are MISO and
 * SCK. P70 is IRQ and is not in it.
 */
final readonly class PN532GPIO
{
    public function __construct(
        public PN532Port3 $p3,
        public bool $p71,
        public bool $p72,
        public bool $i0,
        public bool $i1,
    ) {}

    public static function fromResponse(string $data): self
    {
        if (strlen($data) !== 3) {
            throw PN532Exception::malformed('a GPIO reading that is not three bytes');
        }

        return new self(
            PN532Port3::fromByte(ord($data[0]) & 63),
            (bool) (ord($data[1]) & 2), (bool) (ord($data[1]) & 4),
            (bool) (ord($data[2]) & 1), (bool) (ord($data[2]) & 2),
        );
    }
}
