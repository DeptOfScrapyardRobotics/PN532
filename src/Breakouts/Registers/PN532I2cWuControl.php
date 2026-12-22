<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532I2cWuControl extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_3 = 0,
        public bool $write = false,
        public bool $read = false,
        public bool $enable = false,
    ) {
        self::range($this->reserved_3, 31, 'reserved_3');
    }

    public static function register(): PN532Register
    {
        return PN532Register::I2C_WU_CONTROL;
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
            | ($this->write << 2)
            | ($this->read << 1)
            | ($this->enable << 0);
    }
}
