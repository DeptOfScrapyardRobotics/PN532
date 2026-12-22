<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** How long the chip takes, from the user manual, and how often a wait looks. */
enum PN532Timing
{
    /** NSS held low, or HSU idle after the wake preamble, while the oscillator starts: 2 ms at most. */
    case WAKE;

    /** How often a blocking command looks for its ACK and its reply. */
    case POLL;

    /** How often a watch on a loop looks, while a command is out and no pin wakes the loop. */
    case WATCH_POLL;

    /** After PowerDown's reply, before the chip is asleep: 1 ms. */
    case POWER_DOWN;

    /** After the ACK to SetSerialBaudRate, before the new rate is in force: 200 us. */
    case BAUD_CHANGE;

    public function microseconds(): int
    {
        return match ($this) {
            self::WAKE => 5_000,
            self::POLL => 1_000,
            self::WATCH_POLL => 2_000,
            self::POWER_DOWN => 2_000,
            self::BAUD_CHANGE => 5_000,
        };
    }
}
