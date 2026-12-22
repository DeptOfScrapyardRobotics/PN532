<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/**
 * The MIFARE commands for a tag the reader has selected. A Classic tag has 16-byte blocks, each sector of them behind
 * a key: authenticate() opens a sector before its blocks are read or written. An Ultralight or NTAG tag has
 * four-byte pages and needs no key. Keys and data are binary strings.
 */
final readonly class PN532Mifare
{
    public function __construct(private PN532 $reader, private int $target) {}

    /**
     * Opens the sector $block is in on a Classic tag, with its key A, or key B when $key_b.
     *
     * @param  string  $key  six bytes
     * @param  PN532Tag|string  $tag  the tag scan() gave, or the four bytes of its serial number: a longer UID's last four
     *
     * @throws PN532Exception when the key or the serial number has the wrong length, or the tag refuses the key
     */
    public function authenticate(int $block, #[\SensitiveParameter] string $key, PN532Tag|string $tag, bool $key_b = false): void
    {
        $serial = $tag instanceof PN532Tag ? substr($tag->uidBytes(), -4) : $tag;

        if (strlen($key) !== 6) {
            throw PN532Exception::wrongLength('MIFARE key', strlen($key), '6');
        }

        if (strlen($serial) !== 4) {
            throw PN532Exception::wrongLength('MIFARE serial number', strlen($serial), '4');
        }

        $this->send($key_b ? 0x61 : 0x60, $block, $key.$serial);
    }

    /**
     * Sixteen bytes from $block on: one Classic block, or four Ultralight pages.
     *
     * @throws PN532Exception when the tag refuses or is gone
     */
    public function read(int $block): string
    {
        $bytes = $this->send(0x30, $block);

        if (strlen($bytes) !== 16) {
            throw PN532Exception::malformed('a MIFARE read of '.strlen($bytes).' bytes, not 16');
        }

        return $bytes;
    }

    /**
     * Writes one Classic block.
     *
     * @param  string  $data  16 bytes
     *
     * @throws PN532Exception when the data is not a block, or the tag refuses or is gone
     */
    public function writeBlock(int $block, string $data): void
    {
        if (strlen($data) !== 16) {
            throw PN532Exception::wrongLength('Classic block', strlen($data), '16');
        }

        $this->send(0xA0, $block, $data);
    }

    /**
     * Writes one Ultralight or NTAG page.
     *
     * @param  string  $data  four bytes
     *
     * @throws PN532Exception when the data is not a page, or the tag refuses or is gone
     */
    public function writePage(int $page, string $data): void
    {
        if (strlen($data) !== 4) {
            throw PN532Exception::wrongLength('Ultralight page', strlen($data), '4');
        }

        $this->send(0xA2, $page, $data);
    }

    /** Adds $amount to a Classic value block, into the tag's buffer: transfer() writes it to a block. */
    public function increment(int $block, int $amount): void
    {
        $this->adjust(0xC1, $block, $amount);
    }

    /** Takes $amount off a Classic value block, into the tag's buffer: transfer() writes it to a block. */
    public function decrement(int $block, int $amount): void
    {
        $this->adjust(0xC0, $block, $amount);
    }

    /** Copies a Classic value block into the tag's buffer. */
    public function restore(int $block): void
    {
        $this->send(0xC2, $block);
    }

    /** Writes the tag's buffer to a Classic value block. */
    public function transfer(int $block): void
    {
        $this->send(0xB0, $block);
    }

    private function adjust(int $command, int $block, int $amount): void
    {
        if ($amount < 0 || $amount > 0xFFFFFFFF) {
            throw PN532Exception::outOfRange('value block amount', $amount, 0, 0xFFFFFFFF);
        }

        $this->send($command, $block, pack('V', $amount));
    }

    private function send(int $command, int $block, string $data = ''): string
    {
        if ($block < 0 || $block > 255) {
            throw PN532Exception::outOfRange('block or page address', $block, 0, 255);
        }

        return $this->reader->exchange(chr($command).chr($block).$data, $this->target);
    }
}
