<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTCounterLo extends PN532RegisterValue
{
    public function __construct(
        public int $counter = 0,
    ) {
        self::range($this->counter, 255, 'counter');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_T_COUNTER_LO;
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
        return ($this->counter << 0);
    }
}
