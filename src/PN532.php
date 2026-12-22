<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532Port3;
use DeptOfScrapyardRobotics\Sensors\PN532\Concerns\ConjuresPN532;
use DeptOfScrapyardRobotics\Sensors\PN532\Concerns\PN532Controller;
use DeptOfScrapyardRobotics\Sensors\PN532\Concerns\PN532Initiator;
use DeptOfScrapyardRobotics\Sensors\PN532\Concerns\PN532Registers;
use DeptOfScrapyardRobotics\Sensors\PN532\Concerns\PN532TargetMode;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532SPITransport;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532Transport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;
use Voyager\Contracts\IOPools\Loop as LoopInterface;

/**
 * NXP's PN532 NFC controller on SPI, I2C or its high-speed UART.
 *
 * scan() looks for one ISO 14443 Type A tag and exchange() talks to it; mifare() reads and writes a MIFARE Classic or
 * Ultralight tag's blocks. attach() puts the reader on an event loop, which mails each tag as it arrives and leaves.
 * The traits hold the rest of the chip's host commands: PN532Controller the chip's own, PN532Initiator the other tag
 * types and peers, PN532TargetMode the chip as a card, PN532Registers its registers.
 *
 * Every command boots the reader first when it has not been.
 */
class PN532 extends Bootable implements Sensor
{
    use ConjuresPN532;
    use PN532Controller;
    use PN532Initiator;
    use PN532Registers;
    use PN532TargetMode;

    private PN532Firmware $firmware;

    private ?PN532Watch $watch = null;

    /**
     * @param  int  $retries  how often a scan tries again before it calls the field empty, 0 to 254
     *
     * @throws PN532Exception when retries is out of range, or boot_now and the chip does not answer as a PN532
     */
    public function __construct(
        protected readonly PN532Transport $transport,
        protected readonly int $retries = 1,
        bool $boot_now = false,
    ) {
        self::limit('retries', $retries, 254);

        parent::__construct($boot_now);
    }

    public function transport(): PN532Transport
    {
        return $this->transport;
    }

    /** What GetFirmwareVersion answered at boot. */
    public function firmware(): PN532Firmware
    {
        $this->boot();

        return $this->firmware;
    }

    /**
     * Looks once for a Type A tag and selects it. Null when the field is empty.
     *
     * @throws PN532Exception when the chip does not answer, or answers with something that is not one tag
     */
    public function scan(): ?PN532Tag
    {
        $this->boot();

        return PN532Tag::fromResponse($this->transport->command(PN532Command::IN_LIST_PASSIVE_TARGET, "\x01\x00"));
    }

    /**
     * Sends bytes to the selected tag and returns its whole answer, with chained parts put together. exchangePart()
     * gives one part with its NAD and more-to-come flag.
     *
     * @throws PN532Exception when the tag is gone or refuses, or the answer comes in more than $max_parts parts
     */
    public function exchange(string $data, int $target = 1, int $max_parts = 64): string
    {
        $result = '';
        $parts = $max_parts;

        do {
            if ($parts-- < 1) {
                throw PN532Exception::tooManyParts($max_parts);
            }

            $part = $this->exchangePart($data, $target);
            $result .= $part->data;
            $data = '';
        } while ($part->more);

        return $result;
    }

    /** The MIFARE commands for the tag scan() selected. */
    public function mifare(int $target = 1): PN532Mifare
    {
        self::limit('target', $target, 2, 1);

        return new PN532Mifare($this, $target);
    }

    /**
     * Lets a tag go; 0 lets every tag go.
     *
     * @throws PN532Exception when the chip refuses
     */
    public function release(int $target = 1): void
    {
        self::limit('target', $target, 2);
        $this->checked(PN532Command::IN_RELEASE, chr($target));
    }

    /**
     * Turns the RF field on or off. With $auto_rfca the chip first checks that no other field is there.
     *
     * @throws PN532Exception when the chip does not answer
     */
    public function field(bool $enabled, bool $auto_rfca = false): void
    {
        $this->boot();
        $this->transport->command(PN532Command::RF_CONFIGURATION, "\x01".chr((int) $enabled | ($auto_rfca << 1)));
    }

