<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532;

/** What GetGeneralStatus answers: the last error code, whether the field is on, the targets held, and the SAM's status. */
final readonly class PN532Status
{
    /** @param list<array{target:int,rx:int,tx:int,type:int}> $targets */
    public function __construct(
        public int $error,
        public bool $field,
        public array $targets,
        public int $sam,
    ) {}

    public static function fromResponse(string $data): self
    {
        if (strlen($data) < 4 || ord($data[2]) > 2 || strlen($data) !== 4 + 4 * ord($data[2])) {
            throw PN532Exception::malformed('a general status of the wrong length');
        }
        $targets = [];
        for ($i = 0; $i < ord($data[2]); $i++) {
            $targets[] = unpack('Ctarget/Crx/Ctx/Ctype', $data, 3 + 4 * $i);
        }

        return new self(ord($data[0]), (bool) ord($data[1]), $targets, ord($data[-1]));
    }
}
