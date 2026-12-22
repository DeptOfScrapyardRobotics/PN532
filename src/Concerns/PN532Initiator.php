<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Concerns;

use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532Command;
use DeptOfScrapyardRobotics\Sensors\PN532\Enums\PN532TargetType;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exception;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Exchange;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Peer;
use DeptOfScrapyardRobotics\Sensors\PN532\PN532Target;

/**
 * The chip as initiator, user manual UM0701-02 section 7.3: finding targets of every kind it reads, choosing between
 * two, raw exchanges, and the NFC-DEP peer commands. scan() and exchange() on the reader cover one Type A tag.
 */
trait PN532Initiator
{
    /**
     * InListPassiveTarget for one kind of target.
     *
     * @param  int  $maximum  1 or 2; a Jewel tag only 1
     * @param  string|null  $initiator  what the poll sends: a known UID for Type A, the AFI for Type B, the five
     *                                   polling bytes for FeliCa; a sensible one when null
     * @return list<PN532Target>
     *
     * @throws PN532Exception when the kind cannot be polled this way, or the initiator data is not its kind's
     */
    public function listPassiveTargets(PN532TargetType $type, int $maximum = 1, ?string $initiator = null): array
    {
        self::limit('target count', $maximum, $type === PN532TargetType::JEWEL ? 1 : 2, 1);
        $initiator ??= match ($type) {
            PN532TargetType::PASSIVE_212, PN532TargetType::PASSIVE_424 => "\0\xFF\xFF\0\0",
            PN532TargetType::TYPE_B => "\0",
            default => '',
        };
        $valid = match ($type) {
            PN532TargetType::TYPE_A => in_array(strlen($initiator), [0, 4, 8, 12], true),
            PN532TargetType::TYPE_B => in_array(strlen($initiator), [1, 2], true),
            PN532TargetType::PASSIVE_212, PN532TargetType::PASSIVE_424 => strlen($initiator) === 5
                && in_array(ord($initiator[4]), [0, 1, 3, 7, 15], true),
            PN532TargetType::JEWEL => $initiator === '',
            default => false,
        };

        if (! $valid) {
            throw PN532Exception::unsupported('passive poll', "{$type->name} with ".strlen($initiator).' initiator bytes', 'TYPE_A, TYPE_B, PASSIVE_212, PASSIVE_424 or JEWEL with its own initiator data');
        }

        $this->boot();
        $data = $this->transport->command(PN532Command::IN_LIST_PASSIVE_TARGET, chr($maximum).chr($type->value).$initiator);

        return PN532Target::parse($data, $type, $maximum);
    }

    /**
     * InAutoPoll: polls for each kind in turn, and returns what the first round to find anything found.
     *
     * @param  list<PN532TargetType>  $types  1 to 15 kinds
     * @param  int  $rounds  1 to 254; 255 is until something is found
     * @param  int  $period  between rounds, in units of 150 ms, 1 to 15
     * @return list<PN532Target>
     *
     * @throws PN532Exception when a number is out of range, or the chip does not answer in time
     */
    public function autoPoll(array $types, int $rounds = 1, int $period = 1, ?int $timeout_ms = null): array
    {
        self::limit('polling type count', count($types), 15, 1);
        self::limit('polling rounds', $rounds, 255, 1);
        self::limit('polling period', $period, 15, 1);
        $request = chr($rounds).chr($period).implode('', array_map(fn (PN532TargetType $type): string => chr($type->value), $types));
        $this->boot();

        return PN532Target::parse($this->transport->command(PN532Command::IN_AUTO_POLL, $request, $timeout_ms));
    }

    /** InSelect: makes target 1 or 2 the one later commands talk to. */
    public function select(int $target = 1): void
    {
        self::limit('target', $target, 2, 1);
        $this->checked(PN532Command::IN_SELECT, chr($target));
    }

    /** Deselects a target, which the chip keeps; 0 deselects both. */
    public function deselect(int $target = 1): void
    {
        self::limit('target', $target, 2);
        $this->checked(PN532Command::IN_DESELECT, chr($target));
    }

