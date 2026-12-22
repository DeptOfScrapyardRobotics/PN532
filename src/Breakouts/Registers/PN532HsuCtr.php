<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532HsuCtr extends PN532RegisterValue
{
    public function __construct(
        public bool $wakeup = false,
        public bool $start_frame = false,
        public int $tx_stop = 0,
        public bool $rx_stop = false,
        public bool $tx_enable = false,
        public bool $rx_enable = false,
        public bool $soft_reset_n = true,
    ) {
        self::range($this->tx_stop, 3, 'tx_stop');
    }

    public static function register(): PN532Register
    {
        return PN532Register::HSU_CTR;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (($byte >> 4) & 3),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->wakeup << 7)
            | ($this->start_frame << 6)
            | ($this->tx_stop << 4)
            | ($this->rx_stop << 3)
            | ($this->tx_enable << 2)
            | ($this->rx_enable << 1)
            | ($this->soft_reset_n << 0);
    }
}
