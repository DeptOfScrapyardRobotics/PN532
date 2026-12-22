<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTxControl extends PN532RegisterValue
{
    public function __construct(
        public bool $invert_tx2_on = true,
        public bool $invert_tx1_on = false,
        public bool $invert_tx2_off = false,
        public bool $invert_tx1_off = false,
        public bool $tx2_cw = false,
        public bool $check_rf = false,
        public bool $tx2_enable = false,
        public bool $tx1_enable = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TX_CONTROL;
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
        return ($this->invert_tx2_on << 7)
            | ($this->invert_tx1_on << 6)
            | ($this->invert_tx2_off << 5)
            | ($this->invert_tx1_off << 4)
            | ($this->tx2_cw << 3)
            | ($this->check_rf << 2)
            | ($this->tx2_enable << 1)
            | ($this->tx1_enable << 0);
    }
}
