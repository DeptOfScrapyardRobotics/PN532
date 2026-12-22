<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532SpiStatus extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_4 = 0,
        public bool $tx_fifo_empty = false,
        public bool $overrun = false,
        public bool $reserved_1 = false,
        public bool $ready = false,
    ) {
        self::range($this->reserved_4, 15, 'reserved_4');
    }

    public static function register(): PN532Register
    {
        return PN532Register::SPI_STATUS;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 4) & 15),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_4 << 4)
            | ($this->tx_fifo_empty << 3)
            | ($this->overrun << 2)
            | ($this->reserved_1 << 1)
            | ($this->ready << 0);
    }
}
