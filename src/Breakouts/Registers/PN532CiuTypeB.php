<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTypeB extends PN532RegisterValue
{
    public function __construct(
        public bool $require_sof = false,
        public bool $require_eof = false,
        public bool $reserved_5 = false,
        public bool $width = false,
        public bool $no_tx_sof = false,
        public bool $no_tx_eof = false,
        public int $tx_egt = 0,
    ) {
        self::range($this->tx_egt, 3, 'tx_egt');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TYPE_B;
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
        return ($this->require_sof << 7)
            | ($this->require_eof << 6)
            | ($this->reserved_5 << 5)
            | ($this->width << 4)
            | ($this->no_tx_sof << 3)
            | ($this->no_tx_eof << 2)
            | ($this->tx_egt << 0);
    }
}
