<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532P3cfgb extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_6 = 0,
        public bool $p35 = false,
        public bool $p34 = false,
        public bool $p33 = false,
        public bool $p32 = false,
        public bool $p31 = false,
        public bool $p30 = false,
    ) {
        self::range($this->reserved_6, 3, 'reserved_6');
    }

    public static function register(): PN532Register
    {
        return PN532Register::P3CFGB;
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
            | ($this->p35 << 5)
            | ($this->p34 << 4)
            | ($this->p33 << 3)
            | ($this->p32 << 2)
            | ($this->p31 << 1)
            | ($this->p30 << 0);
    }
}
