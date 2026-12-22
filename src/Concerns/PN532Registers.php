<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Concerns;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532PinMode;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;

/**
 * The chip's own registers through ReadRegister and WriteRegister: each one a typed breakout, and the two settings
 * that span registers, a P3 pin's mode and the CIU timer.
 */
trait PN532Registers
{
    /** @throws PN532Exception when the chip does not answer */
    public function readRegister(PN532Register $register): PN532RegisterValue
    {
        return $this->readRegisters($register)[0];
    }

    /**
     * Reads up to 131 registers in one command, in the order asked for; an address may repeat.
     *
     * @return list<PN532RegisterValue>
     *
     * @throws PN532Exception when none or too many are asked for, or the chip answers with another number of bytes
     */
    public function readRegisters(PN532Register ...$registers): array
    {
        self::limit('register count', count($registers), 131, 1);
        $addresses = implode('', array_map(fn (PN532Register $register): string => pack('n', $register->value), $registers));
        $this->boot();
        $bytes = $this->transport->command(PN532Command::READ_REGISTER, $addresses);

        if (strlen($bytes) !== count($registers)) {
            throw PN532Exception::malformed(strlen($bytes).' register bytes for '.count($registers).' registers');
        }

        return array_map(fn (PN532Register $register, int $byte): PN532RegisterValue => $register->decode($byte), $registers, array_values(unpack('C*', $bytes)));
    }

    /** @throws PN532Exception when the register is read-only, or the chip does not answer */
    public function writeRegister(PN532RegisterValue $value): void
    {
        $this->writeRegisters($value);
    }

    /**
     * Writes up to 87 registers in one command, in the order given.
     *
     * @throws PN532Exception when none or too many are given, one is read-only, or both host FIFOs would be flushed
     *                        in one write
     */
    public function writeRegisters(PN532RegisterValue ...$values): void
    {
        self::limit('register count', count($values), 87, 1);
        $data = '';

        foreach ($values as $value) {
            $register = $value::register();

            if ($register === PN532Register::FITEN && $value->tx_flush && $value->rx_flush) {
                throw PN532Exception::unsupported('FITEN write', 'both FIFO flushes at once', 'one flush a write');
            }

            if ($register->readOnly()) {
                throw PN532Exception::readOnly($register);
            }

            $data .= pack('nC', $register->value, $value->toByte());
        }

        $this->boot();
        $this->transport->command(PN532Command::WRITE_REGISTER, $data);
    }

    /**
     * The mode of one P3 pin, 30 to 35, read when $mode is null and set otherwise. The other pins keep theirs.
     *
     * @throws PN532Exception when the pin is not one of P3's
     */
    public function pinMode(int $pin, ?PN532PinMode $mode = null): PN532PinMode
    {
        self::limit('P3 pin', $pin, 35, 30);
        $bit = $pin - 30;
        [$a, $b] = $this->readRegisters(PN532Register::P3CFGA, PN532Register::P3CFGB);

        if (is_null($mode)) {
            return PN532PinMode::from((($a->toByte() >> $bit) & 1) | ((($b->toByte() >> $bit) & 1) << 1));
        }

        $mask = 1 << $bit;
        $this->writeRegisters(
            $a::fromByte(($a->toByte() & ~$mask) | (($mode->value & 1) << $bit)),
            $b::fromByte(($b->toByte() & ~$mask) | (($mode->value >> 1) << $bit)),
        );

        return $mode;
    }

    /** The CIU timer's count, read high byte first. */
    public function timerCounter(): int
    {
        [$hi, $lo] = $this->readRegisters(PN532Register::CIU_T_COUNTER_HI, PN532Register::CIU_T_COUNTER_LO);

        return ($hi->counter << 8) | $lo->counter;
    }

    /**
     * Sets the CIU timer in one write.
     *
     * @param  int  $prescaler  12 bits
     * @param  int  $reload  16 bits
     * @param  bool  $auto  start and stop with the RF protocol
     * @param  bool  $restart  count again from the reload value at zero
     * @param  int  $gated  0 to 3
     */
    public function configureTimer(int $prescaler, int $reload, bool $auto = true, bool $restart = false, int $gated = 0): void
    {
        self::limit('timer prescaler', $prescaler, 4_095);
        self::limit('timer reload value', $reload, 65_535);
        self::limit('timer gate', $gated, 3);

        $this->writeRegisters(
            PN532Register::CIU_T_MODE->decode(($auto << 7) | ($gated << 5) | ($restart << 4) | ($prescaler >> 8)),
            PN532Register::CIU_T_PRESCALER->decode($prescaler & 255),
            PN532Register::CIU_T_RELOAD_HI->decode($reload >> 8),
            PN532Register::CIU_T_RELOAD_LO->decode($reload & 255),
        );
    }
}
