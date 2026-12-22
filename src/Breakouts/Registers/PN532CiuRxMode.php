<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuRxMode extends PN532RegisterValue
{
    public function __construct(
        public bool $crc = false,
        public int $speed = 0,
        public bool $no_error = false,
        public bool $multiple = false,
        public int $framing = 0,
    ) {
        self::range($this->speed, 7, 'speed');
        self::range($this->framing, 3, 'framing');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_RX_MODE;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 4) & 7),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->crc << 7)
            | ($this->speed << 4)
            | ($this->no_error << 3)
            | ($this->multiple << 2)
            | ($this->framing << 0);
    }
}
