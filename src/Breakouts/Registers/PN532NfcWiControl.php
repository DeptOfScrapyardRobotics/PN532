<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532NfcWiControl extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_4 = 0,
        public bool $status = false,
        public bool $reserved_2 = false,
        public bool $request = false,
        public bool $clock = false,
    ) {
        self::range($this->reserved_4, 15, 'reserved_4');
    }

    public static function register(): PN532Register
    {
        return PN532Register::NFC_WI_CONTROL;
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
            | ($this->status << 3)
            | ($this->reserved_2 << 2)
            | ($this->request << 1)
            | ($this->clock << 0);
    }
}
