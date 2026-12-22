<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/** How an initiator activated the chip as a target: the rate, as a card or a DEP peer, the framing, and its first command. */
final readonly class PN532Activation
{
    public function __construct(
        public int $kbps,
        public bool $picc,
        public bool $dep,
        public int $framing,
        public string $first_command,
    ) {}

    public static function fromResponse(string $reply): self
    {
        if ($reply === '') {
            throw PN532Exception::malformed('no target activation mode');
        }
        $mode = ord($reply[0]);
        $rate = [106, 212, 424][($mode >> 4) & 7] ?? throw PN532Exception::malformed('an activation rate the chip does not have');

        return new self($rate, (bool) ($mode & 8), (bool) ($mode & 4), $mode & 3, substr($reply, 1));
    }
}
