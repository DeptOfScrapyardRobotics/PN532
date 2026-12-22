<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532AndetControl extends PN532RegisterValue
{
    public function __construct(
        public bool $bottom = false,
        public bool $top = false,
        public int $low_threshold = 0,
        public int $high_threshold = 0,
        public bool $enable = false,
    ) {
        self::range($this->low_threshold, 3, 'low_threshold');
        self::range($this->high_threshold, 7, 'high_threshold');
    }

    public static function register(): PN532Register
    {
        return PN532Register::ANDET_CONTROL;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (($byte >> 4) & 3),
            (($byte >> 1) & 7),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->bottom << 7)
            | ($this->top << 6)
            | ($this->low_threshold << 4)
            | ($this->high_threshold << 1)
            | ($this->enable << 0);
    }
}
