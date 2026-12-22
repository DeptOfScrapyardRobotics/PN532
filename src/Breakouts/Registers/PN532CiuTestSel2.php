<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTestSel2 extends PN532RegisterValue
{
    public function __construct(
        public bool $flip = false,
        public bool $prbs9 = false,
        public bool $prbs15 = false,
        public int $test_bus = 0,
    ) {
        self::range($this->test_bus, 31, 'test_bus');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TEST_SEL2;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (bool) (($byte >> 5) & 1),
            (($byte >> 0) & 31),
        );
    }

    public function toByte(): int
    {
        return ($this->flip << 7)
            | ($this->prbs9 << 6)
            | ($this->prbs15 << 5)
            | ($this->test_bus << 0);
    }
}
