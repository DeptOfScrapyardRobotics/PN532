<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTPrescaler extends PN532RegisterValue
{
    public function __construct(
        public int $prescaler_lo = 0,
    ) {
        self::range($this->prescaler_lo, 255, 'prescaler_lo');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_T_PRESCALER;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 0) & 255),
        );
    }

    public function toByte(): int
    {
        return ($this->prescaler_lo << 0);
    }
}
