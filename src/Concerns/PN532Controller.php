<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Concerns;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Analog;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532SAM;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Timing;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Wake;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Firmware;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Status;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532HSUTransport;

/**
 * The commands about the chip itself, user manual UM0701-02 section 7.2 and RFConfiguration: its status, its
 * self-tests, its serial rate, its SAM, power-down, and the RF timings, retries and analog settings.
 */
trait PN532Controller
{
    /**
     * GetGeneralStatus: the last error, whether the field is on, and the targets the chip holds.
     *
     * @throws PN532Exception when the chip does not answer
     */
    public function status(): PN532Status
    {
        $this->boot();

        return PN532Status::fromResponse($this->transport->command(PN532Command::GET_GENERAL_STATUS));
    }

    /** Whether the chip echoes $payload back over the host link. */
    public function communicationTest(string $payload): bool
    {
        $this->boot();

        return $this->transport->command(PN532Command::DIAGNOSE, "\0".$payload) === "\0".$payload;
    }

    /** Whether the firmware ROM's checksum is right. */
    public function romTest(): bool
    {
        return $this->diagnose("\x01") === 0;
    }

    /** Whether the RAM passes its test. */
    public function ramTest(): bool
    {
        return $this->diagnose("\x02") === 0;
    }

    /**
     * Polls a FeliCa card over and over and returns how many polls failed.
     *
     * @throws PN532Exception when $kbps is neither 212 nor 424
     */
    public function pollingTest(int $kbps = 212): int
    {
        return $this->diagnose(match ($kbps) {
            212 => "\x04\x01",
            424 => "\x04\x02",
            default => throw PN532Exception::unsupported('polling test rate', $kbps, '212 or 424 kbit/s'),
        });
    }

    /** Whether the target the chip holds is still in the field. */
    public function targetPresent(): bool
    {
        return $this->diagnose("\x06") === 0;
    }

    /**
     * The antenna self-test with its two detection thresholds: 0 is a sound antenna.
     *
     * @param  int  $low  0 to 3
     * @param  int  $high  0 to 7
     */
    public function antennaTest(int $low, int $high): int
    {
        self::limit('antenna low threshold', $low, 3);
        self::limit('antenna high threshold', $high, 7);

        return $this->diagnose("\x07".chr(($low << 4) | ($high << 1) | 1));
    }

    /**
     * Starts the echo-back test, which runs until stopTest(): the chip sends back over RF whatever it receives. It
     * takes the reader off its loop.
     *
     * @param  int  $delay_half_ms  before each echo, in half milliseconds, 0 to 255
     * @param  int  $tx_mode  the CIU_TxMode register for it
     * @param  int  $rx_mode  the CIU_RxMode register for it
     */
    public function startEchoTest(int $delay_half_ms, int $tx_mode, int $rx_mode): void
    {
        $data = self::bytes('echo test byte', $delay_half_ms, $tx_mode, $rx_mode);
        $this->boot();
        $this->detach();
        $this->transport->continuous(PN532Command::DIAGNOSE, "\x05".$data);
    }

    /**
     * Starts RFRegulationTest, which transmits until stopTest(). It takes the reader off its loop.
     *
     * @throws PN532Exception when the chip has no such rate
     */
    public function startRegulationTest(int $kbps, bool $felica = false): void
    {
        $speed = match ($kbps) {
            106 => 0, 212 => 1, 424 => 2, 848 => 3,
            default => throw PN532Exception::unsupported('regulation test rate', $kbps, '106, 212, 424 or 848 kbit/s'),
        };
        $this->boot();
        $this->detach();
        $this->transport->continuous(PN532Command::RF_REGULATION_TEST, chr(($speed << 4) | ($felica ? 2 : 0)));
    }

    /** Ends the echo or regulation test. */
    public function stopTest(): void
    {
        $this->transport->stopTest();
    }

    /**
     * Changes the HSU rate on the chip and on the port.
     *
     * @throws PN532Exception on another host interface, or for a rate the chip does not have
     */
    public function baud(int $rate): void
    {
        if (! $this->transport instanceof PN532HSUTransport) {
            throw PN532Exception::notOnThisHost('changes its baud rate only on the HSU interface');
        }

        $this->boot();
        $this->transport->baud($rate);
    }

