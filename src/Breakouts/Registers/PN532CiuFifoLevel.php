<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuFifoLevel extends PN532RegisterValue
{
    public function __construct(
        public bool $flush = false,
        public int $level = 0,
    ) {
        self::range($this->level, 127, 'level');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_FIFO_LEVEL;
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
        return ($this->flush << 7)
            | ($this->level << 0);
    }
}
