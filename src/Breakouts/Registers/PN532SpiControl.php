<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532SpiControl extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_6 = 0,
        public bool $enable = false,
        public bool $reserved_4 = false,
        public bool $cpha = false,
        public bool $cpol = false,
        public bool $ie1 = false,
        public bool $ie0 = false,
    ) {
        self::range($this->reserved_6, 3, 'reserved_6');
    }

    public static function register(): PN532Register
    {
        return PN532Register::SPI_CONTROL;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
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
        return ($this->reserved_6 << 6)
            | ($this->enable << 5)
            | ($this->reserved_4 << 4)
            | ($this->cpha << 3)
            | ($this->cpol << 2)
            | ($this->ie1 << 1)
            | ($this->ie0 << 0);
    }
}
