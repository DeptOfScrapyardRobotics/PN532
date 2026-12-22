<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuTxBitPhase extends PN532RegisterValue
{
    public function __construct(
        public bool $change_clock = true,
        public int $phase = 7,
    ) {
        self::range($this->phase, 127, 'phase');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_TX_BIT_PHASE;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 0) & 127),
        );
    }

    public function toByte(): int
    {
        return ($this->change_clock << 7)
            | ($this->phase << 0);
    }
}
