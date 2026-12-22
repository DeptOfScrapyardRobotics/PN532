<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTMode extends PN532RegisterValue
{
    public function __construct(
        public bool $auto = false,
        public int $gated = 0,
        public bool $auto_restart = false,
        public int $prescaler_hi = 0,
    ) {
        self::range($this->gated, 3, 'gated');
        self::range($this->prescaler_hi, 15, 'prescaler_hi');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_T_MODE;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 5) & 3),
            (bool) (($byte >> 4) & 1),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->auto << 7)
            | ($this->gated << 5)
            | ($this->auto_restart << 4)
            | ($this->prescaler_hi << 0);
    }
}
