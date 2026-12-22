<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532HsuPre extends PN532RegisterValue
{
    public function __construct(
        public int $prescaler = 24,
    ) {
        self::range($this->prescaler, 255, 'prescaler');
    }

    public static function register(): PN532Register
    {
        return PN532Register::HSU_PRE;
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
        return ($this->prescaler << 0);
    }
}
