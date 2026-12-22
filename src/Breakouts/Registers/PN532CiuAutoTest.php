<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuAutoTest extends PN532RegisterValue
{
    public function __construct(
        public bool $reserved_7 = false,
        public bool $amp_receive = true,
        public int $reserved_4 = 0,
        public int $self_test = 0,
    ) {
        self::range($this->reserved_4, 3, 'reserved_4');
        self::range($this->self_test, 15, 'self_test');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_AUTO_TEST;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (($byte >> 4) & 3),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_7 << 7)
            | ($this->amp_receive << 6)
            | ($this->reserved_4 << 4)
            | ($this->self_test << 0);
    }
}
