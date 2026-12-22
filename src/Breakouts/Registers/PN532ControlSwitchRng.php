<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532ControlSwitchRng extends PN532RegisterValue
{
    public function __construct(
        public bool $reserved_7 = false,
        public bool $hide_svdd = true,
        public bool $overload = false,
        public bool $switch_enable = false,
        public bool $reserved_3 = false,
        public bool $request_rng = false,
        public bool $data_ready = false,
        public bool $reserved_0 = true,
    ) {}

    public static function register(): PN532Register
    {
        return PN532Register::CONTROL_SWITCH_RNG;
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
        return ($this->reserved_7 << 7)
            | ($this->hide_svdd << 6)
            | ($this->overload << 5)
            | ($this->switch_enable << 4)
            | ($this->reserved_3 << 3)
            | ($this->request_rng << 2)
            | ($this->data_ready << 1)
            | ($this->reserved_0 << 0);
    }
}
