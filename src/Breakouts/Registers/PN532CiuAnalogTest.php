<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuAnalogTest extends PN532RegisterValue
{
    public function __construct(
        public int $aux1 = 0,
        public int $aux2 = 0,
    ) {
        self::range($this->aux1, 15, 'aux1');
        self::range($this->aux2, 15, 'aux2');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_ANALOG_TEST;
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
        return ($this->aux1 << 4)
            | ($this->aux2 << 0);
    }
}
