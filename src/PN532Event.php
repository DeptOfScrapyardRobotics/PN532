<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532Port3;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Notice;
use Voyager\Contracts\Signals\NamedSignal;

/**
 * What a watch mails, as <source>.<notice>: pn532.present. present and removed carry the $tag. gpio carries the P3
 * pins in $port and a bit in $changed for each that changed. failed carries the $reason the watch stopped for.
 * $timestamp_ns is hrtime(true) when the reply was read.
 */
final readonly class PN532Event implements NamedSignal
{
    public function __construct(
        public string $source,
        public PN532Notice $notice,
        public int|float $timestamp_ns,
        public ?PN532Tag $tag = null,
        public ?PN532Port3 $port = null,
        public int $changed = 0,
        public ?string $reason = null,
    ) {}

    public function name(): string
    {
        return "{$this->source}.{$this->notice->value}";
    }

    public function uuid(): string
    {
        $timestamp = is_float($this->timestamp_ns) ? sprintf('%.0f', $this->timestamp_ns) : $this->timestamp_ns;

        return "{$this->name()}.{$timestamp}";
    }

    public function toData(): array
    {
        return [
            'source' => $this->source,
            'notice' => $this->notice->value,
            'timestamp_ns' => $this->timestamp_ns,
            'tag' => $this->tag?->toArray(),
            'port' => $this->port?->toByte(),
            'changed' => $this->changed,
            'reason' => $this->reason,
        ];
    }

    public static function fromData(array $data): static
    {
        return new static(
            $data['source'],
            PN532Notice::from($data['notice']),
            $data['timestamp_ns'],
            is_null($data['tag']) ? null : PN532Tag::fromArray($data['tag']),
            is_null($data['port']) ? null : PN532Port3::fromByte($data['port']),
            $data['changed'],
            $data['reason'],
        );
    }
}
