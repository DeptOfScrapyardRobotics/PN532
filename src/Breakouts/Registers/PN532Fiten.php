<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532Fiten extends PN532RegisterValue
{
    public function __construct(
        public bool $tx_flush = false,
        public bool $rx_flush = false,
        public bool $collision = false,
        public bool $tx_low = false,
        public bool $tx_full = false,
        public bool $rx_high = false,
        public bool $overrun = false,
        public bool $rx_full = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::FITEN;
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
        return ($this->tx_flush << 7)
            | ($this->rx_flush << 6)
            | ($this->collision << 5)
            | ($this->tx_low << 4)
            | ($this->tx_full << 3)
            | ($this->rx_high << 2)
            | ($this->overrun << 1)
            | ($this->rx_full << 0);
    }
}
