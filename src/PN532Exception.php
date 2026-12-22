<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Error;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Register;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;

class PN532Exception extends CircuitException
{
    public static function notConnected(string $protocol, string $driver, string|int $device): static
    {
        return new static("PN532 could not get an {$protocol} transport from driver [{$driver}] on device [{$device}].");
    }

    public static function wrongSpiSettings(string|int $device): static
    {
        return new static("PN532 needs mode 0 SPI with eight-bit words, LSB first; bus [{$device}] is open with other settings.");
    }

    public static function spiClockOutOfRange(int $hz): static
    {
        return new static("PN532 SPI clock of {$hz} Hz is out of range: use 1 Hz to 5 MHz.");
    }

    public static function noEventLoop(): static
    {
        return new static('PN532 is configured with on_loop, and the app has no event loop: install venusian-voyager/io-pools, or set on_loop to false and call attach().');
    }

    public static function nothingToWatch(): static
    {
        return new static('PN532 watch has nothing to do: turn on tags, gpio or both.');
    }

    public static function busy(PN532Command $pending): static
    {
        return new static("PN532 is still waiting for {$pending->name}; one command owns the reader until its reply.");
    }

    public static function timedOut(PN532Command $command): static
    {
        return new static("PN532 timed out waiting for {$command->name}. Check its power, wiring and interface selectors.");
    }

    public static function invalidAck(PN532Command $command): static
    {
        return new static("PN532 answered {$command->name} with something other than an ACK.");
    }

    public static function rejected(PN532Command $command): static
    {
        return new static("PN532 rejected {$command->name} as a frame it does not understand.");
    }

    public static function unexpectedReply(PN532Command $command): static
    {
        return new static("PN532 answered {$command->name} with the reply to another command.");
    }

    public static function badFrame(string $what): static
    {
        return new static("PN532 frame has {$what}.");
    }

    public static function busFailed(string $what): static
    {
        return new static("PN532 {$what}: the bus did not take it. Check the reader's power, wiring and interface selectors.");
    }

    public static function wrongChip(string $reply): static
    {
        return new static('GetFirmwareVersion did not identify a PN532: it answered 0x'.bin2hex($reply).'.');
    }

    /** A command the chip ran and reported an error for. The error code is the exception's code. */
    public static function status(PN532Command $command, string $reply): static
    {
        if ($reply === '') {
            return new static("PN532 {$command->name} reply has no status.");
        }

        $code = ord($reply[0]) & 0x3F;
        $reason = PN532Error::tryFrom($code)?->name ?? 'UNKNOWN';

        return new static(sprintf('PN532 %s status %02x (%s).', $command->name, $code, $reason), $code);
    }

    public static function malformed(string $what): static
    {
        return new static("PN532 reply has {$what}.");
    }

    public static function outOfRange(string $what, int|float $value, int|float $least, int|float $most): static
    {
        return new static("PN532 {$what} of {$value} is out of range: use {$least} to {$most}.");
    }

    public static function unsupported(string $what, int|float|string $value, string $choices): static
    {
        return new static("PN532 cannot take a {$what} of {$value}: use {$choices}.");
    }

    public static function wrongLength(string $what, int $given, string $expected): static
    {
        return new static("PN532 {$what} is {$given} bytes; it takes {$expected}.");
    }

    public static function readOnly(PN532Register $register): static
    {
        return new static("PN532 register {$register->name} is read-only.");
    }

    public static function notOnThisHost(string $what): static
    {
        return new static("PN532 {$what}.");
    }

    public static function tooManyParts(int $parts): static
    {
        return new static("PN532 reply came in more than {$parts} chained parts.");
    }
}
