<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuSicClkEn extends PN532RegisterValue
{
    public function __construct(
        public bool $enable = false,
        public int $reserved_4 = 0,
        public bool $error_bus_enable = false,
        public int $error_bus_bit = 0,
    ) {
        self::range($this->reserved_4, 7, 'reserved_4');
        self::range($this->error_bus_bit, 7, 'error_bus_bit');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_SIC_CLK_EN;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 4) & 7),
            (bool) (($byte >> 3) & 1),
            (($byte >> 0) & 7),
        );
    }

    public function toByte(): int
    {
        return ($this->enable << 7)
            | ($this->reserved_4 << 4)
            | ($this->error_bus_enable << 3)
            | ($this->error_bus_bit << 0);
    }
}
