<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuFelNfc1 extends PN532RegisterValue
{
    public function __construct(
        public int $sync_length = 0,
        public int $min_length = 0,
    ) {
        self::range($this->sync_length, 3, 'sync_length');
        self::range($this->min_length, 63, 'min_length');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_FEL_NFC1;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (($byte >> 0) & 63),
        );
    }

    public function toByte(): int
    {
        return ($this->sync_length << 6)
            | ($this->min_length << 0);
    }
}