    /** InCommunicateThru: sends bytes to the selected target as they are, with no protocol of the chip's around them. */
    public function communicateThru(string $data): string
    {
        return $this->checked(PN532Command::IN_COMMUNICATE_THRU, $data);
    }

    /**
     * InDataExchange once: one part of an answer, with its NAD and whether more is to come. $more says this host has
     * more to send.
     *
     * @throws PN532Exception when the target is gone or refuses
     */
    public function exchangePart(string $data, int $target = 1, bool $more = false): PN532Exchange
    {
        self::limit('target', $target, 2, 1);
        $this->boot();
        $command = PN532Command::IN_DATA_EXCHANGE;
        $reply = $this->transport->command($command, chr($target | ($more << 6)).$data);

        return PN532Exchange::fromResponse($command, $reply);
    }

    /**
     * InPSL: changes the rates in each direction with a DEP or ISO 14443-4 target.
     *
     * @throws PN532Exception when a rate is not 106, 212 or 424
     */
    public function negotiateSpeed(int $tx_kbps, int $rx_kbps, int $target = 1): void
    {
        self::limit('target', $target, 2, 1);
        $this->checked(PN532Command::IN_PSL, chr($target).self::rate($tx_kbps).self::rate($rx_kbps));
    }

    /**
     * InATR: activates a passive target as a DEP peer.
     *
     * @param  string  $nfcid3  ten bytes, or none
     * @param  string  $general  up to 48 general bytes
     */
    public function atr(int $target = 1, string $nfcid3 = '', string $general = ''): PN532Peer
    {
        self::limit('target', $target, 2, 1);
        $flags = self::peerFlags($nfcid3, $general);

        return PN532Peer::fromResponse($target, $this->checked(PN532Command::IN_ATR, chr($target).chr($flags).$nfcid3.$general));
    }

    /**
     * InJumpForDEP, or InJumpForPSL when $psl: activates a peer, in active or passive mode.
     *
     * @param  string  $passive  passive mode's initiator data: four bytes at 106 kbit/s, five at 212 and 424
     *
     * @throws PN532Exception when the initiator data is not that, or no peer answers
     */
    public function jump(bool $active, int $kbps, string $passive = '', string $nfcid3 = '', string $general = '', bool $psl = false): PN532Peer
    {
        if (! $active && $kbps !== 106 && $passive === '') {
            $passive = "\0\xFF\xFF\0\0";
        }

        if ($passive !== '' && ($active || strlen($passive) !== ($kbps === 106 ? 4 : 5))) {
            throw PN532Exception::wrongLength('passive initiator data', strlen($passive), $active ? 'none in active mode' : ($kbps === 106 ? '4' : '5'));
        }

        $flags = (self::peerFlags($nfcid3, $general) << 1) | (int) ($passive !== '');
        $request = chr((int) $active).self::rate($kbps).chr($flags).$passive.$nfcid3.$general;
        $reply = $this->checked($psl ? PN532Command::IN_JUMP_FOR_PSL : PN532Command::IN_JUMP_FOR_DEP, $request);

        if (strlen($reply) < 16) {
            throw PN532Exception::malformed('no DEP peer');
        }

        return PN532Peer::fromResponse(ord($reply[0]), substr($reply, 1));
    }

    private static function peerFlags(string $id, string $general): int
    {
        if ($id !== '' && strlen($id) !== 10) {
            throw PN532Exception::wrongLength('NFCID3', strlen($id), '10, or none');
        }

        if (strlen($general) > 48) {
            throw PN532Exception::wrongLength('general bytes', strlen($general), '48 at most');
        }

        return (int) ($id !== '') | (($general !== '') << 1);
    }

    private static function rate(int $kbps): string
    {
        return match ($kbps) {
            106 => "\0", 212 => "\x01", 424 => "\x02",
            default => throw PN532Exception::unsupported('rate', $kbps, '106, 212 or 424 kbit/s'),
        };
    }
}
