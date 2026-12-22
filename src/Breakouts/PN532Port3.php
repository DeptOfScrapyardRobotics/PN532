<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts;

use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** The six P3 pins, P30 in bit 0, as ReadGPIO gives them and WriteGPIO takes them. */
final readonly class PN532Port3 extends DataRegister
{
    public function __construct(
        public bool $p30 = false,
        public bool $p31 = false,
        public bool $p32 = false,
        public bool $p33 = false,
        public bool $p34 = false,
        public bool $p35 = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('00%d%d%d%d%d%d', $this->p35, $this->p34, $this->p33, $this->p32, $this->p31, $this->p30);
    }

    public static function fromByte(int $byte): static
    {
        if ($byte < 0 || $byte > 63) {
            throw PN532Exception::outOfRange('P3 byte', $byte, 0, 63);
        }

        return new static(...array_map(fn (int $bit): bool => (bool) ($byte & (1 << $bit)), range(0, 5)));
    }

    public static function none(): static
    {
        return new static;
    }
}
