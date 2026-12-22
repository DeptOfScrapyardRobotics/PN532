<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532HsuSta extends PN532RegisterValue
{
    public function __construct(
        public bool $set_bit = false,
        public int $reserved_5 = 0,
        public bool $disable_preamble = false,
        public bool $overrun_enable = false,
        public bool $frame_error_enable = false,
        public bool $overrun = false,
        public bool $frame_error = false,
    ) {
        self::range($this->reserved_5, 3, 'reserved_5');
    }

    public static function register(): PN532Register
    {
        return PN532Register::HSU_STA;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 5) & 3),
            (bool) (($byte >> 4) & 1),
            (bool) (($byte >> 3) & 1),
            (bool) (($byte >> 2) & 1),
            (bool) (($byte >> 1) & 1),
            (bool) (($byte >> 0) & 1),
        );
    }

    public function toByte(): int
    {
        return ($this->set_bit << 7)
            | ($this->reserved_5 << 5)
            | ($this->disable_preamble << 4)
            | ($this->overrun_enable << 3)
            | ($this->frame_error_enable << 2)
            | ($this->overrun << 1)
            | ($this->frame_error << 0);
    }
}
