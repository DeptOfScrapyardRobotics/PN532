<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532ObserveTestbus extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_1 = 0,
        public bool $observe_ciu = false,
    ) {
        self::range($this->reserved_1, 127, 'reserved_1');
    }

    public static function register(): PN532Register
    {
        return PN532Register::OBSERVE_TESTBUS;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 1) & 127),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_1 << 1)
            | ($this->observe_ciu << 0);
    }
}
