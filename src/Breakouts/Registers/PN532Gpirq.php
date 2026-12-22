<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Gpirq extends PN532RegisterValue
{
    public function __construct(
        public bool $level_p71 = false,
        public bool $level_p50 = false,
        public bool $level_p35 = false,
        public bool $level_p34 = false,
        public bool $enable_p71 = false,
        public bool $enable_p50 = false,
        public bool $enable_p35 = false,
        public bool $enable_p34 = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::GPIRQ;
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
        return ($this->level_p71 << 7)
            | ($this->level_p50 << 6)
            | ($this->level_p35 << 5)
            | ($this->level_p34 << 4)
            | ($this->enable_p71 << 3)
            | ($this->enable_p50 << 2)
            | ($this->enable_p35 << 1)
            | ($this->enable_p34 << 0);
    }
}
