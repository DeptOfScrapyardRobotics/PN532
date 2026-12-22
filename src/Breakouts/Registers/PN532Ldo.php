<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Ldo extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_6 = 0,
        public bool $overcurrent = false,
        public int $threshold = 0,
        public bool $offset = true,
        public bool $high_speed = false,
        public bool $software_control = false,
    ) {
        self::range($this->reserved_6, 3, 'reserved_6');
        self::range($this->threshold, 3, 'threshold');
    }

    public static function register(): PN532Register
    {
        return PN532Register::LDO;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (bool) (($byte >> 5) & 1),
            (($byte >> 3) & 3),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_6 << 6)
            | ($this->overcurrent << 5)
            | ($this->threshold << 3)
            | ($this->offset << 2)
            | ($this->high_speed << 1)
            | ($this->software_control << 0);
    }
}
