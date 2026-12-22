<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuRxSel extends PN532RegisterValue
{
    public function __construct(
        public int $uart = 2,
        public int $wait = 4,
    ) {
        self::range($this->uart, 3, 'uart');
        self::range($this->wait, 63, 'wait');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_RX_SEL;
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
        return ($this->uart << 6)
            | ($this->wait << 0);
    }
}
