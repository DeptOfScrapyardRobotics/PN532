<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/** What GetFirmwareVersion answers: the IC (0x32), its firmware version and revision, and a bit for each kind of card it supports. */
final readonly class PN532Firmware
{
    public function __construct(
        public int $ic,
        public int $version,
        public int $revision,
        public int $support,
    ) {}

    /** @throws PN532Exception when the answer is not a PN532's */
    public static function fromResponse(string $data): self
    {
        if (strlen($data) !== 4 || $data[0] !== "\x32") {
            throw PN532Exception::wrongChip($data);
        }

        return new self(...array_values(unpack('C*', $data)));
    }
}
