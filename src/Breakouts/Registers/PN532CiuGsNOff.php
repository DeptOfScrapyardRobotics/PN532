<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuGsNOff extends PN532RegisterValue
{
    public function __construct(
        public int $cw = 8,
        public int $mod = 8,
    ) {
        self::range($this->cw, 15, 'cw');
        self::range($this->mod, 15, 'mod');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_GS_N_OFF;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 4) & 15),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->cw << 4)
            | ($this->mod << 0);
    }
}
