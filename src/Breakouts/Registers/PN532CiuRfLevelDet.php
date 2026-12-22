<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuRfLevelDet extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_5 = 0,
        public bool $power_down = false,
        public int $reserved_0 = 0,
    ) {
        self::range($this->reserved_5, 7, 'reserved_5');
        self::range($this->reserved_0, 15, 'reserved_0');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_RF_LEVEL_DET;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 5) & 7),
            (bool) (($byte >> 4) & 1),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_5 << 5)
            | ($this->power_down << 4)
            | ($this->reserved_0 << 0);
    }
}
