<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Concerns;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Activation;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exchange;

/**
 * The chip as a target, user manual UM0701-02 section 7.3.14 on: it waits for another reader to activate it, as a
 * card or as a DEP peer, and answers it.
 */
trait PN532TargetMode
{
    /**
     * TgInitAsTarget: waits until an initiator activates the chip, and says how it did. It takes the reader off its
     * loop.
     *
     * @param  string  $mifare  SENS_RES, NFCID1t and SEL_RES: six bytes
     * @param  string  $felica  NFCID2t, PAD and the system code: 18 bytes
     * @param  string  $nfcid3  ten bytes
     * @param  string  $general  up to 47 general bytes for ATR_RES
     * @param  string  $historical  up to 48 historical bytes for ATS
     *
     * @throws PN532Exception when a part has the wrong length, both DEP and PICC only are asked, or nothing
     *                        activates it in time
     */
    public function initAsTarget(
        string $mifare,
        string $felica,
        string $nfcid3,
        string $general = '',
        string $historical = '',
        bool $passive_only = false,
        bool $dep_only = false,
        bool $picc_only = false,
        int $timeout_ms = 30000,
    ): PN532Activation {
        foreach ([['MIFARE parameters', $mifare, 6], ['FeliCa parameters', $felica, 18], ['NFCID3', $nfcid3, 10]] as [$what, $bytes, $length]) {
            if (strlen($bytes) !== $length) {
                throw PN532Exception::wrongLength($what, strlen($bytes), "{$length}");
            }
        }

        self::limit('general byte count', strlen($general), 47);
        self::limit('historical byte count', strlen($historical), 48);

        if ($dep_only && $picc_only) {
            throw PN532Exception::unsupported('target mode', 'DEP only and PICC only together', 'one of them, or neither');
        }

        $mode = (int) $passive_only | ($dep_only << 1) | ($picc_only << 2);
        $data = chr($mode).$mifare.$felica.$nfcid3.chr(strlen($general)).$general.chr(strlen($historical)).$historical;
        $this->detach();
        $this->boot();

        return PN532Activation::fromResponse($this->transport->command(PN532Command::TG_INIT_AS_TARGET, $data, $timeout_ms));
    }

    /** TgSetGeneralBytes: the general bytes for an ATR_RES the chip was told not to send by itself. */
    public function setGeneralBytes(string $general): void
    {
        self::limit('general byte count', strlen($general), 47);
        $this->checked(PN532Command::TG_SET_GENERAL_BYTES, $general);
    }

    /** TgGetData: what the initiator sent in DEP or ISO 14443-4, and whether more is to come. */
    public function getData(?int $timeout_ms = null): PN532Exchange
    {
        $this->boot();
        $command = PN532Command::TG_GET_DATA;

        return PN532Exchange::fromResponse($command, $this->transport->command($command, '', $timeout_ms));
    }

    /** TgSetData, or TgSetMetaData when $more is to follow: the answer to the initiator. */
    public function setData(string $data, bool $more = false): void
    {
        self::limit('data length', strlen($data), 262);
        $this->checked($more ? PN532Command::TG_SET_META_DATA : PN532Command::TG_SET_DATA, $data);
    }

    /** TgGetInitiatorCommand: the initiator's bytes as they came, outside DEP and ISO 14443-4. */
    public function initiatorCommand(?int $timeout_ms = null): string
    {
        return $this->checked(PN532Command::TG_GET_INITIATOR_COMMAND, '', $timeout_ms);
    }

    /** TgResponseToInitiator: the answer to them, as it is. */
    public function respondToInitiator(string $response): void
    {
        $this->checked(PN532Command::TG_RESPONSE_TO_INITIATOR, $response);
    }

    /**
     * TgGetTargetStatus: whether the chip is activated, and at what rates.
     *
     * @return array{state: int, initiator_kbps: ?int, target_kbps: ?int} state 0 released, 1 activated, 2 deselected
     */
    public function targetStatus(): array
    {
        $this->boot();
        $data = $this->transport->command(PN532Command::TG_GET_TARGET_STATUS);

        if (strlen($data) !== 2) {
            throw PN532Exception::malformed('a target status that is not two bytes');
        }

        $rates = $data[0] === "\x01" ? [106, 212, 424] : [];

        return [
            'state' => ord($data[0]),
            'initiator_kbps' => $rates[(ord($data[1]) >> 4) & 7] ?? null,
            'target_kbps' => $rates[ord($data[1]) & 7] ?? null,
        ];
    }
}
