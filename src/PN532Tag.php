<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/**
 * One ISO 14443 Type A tag as the chip found it. $uid, $atqa and $ats are uppercase hexadecimal; $ats, with its
 * length byte, is there only for a tag that speaks ISO 14443-4. $target is the chip's number for it, 1 or 2.
 */
final readonly class PN532Tag
{
    public function __construct(
        public int $target,
        public string $uid,
        public string $atqa,
        public int $sak,
        public ?string $ats,
    ) {}

    /**
     * The tag in the reply to InListPassiveTarget for one Type A target; null when the field was empty.
     *
     * @throws PN532Exception when the reply is not one tag with a UID of four, seven or ten bytes
     */
    public static function fromResponse(string $data): ?self
    {
        if ($data === "\0") {
            return null;
        }

        if (strlen($data) < 6 || $data[0] !== "\x01" || $data[1] !== "\x01") {
            throw PN532Exception::malformed('something other than one Type A target');
        }

        $length = ord($data[5]);

        if (! in_array($length, [4, 7, 10], true) || strlen($data) < 6 + $length) {
            throw PN532Exception::malformed('a wrong Type A UID length');
        }

        $ats = substr($data, 6 + $length);

        if ($ats !== '' && ord($ats[0]) !== strlen($ats)) {
            throw PN532Exception::malformed('a wrong ATS length');
        }

        return new self(
            ord($data[1]),
            strtoupper(bin2hex(substr($data, 6, $length))),
            strtoupper(bin2hex(substr($data, 2, 2))),
            ord($data[4]),
            $ats === '' ? null : strtoupper(bin2hex($ats)),
        );
    }

    /** The UID as the bytes the tag sent. */
    public function uidBytes(): string
    {
        return hex2bin($this->uid);
    }

    /** @return array{target: int, uid: string, atqa: string, sak: int, ats: string|null} */
    public function toArray(): array
    {
        return ['target' => $this->target, 'uid' => $this->uid, 'atqa' => $this->atqa, 'sak' => $this->sak, 'ats' => $this->ats];
    }

    /** @param  array{target: int, uid: string, atqa: string, sak: int, ats: string|null}  $data */
    public static function fromArray(array $data): self
    {
        return new self($data['target'], $data['uid'], $data['atqa'], $data['sak'], $data['ats']);
    }
}
