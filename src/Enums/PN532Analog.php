<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** The kinds of RF whose analog settings RFConfiguration takes, by its item code. */
enum PN532Analog: int
{
    case TYPE_A = 0x0A;
    case FELICA = 0x0B;
    case TYPE_B = 0x0C;
    case HIGH_SPEED = 0x0D;
}
