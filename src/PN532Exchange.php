<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;

/** One part of an answer in an exchange: its data, whether more is to come, and the NAD byte when it carried one. */
final readonly class PN532Exchange
{
    public function __construct(public string $data, public bool $more, public ?int $nad) {}

    /** @throws PN532Exception with the chip's error code when the status byte reports one */
    public static function fromResponse(PN532Command $command, string $reply): self
    {
        if ($reply === '' || (ord($reply[0]) & 0x3F)) {
            throw PN532Exception::status($command, $reply);
        }
        $nad = (ord($reply[0]) & 0x80) !== 0;
        if ($nad && strlen($reply) < 2) {
            throw PN532Exception::malformed('no NAD byte where its status says one is');
        }

        return new self(substr($reply, $nad ? 2 : 1), (bool) (ord($reply[0]) & 0x40), $nad ? ord($reply[1]) : null);
    }
}
