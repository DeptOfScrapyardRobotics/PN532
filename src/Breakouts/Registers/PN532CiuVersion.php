<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;

final readonly class PN532CiuVersion extends PN532RegisterValue
{
    public function __construct(
        public int $product = 8,
        public int $version = 0,
    ) {
        self::range($this->product, 15, 'product');
        self::range($this->version, 15, 'version');
    }

    public static function register(): PN532Register
    {
        return PN532Register::CIU_VERSION;
    }

    public static function fromByte(int $byte): static
    {
        self::range($byte, 255, 'byte');

        return new static(
            (($byte >> 4) & 15),
            (($byte >> 0) & 15),
        );
    }

    public function toByte(): int
    {
        return ($this->product << 4)
            | ($this->version << 0);
    }
}
