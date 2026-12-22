<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTxSel extends PN532RegisterValue
{
    public function __construct(
        public int $load_mod = 0,
        public int $driver = 1,
        public int $sig_out = 0,
    ) {
        self::range($this->load_mod, 3, 'load_mod');
        self::range($this->driver, 3, 'driver');
        self::range($this->sig_out, 15, 'sig_out');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TX_SEL;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (($byte >> 4) & 3),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->load_mod << 6)
            | ($this->driver << 4)
            | ($this->sig_out << 0);
    }
}
