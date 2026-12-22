<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuMifNfc extends PN532RegisterValue
{
    public function __construct(
        public int $sens_miller = 3,
        public int $tau_miller = 0,
        public bool $halted = false,
        public int $tx_wait = 2,
    ) {
        self::range($this->sens_miller, 7, 'sens_miller');
        self::range($this->tau_miller, 3, 'tau_miller');
        self::range($this->tx_wait, 3, 'tx_wait');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_MIF_NFC;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 5) & 7),
            (($byte >> 3) & 3),
            (bool) (($byte >> 2) & 1),
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->sens_miller << 5)
            | ($this->tau_miller << 3)
            | ($this->halted << 2)
            | ($this->tx_wait << 0);
    }
}
