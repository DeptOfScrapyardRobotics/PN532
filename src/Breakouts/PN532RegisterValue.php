<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Breakouts;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** One register's byte, field by field. fromByte() then toByte() gives the byte back, and none() is all clear. */
abstract readonly class PN532RegisterValue extends DataRegister
{
    abstract public static function register(): PN532Register;

    public function toBits(): string
    {
        return sprintf('%08b', $this->toByte());
    }

    public static function none(): static
    {
        return new static;
    }

    protected static function range(int $value, int $max, string $field): void
    {
        if ($value < 0 || $value > $max) {
            throw PN532Exception::outOfRange(static::register()->name." field {$field}", $value, 0, $max);
        }
    }
}
