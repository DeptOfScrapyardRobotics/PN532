<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTestPinValue extends PN532RegisterValue
{
    public function __construct(
        public bool $use_io = false,
        public int $pins = 0,
    ) {
        self::range($this->pins, 127, 'pins');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TEST_PIN_VALUE;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 0) & 127),
        );
    }

    public function toByte(): int
    {
        return ($this->use_io << 7)
            | ($this->pins << 0);
    }
}
