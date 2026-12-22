<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Ien1 extends PN532RegisterValue
{
    public function __construct(
        public bool $gpio = false,
        public bool $reserved_6 = false,
        public bool $host = false,
        public bool $i2c = false,
        public bool $ciu0 = false,
        public bool $ciu1 = false,
        public bool $reserved_1 = false,
        public bool $overcurrent = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::IEN1;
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
        return ($this->gpio << 7)
            | ($this->reserved_6 << 6)
            | ($this->host << 5)
            | ($this->i2c << 4)
            | ($this->ciu0 << 3)
            | ($this->ciu1 << 2)
            | ($this->reserved_1 << 1)
            | ($this->overcurrent << 0);
    }
}
