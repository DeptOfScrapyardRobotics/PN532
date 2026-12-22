<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532PcrCer extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_4 = 0,
        public bool $hsu_enable = true,
        public int $reserved_0 = 6,
    ) {
        self::range($this->reserved_4, 15, 'reserved_4');
        self::range($this->reserved_0, 7, 'reserved_0');
    }

    public static function register(): PN532Register
    {
        return PN532Register::PCR_CER;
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
        return ($this->reserved_4 << 4)
            | ($this->hsu_enable << 3)
            | ($this->reserved_0 << 0);
    }
}
