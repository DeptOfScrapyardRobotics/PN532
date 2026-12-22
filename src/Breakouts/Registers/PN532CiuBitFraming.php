<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuBitFraming extends PN532RegisterValue
{
    public function __construct(
        public bool $start_send = false,
        public int $rx_align = 0,
        public bool $reserved_3 = false,
        public int $tx_last_bits = 0,
    ) {
        self::range($this->rx_align, 7, 'rx_align');
        self::range($this->tx_last_bits, 7, 'tx_last_bits');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_BIT_FRAMING;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 4) & 7),
            (bool) (($byte >> 3) & 1),
            (($byte >> 0) & 7),
        );
    }

    public function toByte(): int
    {
        return ($this->start_send << 7)
            | ($this->rx_align << 4)
            | ($this->reserved_3 << 3)
            | ($this->tx_last_bits << 0);
    }
}
