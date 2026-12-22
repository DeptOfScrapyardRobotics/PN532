<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuStatus2 extends PN532RegisterValue
{
    public function __construct(
        public bool $temp_clear = false,
        public bool $reserved_6 = false,
        public bool $rf_freq_ok = false,
        public bool $activated = false,
        public bool $crypto_on = false,
        public int $modem = 0,
    ) {
        self::range($this->modem, 7, 'modem');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_STATUS2;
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
        return ($this->temp_clear << 7)
            | ($this->reserved_6 << 6)
            | ($this->rf_freq_ok << 5)
            | ($this->activated << 4)
            | ($this->crypto_on << 3)
            | ($this->modem << 0);
    }
}
