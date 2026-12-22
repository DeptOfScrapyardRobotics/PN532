<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532ConfigI0I1 extends PN532RegisterValue
{
    public function __construct(
        public bool $int1_pol = false,
        public bool $reserved_6 = false,
        public bool $pad_i1 = false,
        public bool $reserved_4 = false,
        public bool $pad_i0 = false,
        public bool $en_selif = false,
        public int $selif = 0,
    ) {
        self::range($this->selif, 3, 'selif');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CONFIG_I0_I1;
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
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->int1_pol << 7)
            | ($this->reserved_6 << 6)
            | ($this->pad_i1 << 5)
            | ($this->reserved_4 << 4)
            | ($this->pad_i0 << 3)
            | ($this->en_selif << 2)
            | ($this->selif << 0);
    }
}
