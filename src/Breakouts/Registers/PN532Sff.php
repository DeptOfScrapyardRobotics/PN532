<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Sff extends PN532RegisterValue
{
    public function __construct(
        public bool $fifo_enabled = false,
        public bool $reserved_6 = false,
        public bool $twll = true,
        public bool $tff = false,
        public bool $tfe = true,
        public bool $rwlh = false,
        public bool $rff = false,
        public bool $rfe = true,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::SFF;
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
        return ($this->fifo_enabled << 7)
            | ($this->reserved_6 << 6)
            | ($this->twll << 5)
            | ($this->tff << 4)
            | ($this->tfe << 3)
            | ($this->rwlh << 2)
            | ($this->rff << 1)
            | ($this->rfe << 0);
    }
}
