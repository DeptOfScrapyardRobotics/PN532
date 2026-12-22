<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuManualRcv extends PN532RegisterValue
{
    public function __construct(
        public bool $reserved_7 = false,
        public bool $fast_filter = false,
        public bool $delay_mf_so = false,
        public bool $parity_disable = false,
        public bool $large_bw_pll = false,
        public bool $manual_hpcf = false,
        public int $hpcf = 0,
    ) {
        self::range($this->hpcf, 3, 'hpcf');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_MANUAL_RCV;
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
            (($byte >> 0) & 3),
        );
    }

    public function toByte(): int
    {
        return ($this->reserved_7 << 7)
            | ($this->fast_filter << 6)
            | ($this->delay_mf_so << 5)
            | ($this->parity_disable << 4)
            | ($this->large_bw_pll << 3)
            | ($this->manual_hpcf << 2)
            | ($this->hpcf << 0);
    }
}
