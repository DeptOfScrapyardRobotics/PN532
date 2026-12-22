<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuMode extends PN532RegisterValue
{
    public function __construct(
        public bool $msb_first = false,
        public bool $detect_sync = false,
        public bool $tx_wait_rf = true,
        public bool $rx_wait_rf = true,
        public bool $pol_sigin = true,
        public bool $mode_detect_off = false,
        public int $crc_preset = 3,
    ) {
        self::range($this->crc_preset, 3, 'crc_preset');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_MODE;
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
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->msb_first << 7)
            | ($this->detect_sync << 6)
            | ($this->tx_wait_rf << 5)
            | ($this->rx_wait_rf << 4)
            | ($this->pol_sigin << 3)
            | ($this->mode_detect_off << 2)
            | ($this->crc_preset << 0);
    }
}
