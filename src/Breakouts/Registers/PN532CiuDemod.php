<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuDemod extends PN532RegisterValue
{
    public function __construct(
        public int $add_iq = 1,
        public bool $fix_iq = false,
        public bool $reserved_4 = false,
        public int $tau_receive = 3,
        public int $tau_sync = 1,
    ) {
        self::range($this->add_iq, 3, 'add_iq');
        self::range($this->tau_receive, 3, 'tau_receive');
        self::range($this->tau_sync, 3, 'tau_sync');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_DEMOD;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (bool) (($byte >> 5) & 1),
            (bool) (($byte >> 4) & 1),
            (($byte >> 2) & 3),
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->add_iq << 6)
            | ($this->fix_iq << 5)
            | ($this->reserved_4 << 4)
            | ($this->tau_receive << 2)
            | ($this->tau_sync << 0);
    }
}
