<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuDivIrq extends PN532RegisterValue
{
    public function __construct(
        public bool $set = false,
        public int $reserved_5 = 0,
        public bool $signal = false,
        public bool $mode = false,
        public bool $crc = false,
        public bool $rf_on = false,
        public bool $rf_off = false,
    ) {
        self::range($this->reserved_5, 3, 'reserved_5');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_DIV_IRQ;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 5) & 3),
            (bool) (($byte >> 4) & 1),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->set << 7)
            | ($this->reserved_5 << 5)
            | ($this->signal << 4)
            | ($this->mode << 3)
            | ($this->crc << 2)
            | ($this->rf_on << 1)
            | ($this->rf_off << 0);
    }
}
