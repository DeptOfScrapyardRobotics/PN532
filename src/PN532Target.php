<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532TargetType;

/**
 * One target of any kind the chip reads. $identifier is its UID, IDm or NFCID3 in uppercase hexadecimal, $activation
 * the bytes it answered its activation with, $tag its Type A fields, and $peer its ATR_RES when it is a DEP peer.
 */
final readonly class PN532Target
{
    public function __construct(
        public PN532TargetType $type,
        public int $number,
        public string $identifier,
        public string $activation,
        public ?PN532Tag $tag = null,
        public ?PN532Peer $peer = null,
    ) {}

    /**
     * The targets in a reply to InListPassiveTarget, or to InAutoPoll when $type is null: that one puts each target's
     * type and length before it.
     *
     * @return list<self>
     *
     * @throws PN532Exception when the reply does not hold together
     */
    public static function parse(string $data, ?PN532TargetType $type = null, int $maximum = 2): array
    {
        $count = ord(self::take($data, 1));
        if ($count > $maximum) {
            throw PN532Exception::malformed('more targets than were asked for');
        }
        $targets = [];
        for ($i = 0; $i < $count; $i++) {
            if (is_null($type)) {
                $kind = PN532TargetType::tryFrom(ord(self::take($data, 1)))
                    ?? throw PN532Exception::malformed('a target type the chip does not have');
                $item = self::take($data, ord(self::take($data, 1)));
                $targets[] = self::one($item, $kind);
                if ($item !== '') {
                    throw PN532Exception::malformed('bytes left over after a target');
                }
            } else {
                $targets[] = self::one($data, $type);
            }
        }
        if ($data !== '') {
            throw PN532Exception::malformed('bytes left over after the last target');
        }

        return $targets;
    }

    private static function one(string &$data, PN532TargetType $type): self
    {
        if ($type->value >= 0x80) {
            $peer = PN532Peer::fromResponse(1, self::take($data, strlen($data)));

            return new self($type, 1, strtoupper(bin2hex($peer->nfcid3)), '', peer: $peer);
        }
        $number = ord(self::take($data, 1));
        if (! in_array($number, [1, 2], true)) {
            throw PN532Exception::malformed('a target number that is neither 1 nor 2');
        }
        $tag = $peer = null;
        switch ($type->value & 0x0F) {
            case 0:
                $header = self::take($data, 4);
                $uid = self::take($data, ord($header[3]));
                if (! in_array(strlen($uid), [4, 7, 10], true)) {
                    throw PN532Exception::malformed('a wrong Type A UID length');
                }
                $ats = '';
                if ((ord($header[2]) & 0x20) && $data !== '' && $type !== PN532TargetType::DEP_106) {
                    $ats = self::take($data, ord($data[0]));
                }
                $raw = $header.$uid.$ats;
                $tag = new PN532Tag($number, strtoupper(bin2hex($uid)), strtoupper(bin2hex(substr($header, 0, 2))),
                    ord($header[2]), $ats === '' ? null : strtoupper(bin2hex($ats)));
                break;
            case 1:
            case 2:
                $length = ord(self::take($data, 1));
                if (! in_array($length, [18, 20], true)) {
                    throw PN532Exception::malformed('a wrong FeliCa POL_RES length');
                }
                $raw = chr($length).self::take($data, $length - 1);
                if ($raw[1] !== "\x01") {
                    throw PN532Exception::malformed('something other than a FeliCa polling response');
                }
                $uid = substr($raw, 2, 8);
                break;
            case 3:
                $atqb = self::take($data, 12);
                $length = ord(self::take($data, 1));
                $raw = $atqb.chr($length).self::take($data, $length);
                $uid = substr($atqb, 1, 4);
                break;
            case 4:
                $raw = self::take($data, 6);
                $uid = substr($raw, 2);
                break;
        }
        if ($type->value & 0x40) {
            $peer = PN532Peer::fromResponse($number, self::take($data, strlen($data)));
        }

        return new self($type, $number, strtoupper(bin2hex($uid)), $raw, $tag, $peer);
    }

    private static function take(string &$data, int $length): string
    {
        if (strlen($data) < $length) {
            throw PN532Exception::malformed('a target cut short');
        }
        $chunk = substr($data, 0, $length);
        $data = substr($data, $length);

        return $chunk;
    }
}
