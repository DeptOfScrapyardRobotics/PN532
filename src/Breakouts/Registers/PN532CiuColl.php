<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuColl extends PN532RegisterValue
{
    public function __construct(
        public bool $after_collision = true,
        public bool $reserved_6 = false,
        public bool $invalid = true,
        public int $position = 0,
    ) {
        self::range($this->position, 31, 'position');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_COLL;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (bool) (($byte >> 5) & 1),
            (($byte >> 0) & 31),
        );
    }

    public function toByte(): int
    {
        return ($this->after_collision << 7)
            | ($this->reserved_6 << 6)
            | ($this->invalid << 5)
            | ($this->position << 0);
    }
}
