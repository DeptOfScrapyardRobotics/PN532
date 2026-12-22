<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532PcrCfr extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_2 = 0,
        public int $cpu_freq = 2,
    ) {
        self::range($this->reserved_2, 63, 'reserved_2');
        self::range($this->cpu_freq, 3, 'cpu_freq');
    }

    public static function register(): PN532Register
    {
        return PN532Register::PCR_CFR;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 2) & 63),
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_2 << 2)
            | ($this->cpu_freq << 0);
    }
}
