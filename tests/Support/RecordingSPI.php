<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support;

use GeneralPurposeIO\SPI\SPITransport;
use LogicException;

/**
 * A PN532 on SPI that answers from a script of whole frames, and records every frame written to it as hexadecimal.
 * Letting chip select go drops the unread part of a frame, as the chip does. With a pin attached it holds IRQ low
 * while a frame is ready. While $holding, only an ACK is ready: the reply after it waits for finish().
 */
final class RecordingSPI extends SPITransport
{
    /** @var list<string> */
    public array $writes = [];

    /** @var list<string> */
    public array $frames = [];

    public bool $holding = false;

    private string $reading = '';

    private ?FakeInterruptPin $irq = null;

    /** Queues the ACK and the reply to one command. */
    public function reply(string $hex): void
    {
        $this->frames[] = hex2bin('0000ff00ff00');
        $body = hex2bin($hex);
        $length = strlen($body);
        $size = $length > 255 ? pack('n', $length) : chr($length);
        $check = fn (string $bytes): string => chr((256 - array_sum(unpack('C*', $bytes)) % 256) % 256);
        $this->frames[] = "\0\0\xFF".($length > 255 ? "\xFF\xFF" : '').$size.$check($size).$body.$check($body)."\0";
        $this->signal();
    }

    /** What boot asks: SAMConfiguration, GetFirmwareVersion from a PN532 at 1.6, RFConfiguration. */
    public function bootReplies(): void
    {
        $this->reply('d515');
        $this->reply('d50332010607');
        $this->reply('d533');
    }

    public function attach(FakeInterruptPin $irq): void
    {
        $this->irq = $irq;
        $this->signal();
    }

    /** The chip finishes the command it was holding the reply to. */
    public function finish(): void
    {
        $this->holding = false;
        $this->signal();
    }

    public function handle(): string
    {
        return 'recording';
    }

    public function read(int $len): array|false
    {
        $bytes = substr($this->reading, 0, $len);
        $this->reading = substr($this->reading, $len);

        return array_values(unpack('C*', $bytes));
    }

    public function write(array|string $data): int
    {
        $this->writes[] = bin2hex($data);

        return strlen($data);
    }

    public function transfer(array|string $data): array|false
    {
        throw new LogicException('Unexpected duplex transfer.');
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        if ($bytes_to_write === "\x02") {
            return [(int) $this->ready()];
        }

        if ($bytes_to_write !== "\x03") {
            throw new LogicException('Expected a frame read.');
        }

        $this->reading = array_shift($this->frames);
        $bytes = $this->read($bytes_to_read);

        if (! $this->selected()) {
            $this->reading = '';
        }

        $this->signal();

        return $bytes;
    }

    public function speed(int $hz): static
    {
        $this->hz = $hz;

        return $this;
    }

    protected function beginSelection(): void {}

    protected function endSelection(): void
    {
        $this->reading = '';
    }

    protected function release(): void {}

    private function ready(): bool
    {
        return $this->frames !== [] && (! $this->holding || $this->frames[0] === hex2bin('0000ff00ff00'));
    }

    private function signal(): void
    {
        $this->irq?->drive(! $this->ready());
    }
}
