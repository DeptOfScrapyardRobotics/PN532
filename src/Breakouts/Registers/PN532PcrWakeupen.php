<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532PcrWakeupen extends PN532RegisterValue
{
    public function __construct(
        public bool $i2c = false,
        public bool $gpio = false,
        public bool $spi = false,
        public bool $hsu = false,
        public bool $ciu = false,
        public bool $reserved_2 = false,
        public bool $int1 = false,
        public bool $int0 = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::PCR_WAKEUPEN;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (bool) (($byte >> 5) & 1),
            (bool) (($byte >> 4) & 1),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->i2c << 7)
            | ($this->gpio << 6)
            | ($this->spi << 5)
            | ($this->hsu << 4)
            | ($this->ciu << 3)
            | ($this->reserved_2 << 2)
            | ($this->int1 << 1)
            | ($this->int0 << 0);
    }
}
