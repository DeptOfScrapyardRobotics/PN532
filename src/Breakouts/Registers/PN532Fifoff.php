<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Fifoff extends PN532RegisterValue
{
    public function __construct(
        public int $receive_full = 0,
    ) {
        self::range($this->receive_full, 255, 'receive_full');
    }

    public static function register(): PN532Register
    {
        return PN532Register::FIFOFF;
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
        return ($this->receive_full << 0);
    }
}
