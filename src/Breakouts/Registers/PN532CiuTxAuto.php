<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTxAuto extends PN532RegisterValue
{
    public function __construct(
        public bool $auto_rf_off = false,
        public bool $force_100_ask = false,
        public bool $auto_wakeup = false,
        public bool $reserved_4 = false,
        public bool $ca_on = false,
        public bool $initial_rf_on = false,
        public bool $tx2_auto = false,
        public bool $tx1_auto = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TX_AUTO;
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
        return ($this->auto_rf_off << 7)
            | ($this->force_100_ask << 6)
            | ($this->auto_wakeup << 5)
            | ($this->reserved_4 << 4)
            | ($this->ca_on << 3)
            | ($this->initial_rf_on << 2)
            | ($this->tx2_auto << 1)
            | ($this->tx1_auto << 0);
    }
}
