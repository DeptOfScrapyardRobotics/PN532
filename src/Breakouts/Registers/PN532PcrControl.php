<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532PcrControl extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_2 = 48,
        public bool $clear_wakeup = false,
        public bool $soft_reset = false,
    ) {
        self::range($this->reserved_2, 63, 'reserved_2');
    }

    public static function register(): PN532Register
    {
        return PN532Register::PCR_CONTROL;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 2) & 63),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_2 << 2)
            | ($this->clear_wakeup << 1)
            | ($this->soft_reset << 0);
    }
}
