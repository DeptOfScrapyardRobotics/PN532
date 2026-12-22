<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuCommandSfr extends PN532RegisterValue
{
    public function __construct(
        public int $reserved_6 = 0,
        public bool $receiver_off = true,
        public bool $power_down = false,
        public int $command = 0,
    ) {
        self::range($this->reserved_6, 3, 'reserved_6');
        self::range($this->command, 15, 'command');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_COMMAND_SFR;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 6) & 3),
            (bool) (($byte >> 5) & 1),
            (bool) (($byte >> 4) & 1),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_6 << 6)
            | ($this->receiver_off << 5)
            | ($this->power_down << 4)
            | ($this->command << 0);
    }
}