    /**
     * SetParameters: how the chip behaves as initiator and target. The defaults are the chip's own after reset.
     *
     * @param  bool  $nad  use the NAD byte in DEP
     * @param  bool  $did  use the DID byte in DEP
     * @param  bool  $automatic_atr  answer ATR_REQ by itself as a target
     * @param  bool  $automatic_rats  send RATS by itself to an ISO 14443-4 card
     * @param  bool  $picc  emulate an ISO 14443-4 card as a target
     * @param  bool  $short_frames  leave the preamble and postamble off its frames
     */
    public function parameters(
        bool $nad = false,
        bool $did = false,
        bool $automatic_atr = true,
        bool $automatic_rats = true,
        bool $picc = true,
        bool $short_frames = false,
    ): void {
        $flags = (int) $nad | ($did << 1) | ($automatic_atr << 2) | ($automatic_rats << 4)
            | ($picc << 5) | ($short_frames << 6);
        $this->boot();
        $this->transport->command(PN532Command::SET_PARAMETERS, chr($flags));
    }

    /**
     * SAMConfiguration: how a secure element on the chip's SAM pins takes part, and whether the chip drives IRQ.
     *
     * @param  int  $timeout_ms  virtual card mode only: 0 to 12750 in steps of 50; 0 is none
     *
     * @throws PN532Exception when the timeout is not such a step
     */
    public function sam(PN532SAM $mode, int $timeout_ms = 0, bool $irq = true): void
    {
        self::limit('SAM timeout_ms', $timeout_ms, 12_750);

        if ($timeout_ms % 50 !== 0) {
            throw PN532Exception::unsupported('SAM timeout_ms', $timeout_ms, 'a multiple of 50');
        }

        $this->boot();
        $this->transport->command(PN532Command::SAM_CONFIGURATION, pack('CCC', $mode->value, intdiv($timeout_ms, 50), $irq));
    }

    /**
     * Puts the chip to sleep until one of $sources wakes it; wake() is the host's own way. It takes the reader off
     * its loop.
     *
     * @param  bool  $generate_irq  pull IRQ low when something other than the host wakes it
     *
     * @throws PN532Exception when no source is named, or the chip refuses
     */
    public function powerDown(bool $generate_irq, PN532Wake ...$sources): void
    {
        if ($sources === []) {
            throw PN532Exception::unsupported('power-down', 'no wake source', 'at least one PN532Wake');
        }

        $mask = array_reduce($sources, fn (int $bits, PN532Wake $source): int => $bits | $source->value, 0);
        $this->detach();
        $this->checked(PN532Command::POWER_DOWN, pack('CC', $mask, $generate_irq));
        usleep(PN532Timing::POWER_DOWN->microseconds());
    }

    /**
     * Wakes the chip from power-down and checks that it answers.
     *
     * @throws PN532Exception when it does not
     */
    public function wake(): void
    {
        $this->transport->wake();
        $this->firmware = PN532Firmware::fromResponse($this->transport->command(PN532Command::GET_FIRMWARE_VERSION));
    }

    /**
     * How long the chip waits for an ATR_RES, and for a reply in an exchange. A code n is 100 us times 2 to the power
     * n - 1; 0 is no timeout.
     *
     * @param  int  $atr  0 to 16; 11 is 102.4 ms
     * @param  int  $communication  0 to 16; 10 is 51.2 ms
     */
    public function timings(int $atr = 11, int $communication = 10): void
    {
        self::limit('ATR timeout code', $atr, 16);
        self::limit('communication timeout code', $communication, 16);
        $this->rf("\x02\0".chr($atr).chr($communication));
    }

    /** How often an exchange is tried again after a failure, 0 to 254; 255 is without end. */
    public function communicationRetries(int $count): void
    {
        $this->rf("\x04".self::bytes('communication retries', $count));
    }

    /** How often ATR_REQ, PSL_REQ and passive activation are tried again, each 0 to 254; 255 is without end. */
    public function retries(int $atr, int $psl, int $passive): void
    {
        $this->rf("\x05".self::bytes('retries', $atr, $psl, $passive));
    }

    /**
     * The analog register values for one kind of RF, in the order of the user manual's tables 19 to 22.
     *
     * @throws PN532Exception when the profile takes another number of values
     */
    public function analog(PN532Analog $profile, int ...$values): void
    {
        $size = match ($profile) {
            PN532Analog::TYPE_A => 11,
            PN532Analog::FELICA => 8,
            PN532Analog::TYPE_B => 3,
            PN532Analog::HIGH_SPEED => 9,
        };

        if (count($values) !== $size) {
            throw PN532Exception::wrongLength("{$profile->name} analog settings", count($values), "{$size}");
        }

        $this->rf(chr($profile->value).self::bytes('analog setting', ...$values));
    }

    private function diagnose(string $request): int
    {
        $this->boot();
        $response = $this->transport->command(PN532Command::DIAGNOSE, $request);

        if (strlen($response) !== 1) {
            throw PN532Exception::malformed('a diagnostic result that is not one byte');
        }

        return ord($response);
    }

    private function rf(string $parameters): void
    {
        $this->boot();
        $this->transport->command(PN532Command::RF_CONFIGURATION, $parameters);
    }
}
