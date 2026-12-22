<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Twl extends PN532RegisterValue
{
    public function __construct(
        public int $transmit_water = 0,
    ) {
        self::range($this->transmit_water, 255, 'transmit_water');
    }

    public static function register(): PN532Register
    {
        return PN532Register::TWL;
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
        return ($this->transmit_water << 0);
    }
}
