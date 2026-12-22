<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532PcrIlr extends PN532RegisterValue
{
    public function __construct(
        public bool $reserved_7 = false,
        public bool $por_latched = true,
        public bool $reserved_5 = false,
        public bool $enable_pdselif = false,
        public bool $reserved_3 = false,
        public bool $gpirq = false,
        public bool $int1 = false,
        public bool $int0 = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::PCR_ILR;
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
        return ($this->reserved_7 << 7)
            | ($this->por_latched << 6)
            | ($this->reserved_5 << 5)
            | ($this->enable_pdselif << 4)
            | ($this->reserved_3 << 3)
            | ($this->gpirq << 2)
            | ($this->int1 << 1)
            | ($this->int0 << 0);
    }
}
