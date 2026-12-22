<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532P7cfgb extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_3 = 0,
        public bool $p72 = false,
        public bool $p71 = false,
        public bool $p70 = false,
    ) {
        self::range($this->reserved_3, 31, 'reserved_3');
    }

    public static function register(): PN532Register
    {
        return PN532Register::P7CFGB;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 3) & 31),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_3 << 3)
            | ($this->p72 << 2)
            | ($this->p71 << 1)
            | ($this->p70 << 0);
    }
}
