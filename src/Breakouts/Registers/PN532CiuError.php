<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuError extends PN532RegisterValue
{
    public function __construct(
        public bool $write = false,
        public bool $temperature = false,
        public bool $rf = false,
        public bool $overflow = false,
        public bool $collision = false,
        public bool $crc = false,
        public bool $parity = false,
        public bool $protocol = false,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CIU_ERROR;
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
        return ($this->write << 7)
            | ($this->temperature << 6)
            | ($this->rf << 5)
            | ($this->overflow << 4)
            | ($this->collision << 3)
            | ($this->crc << 2)
            | ($this->parity << 1)
            | ($this->protocol << 0);
    }
}
