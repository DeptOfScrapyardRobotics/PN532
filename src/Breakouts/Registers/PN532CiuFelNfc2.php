<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuFelNfc2 extends PN532RegisterValue
{
    public function __construct(
        public bool $wait_selected = false,
        public bool $short_slot = false,
        public int $max_length = 0,
    ) {
        self::range($this->max_length, 63, 'max_length');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_FEL_NFC2;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (bool) (($byte >> 6) & 1),
            (($byte >> 0) & 63),
        );
    }

    public function toByte(): int
    {
        return ($this->wait_selected << 7)
            | ($this->short_slot << 6)
            | ($this->max_length << 0);
    }
}
