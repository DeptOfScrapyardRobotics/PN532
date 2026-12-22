<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuControl extends PN532RegisterValue
{
    public function __construct(
        public bool $stop_timer = false,
        public bool $start_timer = false,
        public bool $id_to_fifo = false,
        public bool $initiator = false,
        public bool $reserved_3 = false,
        public int $rx_last_bits = 0,
    ) {
        self::range($this->rx_last_bits, 7, 'rx_last_bits');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_CONTROL;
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
            (($byte >> 0) & 7),
        );
    }

    public function toByte(): int
    {
        return ($this->stop_timer << 7)
            | ($this->start_timer << 6)
            | ($this->id_to_fifo << 5)
            | ($this->initiator << 4)
            | ($this->reserved_3 << 3)
            | ($this->rx_last_bits << 0);
    }
}
