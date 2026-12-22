<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** What a watch mails, and the last part of its mail's name. */
enum PN532Notice: string
{
    case PRESENT = 'present';
    case REMOVED = 'removed';
    case GPIO = 'gpio';
    case FAILED = 'failed';
}
