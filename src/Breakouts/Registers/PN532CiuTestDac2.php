<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTestDac2 extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_6 = 0,
        public int $value = 0,
    ) {
        self::range($this->reserved_6, 3, 'reserved_6');
        self::range($this->value, 63, 'value');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TEST_DAC2;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (($byte >> 0) & 63),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_6 << 6)
            | ($this->value << 0);
    }
}
