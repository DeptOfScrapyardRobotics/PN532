<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTestAdc extends PN532RegisterValue
{
    public function __construct(
        public int $i = 0,
        public int $q = 0,
    ) {
        self::range($this->i, 15, 'i');
        self::range($this->q, 15, 'q');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TEST_ADC;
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
        return ($this->i << 4)
            | ($this->q << 0);
    }
}
