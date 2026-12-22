<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTestSel1 extends PN532RegisterValue
{
    public function __construct(
        public int $load_mod = 0,
        public int $sic_clock = 0,
        public bool $sic_clock_d1 = false,
        public int $test_bus_bit = 0,
    ) {
        self::range($this->load_mod, 3, 'load_mod');
        self::range($this->sic_clock, 3, 'sic_clock');
        self::range($this->test_bus_bit, 7, 'test_bus_bit');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TEST_SEL1;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (($byte >> 4) & 3),
            (bool) (($byte >> 3) & 1),
            (($byte >> 0) & 7),
        );
    }

    public function toByte(): int
    {
        return ($this->load_mod << 6)
            | ($this->sic_clock << 4)
            | ($this->sic_clock_d1 << 3)
            | ($this->test_bus_bit << 0);
    }
}
