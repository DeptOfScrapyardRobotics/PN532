<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuRfCfg extends PN532RegisterValue
{
    public function __construct(
        public bool $level_amp = false,
        public int $rx_gain = 4,
        public int $rf_level = 8,
    ) {
        self::range($this->rx_gain, 7, 'rx_gain');
        self::range($this->rf_level, 15, 'rf_level');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_RF_CFG;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (bool) (($byte >> 7) & 1),
            (($byte >> 4) & 7),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->level_amp << 7)
            | ($this->rx_gain << 4)
            | ($this->rf_level << 0);
    }
}