    /**
     * The chip's own pins: P30 to P35, P71, P72, and its two interface selectors.
     *
     * @throws PN532Exception when the chip does not answer
     */
    public function gpio(): PN532GPIO
    {
        $this->boot();

        return PN532GPIO::fromResponse($this->transport->command(PN532Command::READ_GPIO));
    }

    /**
     * Writes P3, and P71 and P72 when $p7 is given: 0, 2, 4 or 6. On SPI those two are MISO and SCK, and are refused.
     *
     * @throws PN532Exception when $p7 is refused, or the chip does not answer
     */
    public function writeGPIO(PN532Port3 $port, ?int $p7 = null): void
    {
        if (! is_null($p7) && $this->transport instanceof PN532SPITransport) {
            throw PN532Exception::notOnThisHost('writes P71 and P72 only on non-SPI hosts: on SPI they are MISO and SCK');
        }

        if (! is_null($p7) && ! in_array($p7, [0, 2, 4, 6], true)) {
            throw PN532Exception::unsupported('P7 value', $p7, '0, 2, 4 or 6, which leave P70 to IRQ');
        }

        $this->boot();
        $this->transport->command(PN532Command::WRITE_GPIO, chr(0x80 | $port->toByte()).chr(is_null($p7) ? 0 : (0x80 | $p7)));
    }

    /**
     * Puts the reader on $loop under $name. With $tags it scans every $interval_s and mails <name>.present and
     * <name>.removed; with $gpio it mails <name>.gpio when a P3 pin changes. A wired IRQ pin that can wake the loop
     * announces each reply; otherwise a timer looks for it. Nothing is thrown on the loop: a failure is mailed as
     * <name>.failed and the watch stops.
     *
     * @throws PN532Exception when the chip does not boot, or neither tags nor gpio is asked for
     */
    public function attach(
        LoopInterface $loop,
        string $name = 'pn532',
        float $interval_s = 0.1,
        bool $tags = true,
        bool $gpio = false,
    ): PN532Watch {
        $this->boot();
        $this->detach();

        return $this->watch = (new PN532Watch($this->transport, $loop, $name, $interval_s, $tags, $gpio))->start();
    }

    /** Takes the reader off its loop, giving up a scan that is out. */
    public function detach(): void
    {
        $this->watch?->stop();
        $this->watch = null;
    }

    /** Whether the reader is on a loop and still watching. */
    public function attached(): bool
    {
        return $this->watch?->active() ?? false;
    }

    /** Takes the reader off its loop, turns the field off and releases the pins. The bus belongs to its driver. */
    public function close(): void
    {
        try {
            $this->detach();

            if ($this->hasBooted()) {
                $this->field(false);
            }
        } finally {
            $this->transport->close();
        }
    }

    /**
     * Wakes the chip, puts it in normal mode with IRQ on, checks that it is a PN532, and bounds how long a scan of an
     * empty field takes.
     *
     * @throws PN532Exception when the chip does not answer, or is another one
     */
    protected function _boot(): void
    {
        $this->transport->wake();
        $this->transport->command(PN532Command::SAM_CONFIGURATION, "\x01\x14\x01");
        $this->firmware = PN532Firmware::fromResponse($this->transport->command(PN532Command::GET_FIRMWARE_VERSION));
        $this->transport->command(PN532Command::RF_CONFIGURATION, "\x05\xFF\x01".chr($this->retries));
    }

    /** A command whose reply starts with a status byte: the bytes after it, or the status as an exception. */
    private function checked(PN532Command $command, string $parameters, ?int $timeout_ms = null): string
    {
        $this->boot();
        $reply = $this->transport->command($command, $parameters, $timeout_ms);

        if ($reply === '' || $reply[0] !== "\0") {
            throw PN532Exception::status($command, $reply);
        }

        return substr($reply, 1);
    }

    private static function limit(string $what, int $value, int $maximum, int $minimum = 0): void
    {
        if ($value < $minimum || $value > $maximum) {
            throw PN532Exception::outOfRange($what, $value, $minimum, $maximum);
        }
    }

    private static function bytes(string $what, int ...$values): string
    {
        foreach ($values as $value) {
            self::limit($what, $value, 255);
        }

        return pack('C*', ...$values);
    }
}
