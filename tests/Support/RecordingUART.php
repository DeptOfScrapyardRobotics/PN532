<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support;

use GeneralPurposeIO\UART\UARTTransport;

final class RecordingUART extends UARTTransport
{
    public array $chunks = [];
    public array $writes = [];

    public function handle(): string
    {
        return $this->device;
    }

    public function path(): string
    {
        return $this->device;
    }

    protected function transmit(string $bytes): int
    {
        $this->writes[] = bin2hex($bytes);

        return strlen($bytes);
    }

    protected function drainBytes(): string
    {
        return array_shift($this->chunks) ?? '';
    }

    protected function roomNow(): bool
    {
        return true;
    }

    protected function intakeStreams(): array
    {
        return [];
    }

    protected function samplingInterval(): ?float
    {
        return 0.005;
    }

    public function dtr(bool $asserted): void {}

    public function rts(bool $asserted): void {}

    protected function awaitBytes(int $timeout_ms): void {}

    protected function awaitRoom(int $timeout_ms): void {}

    protected function purge(): void {}

    protected function release(): void {}
}
