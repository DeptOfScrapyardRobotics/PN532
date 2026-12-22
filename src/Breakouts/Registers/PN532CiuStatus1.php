<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuStatus1 extends PN532RegisterValue
{
    public function __construct(
        public bool $irq1 = false,
        public bool $crc_ok = false,
        public bool $crc_ready = true,
        public bool $irq0 = false,
        public bool $timer_running = false,
        public bool $rf_on = false,
        public bool $high = false,
        public bool $low = true,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CIU_STATUS1;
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
        return ($this->irq1 << 7)
            | ($this->crc_ok << 6)
            | ($this->crc_ready << 5)
            | ($this->irq0 << 4)
            | ($this->timer_running << 3)
            | ($this->rf_on << 2)
            | ($this->high << 1)
            | ($this->low << 0);
    }
}
