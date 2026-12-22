<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Transports;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;

/**
 * Host frames, user manual UM0701-02 section 6.2.1: preamble, start code, LEN, LCS, TFI, data, DCS, postamble. LEN
 * counts TFI. An extended frame has 0xFFFF where LEN and LCS were, then a two-byte length and its checksum.
 */
final class PN532Frame
{
    /** The ACK frame. From the host it aborts the command that is out. */
    public static function ack(): string
    {
        return "\0\0\xFF\0\xFF\0";
    }

    /** @throws PN532Exception when the parameters do not fit a frame */
    public static function command(PN532Command $command, string $parameters): string
    {
        $body = "\xD4".chr($command->value).$parameters;
        $length = strlen($body);

        if ($length > 265) {
            throw PN532Exception::outOfRange("{$command->name} frame length", $length, 2, 265);
        }

        $size = $length > 255 ? pack('n', $length) : chr($length);

        return "\0\0\xFF".($length > 255 ? "\xFF\xFF" : '').$size.self::check($size).$body.self::check($body)."\0";
    }

    /**
     * Takes one frame off the front of a stream or a padded bus read, or says in $needed how many more bytes it wants.
     * A frame without its preamble and postamble, which SetParameters can ask for, is given back whole.
     *
     * @throws PN532Exception when what is there is not the start of a frame
     */
    public static function take(string &$buffer, bool $ack, ?int &$needed): ?string
    {
        $size = strlen($buffer);
        $needed = 4 - $size;

        if ($needed > 0) {
            return null;
        }

        $short = str_starts_with($buffer, "\0\xFF");
        $data = $short ? "\0".$buffer : $buffer;

        if ($ack) {
            $total = 6;
        } else {
            $header = substr($data, 3, 2) === "\xFF\xFF" ? 8 : 5;
            $needed = $header - strlen($data);

            if ($needed > 0) {
                return null;
            }

            $total = $header + self::length(substr($data, 0, $header)) + 2;
        }

        $length = $total - ($short ? 2 : 0);
        $needed = $length - $size;

        if ($needed > 0) {
            return null;
        }

        $frame = substr($buffer, 0, $length);
        $buffer = substr($buffer, $length);

        return $short ? "\0".$frame."\0" : $frame;
    }

    /**
     * The data length a frame header announces.
     *
     * @throws PN532Exception when the header has no start code, or its length checksum is wrong
     */
    public static function length(string $header): int
    {
        if (! str_starts_with($header, "\0\0\xFF")) {
            throw PN532Exception::badFrame('no start code');
        }

        $extended = strlen($header) === 8;
        $size = $extended ? substr($header, 5, 2) : $header[3];
        $length = $extended ? unpack('n', $size)[1] : ord($size);

        if ($length < 1 || $length > 265 || self::check($size) !== $header[-1]) {
            throw PN532Exception::badFrame('a wrong length or length checksum');
        }

        return $length;
    }

    /**
     * The data of a reply frame, after its TFI and reply code.
     *
     * @param  string  $data  the frame from TFI to postamble
     *
     * @throws PN532Exception when the checksum is wrong, the chip rejected the command, or the reply is to another
     */
    public static function response(PN532Command $command, string $data): string
    {
        $body = substr($data, 0, -2);

        if (self::check($body) !== $data[-2] || $data[-1] !== "\0") {
            throw PN532Exception::badFrame('a wrong data checksum or postamble');
        }

        if ($body === "\x7F") {
            throw PN532Exception::rejected($command);
        }

        if (! str_starts_with($body, "\xD5".chr($command->value + 1))) {
            throw PN532Exception::unexpectedReply($command);
        }

        return substr($body, 2);
    }

    private static function check(string $bytes): string
    {
        return chr((-array_sum(unpack('C*', $bytes))) & 0xFF);
    }
}
