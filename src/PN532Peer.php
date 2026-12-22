<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/** A DEP peer's ATR_RES, field by field. $nfcid3 and $general are binary. */
final readonly class PN532Peer
{
    public function __construct(
        public int $target,
        public string $nfcid3,
        public int $did,
        public int $send_rates,
        public int $receive_rates,
        public int $timeout,
        public int $parameters,
        public string $general,
    ) {}

    public static function fromResponse(int $target, string $data): self
    {
        if (strlen($data) < 15) {
            throw PN532Exception::malformed('an ATR_RES shorter than 15 bytes');
        }

        return new self($target, substr($data, 0, 10), ord($data[10]), ord($data[11]),
            ord($data[12]), ord($data[13]), ord($data[14]), substr($data, 15));
    }
}
