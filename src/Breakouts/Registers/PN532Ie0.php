<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Ie0 extends PN532RegisterValue
{
    public function __construct(
        public bool $global_enable = false,
        public bool $nfc_wi = false,
        public bool $timer2 = false,
        public bool $debug_uart = false,
        public bool $timer1 = false,
        public bool $int1 = false,
        public bool $timer0 = false,
        public bool $int0 = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::IE0;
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
        return ($this->global_enable << 7)
            | ($this->nfc_wi << 6)
            | ($this->timer2 << 5)
            | ($this->debug_uart << 4)
            | ($this->timer1 << 3)
            | ($this->int1 << 2)
            | ($this->timer0 << 1)
            | ($this->int0 << 0);
    }
}
