<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Pcon extends PN532RegisterValue
{
    public function __construct(
        public bool $smod = false,
        public int $reserved_2 = 0,
        public bool $cpu_pd = false,
        public bool $reserved_0 = false,
    ) {
        self::range($this->reserved_2, 31, 'reserved_2');
    }

    public static function register(): PN532Register
    {
        return PN532Register::PCON;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 2) & 31),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->smod << 7)
            | ($this->reserved_2 << 2)
            | ($this->cpu_pd << 1)
            | ($this->reserved_0 << 0);
    }
}
