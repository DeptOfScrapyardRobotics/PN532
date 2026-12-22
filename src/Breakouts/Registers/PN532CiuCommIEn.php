<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuCommIEn extends PN532RegisterValue
{
    public function __construct(
        public bool $reserved_7 = false,
        public bool $tx = false,
        public bool $rx = false,
        public bool $idle = false,
        public bool $high = false,
        public bool $low = false,
        public bool $error = false,
        public bool $timer = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CIU_COMM_I_EN;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (bool) (($byte >> 5) & 1),
            (bool) (($byte >> 4) & 1),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_7 << 7)
            | ($this->tx << 6)
            | ($this->rx << 5)
            | ($this->idle << 4)
            | ($this->high << 3)
            | ($this->low << 2)
            | ($this->error << 1)
            | ($this->timer << 0);
    }
}
