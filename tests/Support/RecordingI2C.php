<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Tests\Support;

use GeneralPurposeIO\I2C\I2CTransport;
use LogicException;

final class RecordingI2C extends I2CTransport
{
    public array $reads = [];
    public array $writes = [];
    public array $frames = [];

    public function read(int $len): array
    {
        $this->reads[] = $len;
        $frame = array_shift($this->frames) ?? throw new LogicException('Unexpected I2C read.');

        return array_values(unpack('C*', substr(str_pad($frame, $len, "\0"), 0, $len)));
    }

    public function write(array|string $data): int
    {
        $this->writes[] = bin2hex($data);

        return strlen($data);
    }

    public function handle(): string
    {
        return 'recording';
    }

    public function probe(): bool
    {
        return true;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        throw new LogicException('PN532 commands need a STOP before polling.');
    }

    public function bulkWrite(array|string $messages): array|false
    {
        throw new LogicException('Unexpected bulk write.');
    }

    protected function release(): void {}
}
