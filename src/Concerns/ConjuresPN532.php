<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Concerns;

use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532HSUTransport;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532I2CTransport;
use DeptOfScrapyardRobotics\Sensors\PN532\Transports\PN532SPITransport;
use GeneralPurposeIO\Contracts\Digital\DigitalInTransport;
use GeneralPurposeIO\Contracts\SPI\SPIEndianness;
use GeneralPurposeIO\Contracts\SPI\SPIMode;
use GeneralPurposeIO\Contracts\UART\UARTTransport;
use Voyager\Vessel\ControlPanel;

/**
 * The spi(), i2c() and uart() factories the circuit catalog calls. Their parameters are the keys of a
 * config/circuits/pn532.php entry, so app('circuit')->conjure('pn532') builds a wired, booted reader from the app's
 * config alone. A bus or pin device that is not connected yet is connected here; one the app already connected is
 * shared as it is. The bus is connected before the pins, so pins on an FT232H ride its context.
 */
trait ConjuresPN532
{
    /**
     * Opens the bus in mode 0, LSB first, when it is not connected yet, and clocks this chip select at $speed. A bus
     * the app opened with other settings is refused: the chip would answer garbage.
     *
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $irq  the host input on P70/IRQ
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $rsto  the host input on RSTOUT_N
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $int0  the host input on P32/INT0
     * @param  int  $speed  1 Hz to 5 MHz
     * @param  int  $timeout_ms  how long a command may take
     * @param  int  $retries  how often a scan tries again before it calls the field empty, 0 to 254
     * @param  bool  $on_loop  put the reader on the app's event loop, with the four settings after it
     *
     * @throws PN532Exception when the bus or a pin cannot be had, a setting is refused, or on_loop with no loop
     */
    public static function spi(
        string $driver,
        string|int $device,
        int $chip_select = 0,
        int $speed = 1_000_000,
        array $irq = [],
        array $rsto = [],
        array $int0 = [],
        int $timeout_ms = 1000,
        int $retries = 1,
        bool $boot_now = true,
        bool $on_loop = false,
        string $name = 'pn532',
        float $interval_s = 0.1,
        bool $tags = true,
        bool $gpio = false,
    ): static {
        if ($speed < 1 || $speed > 5_000_000) {
            throw PN532Exception::spiClockOutOfRange($speed);
        }

        $bus = ControlPanel::getInstance()->make('gpio.spi')->driver($driver);
        $settings = $bus->settingsOf($device);

        if (! is_null($settings) && ($settings->mode !== SPIMode::MODE_0
            || $settings->endianness !== SPIEndianness::LSB || $settings->bits_per_word !== 8)) {
            throw PN532Exception::wrongSpiSettings($device);
        }

        $spi = $bus->device($device, $chip_select)
            ?? $bus->connectTo($device)->mode(SPIMode::MODE_0)->endianness(SPIEndianness::LSB)
                ->speed($speed)->register()->device($device, $chip_select);

        if (is_null($spi)) {
            throw PN532Exception::notConnected('SPI', $driver, $device);
        }

        $transport = new PN532SPITransport(
            $spi->speed($speed), static::line($irq), static::line($rsto), static::line($int0), $timeout_ms,
        );

        return static::watched(new static($transport, $retries, $boot_now), $on_loop, $name, $interval_s, $tags, $gpio);
    }

    /**
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $irq  the host input on P70/IRQ
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $rsto  the host input on RSTOUT_N
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $int0  the host input on P32/INT0
     * @param  int  $timeout_ms  how long a command may take
     * @param  int  $retries  how often a scan tries again before it calls the field empty, 0 to 254
     * @param  bool  $on_loop  put the reader on the app's event loop, with the four settings after it
     *
     * @throws PN532Exception when the bus or a pin cannot be had, a setting is refused, or on_loop with no loop
     */
    public static function i2c(
        string $driver,
        string|int $device,
        int $slave = 0x24,
        array $irq = [],
        array $rsto = [],
        array $int0 = [],
        int $timeout_ms = 1000,
        int $retries = 1,
        bool $boot_now = true,
        bool $on_loop = false,
        string $name = 'pn532',
        float $interval_s = 0.1,
        bool $tags = true,
        bool $gpio = false,
    ): static {
        $bus = ControlPanel::getInstance()->make('gpio.i2c')->driver($driver);
        $i2c = $bus->device($device, $slave) ?? $bus->connectTo($device)->register()->device($device, $slave);

        if (is_null($i2c)) {
            throw PN532Exception::notConnected('I2C', $driver, $device);
        }

        $transport = new PN532I2CTransport($i2c, static::line($irq), static::line($rsto), static::line($int0), $timeout_ms);

        return static::watched(new static($transport, $retries, $boot_now), $on_loop, $name, $interval_s, $tags, $gpio);
    }

    /**
     * The high-speed UART, which has no IRQ, RSTO or INT0 at the host. baud() changes the rate after boot.
     *
     * @param  int  $baud  the rate the chip is at: 115200 after reset
     * @param  int  $timeout_ms  how long a command may take
     * @param  int  $retries  how often a scan tries again before it calls the field empty, 0 to 254
     * @param  bool  $on_loop  put the reader on the app's event loop, with the four settings after it
     *
     * @throws PN532Exception when the port cannot be had, a setting is refused, or on_loop with no loop
     */
    public static function uart(
        string $driver,
        string $device,
        int $baud = 115200,
        int $timeout_ms = 1000,
        int $retries = 1,
        bool $boot_now = true,
        bool $on_loop = false,
        string $name = 'pn532',
        float $interval_s = 0.1,
        bool $tags = true,
        bool $gpio = false,
    ): static {
        $ports = ControlPanel::getInstance()->make('gpio.uart')->driver($driver);
        $open = function (int $rate) use ($ports, $driver, $device): UARTTransport {
            $ports->disconnect($device);
            $ports->connectTo($device)->baud($rate)->register();

            return $ports->device($device) ?? throw PN532Exception::notConnected('UART', $driver, $device);
        };
        $transport = new PN532HSUTransport($ports->device($device) ?? $open($baud), $open, $timeout_ms);

        return static::watched(new static($transport, $retries, $boot_now), $on_loop, $name, $interval_s, $tags, $gpio);
    }

    /**
     * One host input, or null when its config is not enabled. The chip drives all three lines both ways, so they take
     * no bias.
     *
     * @param  array{enabled?: bool, driver?: string, device?: string|int, pin?: int}  $line
     */
    protected static function line(array $line): ?DigitalInTransport
    {
        if (! ($line['enabled'] ?? false)) {
            return null;
        }

        $pins = ControlPanel::getInstance()->make('gpio.digital')->driver($line['driver']);
        $pin = $pins->input($line['device'], $line['pin'])
            ?? $pins->connectTo($line['device'])->register()->input($line['device'], $line['pin']);

        return $pin ?? throw PN532Exception::notConnected('DigitalIO', $line['driver'], $line['device']);
    }

    /** The reader, on the app's event loop when its config says on_loop. */
    protected static function watched(self $reader, bool $on_loop, string $name, float $interval_s, bool $tags, bool $gpio): static
    {
        if (! $on_loop) {
            return $reader;
        }

        $app = ControlPanel::getInstance();

        if (! $app->has('event-loop')) {
            throw PN532Exception::noEventLoop();
        }

        $reader->attach($app->make('event-loop'), $name, $interval_s, $tags, $gpio);

        return $reader;
    }
}
