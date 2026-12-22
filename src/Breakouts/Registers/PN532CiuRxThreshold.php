<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuRxThreshold extends PN532RegisterValue
{
    public function __construct(
        public int $min_level = 8,
        public bool $reserved_3 = false,
        public int $collision_level = 4,
    ) {
        self::range($this->min_level, 15, 'min_level');
        self::range($this->collision_level, 7, 'collision_level');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_RX_THRESHOLD;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 4) & 15),
            (bool) (($byte >> 3) & 1),
            (($byte >> 0) & 7),
        );
    }

    public function toByte(): int
    {
        return ($this->min_level << 4)
            | ($this->reserved_3 << 3)
            | ($this->collision_level << 0);
    }
}
